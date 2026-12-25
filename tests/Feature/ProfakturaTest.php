<?php

use App\Models\Firma;
use App\Models\Jelo;
use App\Models\Rezervacija;
use App\Models\Role;
use App\Models\Status;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StatusSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RoleSeeder::class, StatusSeeder::class]);
    $this->firma = Firma::factory()->odobrena()->create(['naziv' => 'Test Firma']);
    $this->jelo = Jelo::create(['naziv_jela' => 'Lazanja', 'cena' => 550]);
});

function korisnikProfakture(string $rola, ?Firma $firma = null): User
{
    $user = User::factory()->create();
    $user->role()->associate(Role::where('naziv_role', $rola)->sole());
    $user->firma()->associate($firma);
    $user->save();

    return $user;
}

function stavkaNaDan(string $datum, ?Firma $firma, Jelo $jelo, int $kolicina, float $cena, string $status = 'Zavrsena'): void
{
    Rezervacija::create([
        'datum' => $datum,
        'adresa' => 'Test adresa',
        'user_id' => korisnikProfakture('Korisnik', $firma)->id,
        'firma_id' => $firma?->id,
        'status_id' => Status::where('naziv_statusa', $status)->value('id'),
    ])->stavkas()->create(['jelo_id' => $jelo->id, 'kolicina' => $kolicina, 'trenutna_cena' => $cena]);
}

/** Hvata podatke koji se šalju u PDF, bez crtanja dokumenta. */
function uhvatiPdf(): ArrayObject
{
    $podaci = new ArrayObject;
    Pdf::shouldReceive('loadView')->andReturnUsing(function (string $view, array $data) use ($podaci) {
        $podaci->exchangeArray($data);

        return Mockery::mock(DomPdf::class, ['stream' => response('pdf')]);
    });

    return $podaci;
}

test('profaktura sabira samo neotkazane porudžbine firme u periodu, uključujući granice', function () {
    $druga = Firma::factory()->odobrena()->create();
    stavkaNaDan('2026-11-30', $this->firma, $this->jelo, 9, 550);
    stavkaNaDan('2026-12-01', $this->firma, $this->jelo, 2, 550);
    stavkaNaDan('2026-12-15', $this->firma, $this->jelo, 1, 600.5);
    stavkaNaDan('2026-12-31', $this->firma, $this->jelo, 3, 550);
    stavkaNaDan('2026-12-15', $this->firma, $this->jelo, 9, 550, 'Otkazana');
    stavkaNaDan('2026-12-15', $druga, $this->jelo, 9, 550);
    stavkaNaDan('2027-01-01', $this->firma, $this->jelo, 9, 550);
    $podaci = uhvatiPdf();

    $this->actingAs(korisnikProfakture('Admin'))
        ->get(route('pdf.profaktura', ['od' => '2026-12-01', 'do' => '2026-12-31', 'firma' => $this->firma->id]))
        ->assertOk();

    expect($podaci['firma']->id)->toBe($this->firma->id)
        ->and($podaci['stavke']->all())->toBe([
            ['naziv' => 'Lazanja', 'kolicina' => 5, 'cena' => 550.0, 'iznos' => 2750.0],
            ['naziv' => 'Lazanja', 'kolicina' => 1, 'cena' => 600.5, 'iznos' => 600.5],
        ])
        ->and($podaci['ukupno'])->toBe(3350.5);
});

test('admin firme uvek dobija profakturu samo za svoju firmu', function () {
    $druga = Firma::factory()->odobrena()->create();
    stavkaNaDan('2026-12-15', $this->firma, $this->jelo, 1, 550);
    stavkaNaDan('2026-12-15', $druga, $this->jelo, 9, 550);
    $podaci = uhvatiPdf();
    $period = ['od' => '2026-12-01', 'do' => '2026-12-31', 'firma' => $druga->id];

    $this->actingAs(korisnikProfakture('Firma admin', $this->firma));
    $this->get(route('rezervacija.firma.profaktura', $period))->assertOk();
    $this->get(route('pdf.profaktura', $period))->assertForbidden();

    expect($podaci['firma']->id)->toBe($this->firma->id)
        ->and($podaci['firma']->pib)->toBe($this->firma->pib)
        ->and($podaci['ukupno'])->toBe(550.0);
});

test('bez izabrane firme pravi se izveštaj po kupcima', function () {
    stavkaNaDan('2026-12-15', $this->firma, $this->jelo, 2, 550);
    stavkaNaDan('2026-12-15', null, $this->jelo, 1, 550);
    $podaci = uhvatiPdf();

    $this->actingAs(korisnikProfakture('Admin'))
        ->get(route('pdf.profaktura', ['od' => '2026-12-15', 'do' => '2026-12-15']))
        ->assertOk();

    expect($podaci['firma'])->toBeNull()
        ->and($podaci['poFirmama']->all())->toBe([
            ['naziv' => 'Test Firma', 'porudzbina' => 1, 'iznos' => 1100.0],
            ['naziv' => 'Fizička lica', 'porudzbina' => 1, 'iznos' => 550.0],
        ]);
});

test('PDF se zaista generiše', function () {
    stavkaNaDan('2026-12-15', $this->firma, $this->jelo, 2, 550);

    $this->actingAs(korisnikProfakture('Admin'))
        ->get(route('pdf.profaktura', ['od' => '2026-12-01', 'do' => '2026-12-31', 'firma' => $this->firma->id]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

test('neispravan ili prazan period ne pravi profakturu', function () {
    $this->actingAs(korisnikProfakture('Admin'));

    $this->get(route('pdf.profaktura', ['od' => '2026-12-31', 'do' => '2026-12-01']))->assertSessionHasErrors('do');
    $this->get(route('pdf.profaktura', ['od' => '2026-12-01', 'do' => '2026-12-31']))->assertNotFound();
});

test('glavni admin filtrira pregled po periodu i firmi', function () {
    stavkaNaDan('2026-12-15', $this->firma, $this->jelo, 1, 550);
    stavkaNaDan('2026-12-15', null, $this->jelo, 1, 550);
    stavkaNaDan('2026-11-15', $this->firma, $this->jelo, 1, 550);

    $this->actingAs(korisnikProfakture('Admin'))
        ->get(route('rezervacija.index', ['od' => '2026-12-01', 'do' => '2026-12-31', 'firma' => $this->firma->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rezervacije', 1)
            ->where('rezervacije.0.firma_id', $this->firma->id)
            ->where('firmaId', $this->firma->id));
});
