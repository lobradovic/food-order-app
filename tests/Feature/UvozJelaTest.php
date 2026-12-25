<?php

use App\Models\Jelo;
use App\Models\Role;
use App\Models\TipJela;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TipJelaSeeder;
use Illuminate\Http\UploadedFile;
use Inertia\Support\SessionKey;

beforeEach(function () {
    $this->seed([RoleSeeder::class, TipJelaSeeder::class]);

    $admin = User::factory()->create();
    $admin->role()->associate(Role::where('naziv_role', 'Admin')->sole())->save();
    $this->actingAs($admin);

    $this->salata = TipJela::where('naziv_tipa', 'Salata')->value('id');
    $this->postojece = Jelo::create(['naziv_jela' => 'Čorba od povrća', 'cena' => 200, 'opis' => 'Stari opis', 'stalna_ponuda' => true]);
});

function pregledJela(string $csv): array
{
    test()->post(route('jelo.csv'), ['fajl' => UploadedFile::fake()->createWithContent('jela.csv', $csv)])->assertSessionHasNoErrors();

    return session()->get(SessionKey::FLASH_DATA)['pregledUvoza'];
}

test('pregled čita Excel format, tipove i cene', function (Closure $pripremi) {
    $csv = "Naziv;Tip;Cena;Opis;Stalna ponuda\r\n"
        ."Šopska salata;salate;260;Sa sirom;Da\r\n"
        ."ČORBA od povrća;Čorba;1.250,00 RSD;;\r\n"
        ."Tiramisu;desert;1.320;;ne\r\n";

    $redovi = pregledJela($pripremi($csv));

    expect($redovi[0])->toMatchArray(['red' => 2, 'tip' => 'Salata', 'cena' => 260, 'stalna_ponuda' => true, 'postoji' => false, 'greska' => null])
        ->and($redovi[1])->toMatchArray(['tip' => 'Supa/Čorba', 'cena' => 1250, 'opis' => null, 'stalna_ponuda' => null, 'postoji' => true, 'greska' => null])
        ->and($redovi[2])->toMatchArray(['tip' => 'Kolač', 'cena' => 1320, 'stalna_ponuda' => false, 'greska' => null]);
    $this->assertDatabaseCount('jelos', 1);
})->with([
    'utf-8' => [fn (string $csv) => $csv],
    'windows-1250' => [fn (string $csv) => iconv('UTF-8', 'CP1250', $csv)],
]);

test('pregled označava greške', function () {
    $redovi = pregledJela("Naziv,Tip,Cena\n,Salata,100\nA,Piće,100\nB,Salata,sto\nC,Salata,99.5\nD,Salata,100\nd,Salata,100\nE,Salata,-5\n");

    expect(array_column($redovi, 'greska'))->toBe([
        'Nedostaje naziv.',
        'Nepoznat tip „Piće“. Može: Glavno jelo, Salata, Pecivo, Supa/Čorba, Kolač.',
        'Cena mora da bude ceo broj.',
        'Cena mora da bude ceo broj.',
        null,
        'Isto jelo je već u redu 6.',
        'Cena ne može da bude manja od nule.',
    ]);
});

test('uvoz dodaje nova jela, a postojeća menja samo na zahtev', function () {
    $redovi = [
        ['naziv_jela' => 'Šopska salata', 'tip_jela_id' => $this->salata, 'cena' => 260, 'opis' => null, 'stalna_ponuda' => null],
        ['naziv_jela' => 'čorba od povrća', 'tip_jela_id' => $this->salata, 'cena' => 300, 'opis' => null, 'stalna_ponuda' => null],
    ];

    $this->post(route('jelo.uvoz'), ['redovi' => $redovi])->assertSessionHasNoErrors();
    expect(Jelo::count())->toBe(2)->and($this->postojece->fresh()->cena)->toEqual(200);

    $this->post(route('jelo.uvoz'), ['redovi' => $redovi, 'azuriraj' => true])->assertSessionHasNoErrors();
    expect(Jelo::count())->toBe(2)
        ->and($this->postojece->fresh())->cena->toEqual(300)->opis->toBe('Stari opis')->stalna_ponuda->toBeTruthy();
});

test('uvoz sa neispravnim redom ne upisuje ništa i dostupan je samo adminu', function () {
    $this->post(route('jelo.uvoz'), ['redovi' => [
        ['naziv_jela' => 'Dobro', 'tip_jela_id' => $this->salata, 'cena' => 100],
        ['naziv_jela' => 'Loše', 'tip_jela_id' => 999, 'cena' => 100],
    ]])->assertSessionHasErrors('redovi.1.tip_jela_id');
    $this->assertDatabaseCount('jelos', 1);

    $this->actingAs(User::factory()->create())->post(route('jelo.uvoz'))->assertForbidden();
});
