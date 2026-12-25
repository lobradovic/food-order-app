<?php

use App\Models\ComboObrok;
use App\Models\DnevnaPonuda;
use App\Models\Jelo;
use App\Models\Rezervacija;
use App\Models\Role;
use App\Models\Stavka;
use App\Models\TipJela;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StatusSeeder;
use Database\Seeders\TipJelaSeeder;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RoleSeeder::class, StatusSeeder::class, TipJelaSeeder::class]);
    $this->travelTo(now()->setTime(8, 0));

    $this->musaka = comboJelo('Musaka', 'Glavno jelo');
    $this->losos = comboJelo('Losos', 'Glavno jelo', stalna: false);
    $this->salata = comboJelo('Šopska salata', 'Salata');
    $this->lepinja = comboJelo('Lepinja', 'Pecivo');

    $this->ponuda = DnevnaPonuda::create(['datum' => now()->toDateString(), 'aktivna' => true]);
    $this->ponuda->jelos()->attach($this->losos->id, ['cena' => 900, 'specijalitet' => true]);

    $this->mini = ComboObrok::create(['naziv' => 'Mini obrok', 'cena' => 450]);
    $this->mini->delovi()->createMany([
        ['tip_jela_id' => comboTip('Glavno jelo'), 'porcija' => 0.5],
        ['tip_jela_id' => comboTip('Salata'), 'porcija' => 0.5],
        ['tip_jela_id' => comboTip('Pecivo'), 'porcija' => 1],
    ]);

    $this->admin = User::factory()->create();
    $this->admin->role()->associate(Role::where('naziv_role', 'Admin')->sole())->save();
});

function comboTip(string $naziv): int
{
    return TipJela::where('naziv_tipa', $naziv)->value('id');
}

function comboJelo(string $naziv, string $tip, bool $stalna = true): Jelo
{
    return Jelo::create(['naziv_jela' => $naziv, 'cena' => 500, 'stalna_ponuda' => $stalna, 'tip_jela_id' => comboTip($tip)]);
}

/** @param array<int, Jelo> $jela */
function poruciCombo(ComboObrok $obrok, array $jela, int $kolicina = 1): TestResponse
{
    $delovi = $obrok->delovi()->pluck('id')->combine(collect($jela)->pluck('id'))->all();

    return test()->actingAs(User::factory()->create())->post(route('rezervacija.store'), [
        'termin' => 11,
        'adresa' => 'Test adresa',
        'stavke' => [['combo_obrok_id' => $obrok->id, 'delovi' => $delovi, 'kolicina' => $kolicina]],
    ]);
}

test('admin pravi i menja combo obrok', function () {
    $podaci = [
        'naziv' => 'Maxi obrok',
        'cena' => 800,
        'aktivan' => true,
        'dozvoljen_specijalitet' => true,
        'delovi' => [
            ['tip_jela_id' => comboTip('Glavno jelo'), 'porcija' => 1],
            ['tip_jela_id' => comboTip('Kolač'), 'porcija' => 1],
        ],
    ];

    $this->actingAs($this->admin)->post(route('combo-obroci.store'), $podaci)->assertSessionHasNoErrors();
    $maxi = ComboObrok::where('naziv', 'Maxi obrok')->sole();
    expect($maxi->delovi)->toHaveCount(2);

    $podaci['delovi'] = [['tip_jela_id' => comboTip('Salata'), 'porcija' => 0.5]];
    $this->put(route('combo-obroci.update', $maxi), $podaci)->assertSessionHasNoErrors();
    expect($maxi->delovi()->sole()->porcija)->toBe(0.5);

    $this->post(route('combo-obroci.store'), ['delovi' => []] + $podaci)->assertSessionHasErrors('delovi');
    $this->actingAs(User::factory()->create())->get(route('combo-obroci.index'))->assertForbidden();
});

test('meni nudi jela za combo, a specijalitet samo ako je dozvoljen', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('comboObroci.0.delovi.0.jela', 1)
        ->where('comboObroci.0.delovi.0.jela.0.naziv_jela', 'Musaka'));

    $this->mini->update(['dozvoljen_specijalitet' => true]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('comboObroci.0.delovi.0.jela', 2));
});

test('combo se ne nudi kad za neki deo nema jela ili nije aktivan', function () {
    $this->lepinja->update(['stalna_ponuda' => false]);
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('comboObroci', 0));
    $this->actingAs($this->admin)->get(route('combo-obroci.index'))
        ->assertInertia(fn (Assert $page) => $page->where('obroci.0.nedostaje', ['Pecivo']));

    $this->lepinja->update(['stalna_ponuda' => true]);
    $this->mini->update(['aktivan' => false]);
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('comboObroci', 0));
});

test('combo se poručuje po fiksnoj ceni i pamti sastav', function () {
    poruciCombo($this->mini, [$this->musaka, $this->salata, $this->lepinja], 3)->assertRedirect(route('home'));

    $stavka = Rezervacija::sole()->stavkas->sole();
    expect($stavka->trenutna_cena)->toEqual(450)
        ->and($stavka->naziv)->toBe('Mini obrok')
        ->and($stavka->sastav)->toBe('½ Musaka, ½ Šopska salata, Lepinja')
        ->and($stavka->porcije[0])->toEqual(['jelo' => 'Musaka', 'kolicina' => 1.5]);

    // Izmena ili brisanje obroka ne sme da promeni staru porudžbinu.
    $this->mini->delovi()->delete();
    $this->mini->delete();
    expect(Stavka::sole()->sastav)->toBe('½ Musaka, ½ Šopska salata, Lepinja')
        ->and(Stavka::sole()->naziv)->toBe('Mini obrok');
});

test('combo sa nedozvoljenim izborom se odbija', function (string $glavno, string $salata) {
    poruciCombo($this->mini, [$this->{$glavno}, $this->{$salata}, $this->lepinja])->assertSessionHasErrors('stavke');

    $this->assertDatabaseCount('rezervacijas', 0);
})->with([
    'specijalitet nije dozvoljen' => ['losos', 'salata'],
    'pogrešna vrsta jela' => ['musaka', 'musaka'],
]);

test('combo iz stare korpe se odbija kad se sastav promeni', function () {
    $this->mini->delovi()->where('tip_jela_id', comboTip('Pecivo'))->update(['tip_jela_id' => comboTip('Kolač')]);

    poruciCombo($this->mini, [$this->musaka, $this->salata, $this->lepinja])->assertSessionHasErrors('stavke');
    $this->actingAs($this->admin)->post(route('rezervacija.store'), [
        'termin' => 11,
        'adresa' => 'Test adresa',
        'stavke' => [['combo_obrok_id' => $this->mini->id, 'kolicina' => 1]],
    ])->assertSessionHasErrors('stavke.0.delovi');
});

test('radni nalog sabira polovine iz combo obroka sa celim porcijama', function () {
    poruciCombo($this->mini, [$this->musaka, $this->salata, $this->lepinja]);
    Rezervacija::sole()->stavkas()->create(['jelo_id' => $this->musaka->id, 'kolicina' => 2, 'trenutna_cena' => 500]);

    Pdf::shouldReceive('loadView')->once()->andReturnUsing(function (string $view, array $data) {
        expect($data['summary']->all())->toEqual(['Musaka' => 2.5, 'Lepinja' => 1, 'Šopska salata' => 0.5]);

        return Mockery::mock(DomPdf::class, ['stream' => response('pdf')]);
    });

    $this->actingAs($this->admin)->get(route('pdf.orders'))->assertOk();
});

test('jelo iz stalne ponude kojeg danas nema ne vidi se na meniju i ne može da se poruči', function () {
    $kifla = comboJelo('Kifla', 'Pecivo');

    $this->actingAs($this->admin)->put(route('dnevna-ponuda.update', $this->ponuda), [
        'datum' => now()->toDateString(),
        'aktivna' => true,
        'jela' => [],
        'izuzeta' => [$this->lepinja->id],
    ])->assertSessionHasNoErrors();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('ponuda', 3)
        ->has('comboObroci.0.delovi.2.jela', 1)
        ->where('comboObroci.0.delovi.2.jela.0.naziv_jela', 'Kifla'));

    poruciCombo($this->mini, [$this->musaka, $this->salata, $this->lepinja])->assertSessionHasErrors('stavke');
    poruciCombo($this->mini, [$this->musaka, $this->salata, $kifla])->assertSessionHasNoErrors();

    $this->travel(1)->days();
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('comboObroci.0.delovi.2.jela', 2));
});

test('ponuda bez jela i bez izuzetih jela se odbija', function () {
    $this->actingAs($this->admin)->post(route('dnevna-ponuda.store'), [
        'datum' => now()->addDay()->toDateString(),
        'jela' => [],
        'izuzeta' => [],
    ])->assertSessionHasErrors('jela');
});

test('admin označava specijalitet u dnevnoj ponudi', function () {
    $this->actingAs($this->admin)->put(route('dnevna-ponuda.update', $this->ponuda), [
        'datum' => now()->toDateString(),
        'aktivna' => true,
        'jela' => [
            ['id' => $this->losos->id, 'cena' => 900],
            ['id' => $this->musaka->id, 'cena' => 500, 'specijalitet' => true],
        ],
    ])->assertSessionHasNoErrors();

    expect($this->ponuda->jelos()->wherePivot('specijalitet', true)->pluck('naziv_jela')->all())->toBe(['Musaka']);
});
