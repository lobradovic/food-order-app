<?php

use App\Models\Firma;
use App\Models\Jelo;
use App\Models\Rezervacija;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RoleSeeder::class, StatusSeeder::class]);
    $this->firma = Firma::factory()->odobrena()->create();
    $this->admin = clanFirme($this->firma, 'Firma admin');
    $this->actingAs($this->admin);
});

function clanFirme(?Firma $firma, string $rola = 'Korisnik', array $podaci = []): User
{
    $user = User::factory()->make($podaci);
    $user->role()->associate(Role::where('naziv_role', $rola)->sole());
    $user->firma()->associate($firma);
    $user->save();

    return $user;
}

function flashPodaci(string $kljuc): mixed
{
    return session('inertia.flash_data')[$kljuc] ?? null;
}

test('admin firme pravi nalog, zaposleni menja privremenu šifru i poručuje za firmu', function () {
    $this->travelTo(now()->setTime(8, 0));
    $jelo = Jelo::create(['naziv_jela' => 'Lazanja', 'cena' => 550, 'stalna_ponuda' => true]);

    $this->post(route('zaposleni.store'), ['ime' => 'Test', 'prezime' => 'Zaposleni', 'email' => 'Test@Firma.example'])
        ->assertRedirect(route('zaposleni.index'));

    $nalog = flashPodaci('noviNalozi')[0];
    $zaposleni = User::where('email', 'test@firma.example')->sole();
    expect($zaposleni->name)->toBe('Test Zaposleni')
        ->and($zaposleni->firma_id)->toBe($this->firma->id)
        ->and($zaposleni->role->naziv_role)->toBe('Korisnik')
        ->and(strlen($nalog['lozinka']))->toBe(10);

    $this->post(route('logout'));
    $this->post(route('login.store'), ['email' => 'test@firma.example', 'password' => $nalog['lozinka']]);
    $this->assertAuthenticatedAs($zaposleni);

    $this->get(route('home'))->assertRedirect(route('lozinka.edit'));
    $this->get(route('lozinka.edit'))->assertOk();
    $this->put(route('lozinka.update'), ['password' => $nalog['lozinka'], 'password_confirmation' => $nalog['lozinka']])
        ->assertSessionHasErrors('password');
    $this->put(route('lozinka.update'), ['password' => 'moja-nova-lozinka', 'password_confirmation' => 'moja-nova-lozinka'])
        ->assertRedirect(route('home'));

    $this->get(route('home'))->assertOk();
    $this->post(route('rezervacija.store'), [
        'termin' => 11,
        'adresa' => 'Test adresa',
        'stavke' => [['jelo_id' => $jelo->id, 'kolicina' => 1]],
    ])->assertSessionHasNoErrors();
    expect(Rezervacija::sole()->only('user_id', 'firma_id'))
        ->toBe(['user_id' => $zaposleni->id, 'firma_id' => $this->firma->id]);
});

test('promena lozinke bez stare nije dostupna običnom korisniku', function () {
    $this->put(route('lozinka.update'), ['password' => 'nova-lozinka', 'password_confirmation' => 'nova-lozinka'])
        ->assertForbidden();
});

test('zauzet email se odbija, i kad je nalog deaktiviran', function () {
    clanFirme($this->firma, podaci: ['email' => 'zauzet@firma.example'])->delete();

    $this->post(route('zaposleni.store'), ['ime' => 'Test', 'prezime' => 'Zaposleni', 'email' => 'ZAUZET@firma.example'])
        ->assertSessionHasErrors('email');
});

test('CSV pregled čita Excel format i označava greške', function (string $sadrzaj) {
    clanFirme(null, podaci: ['email' => 'postoji@firma.example']);

    $this->post(route('zaposleni.csv'), ['fajl' => UploadedFile::fake()->createWithContent('zaposleni.csv', $sadrzaj)])
        ->assertSessionHasNoErrors();

    $redovi = flashPodaci('pregledUvoza');
    expect(array_column($redovi, 'red'))->toBe([2, 3, 4, 5])
        ->and($redovi[0])->toMatchArray(['ime' => 'Đorđe', 'prezime' => 'Šćepić', 'email' => 'prvi@firma.example', 'greska' => null])
        ->and($redovi[1]['greska'])->toContain('red')
        ->and($redovi[2]['greska'])->toBe('Email nije ispravan.')
        ->and($redovi[3]['greska'])->toBe('Nalog sa ovim emailom već postoji.');
    $this->assertDatabaseMissing('users', ['email' => 'prvi@firma.example']);
})->with(function () {
    $csv = "Prezime;Ime;E-mail\r\nŠćepić;Đorđe;Prvi@firma.example\r\nDrugi;Test;prvi@firma.example\r\nTreći;Test;nije-email\r\nČetvrti;Test;postoji@firma.example\r\n\r\n";

    return [
        'utf-8 sa BOM' => ["\u{FEFF}{$csv}"],
        'windows-1250' => [iconv('UTF-8', 'CP1250', $csv)],
        'zarez' => [str_replace(';', ',', $csv)],
    ];
});

test('CSV bez zaglavlja koristi redosled ime, prezime, email', function () {
    $this->post(route('zaposleni.csv'), ['fajl' => UploadedFile::fake()->createWithContent('z.csv', 'Test,Prvi,prvi@firma.example')]);

    expect(flashPodaci('pregledUvoza')[0])->toMatchArray(['red' => 1, 'ime' => 'Test', 'prezime' => 'Prvi', 'greska' => null]);
});

test('prazan ili pogrešan fajl daje grešku', function (string $naziv, string $sadrzaj) {
    $this->post(route('zaposleni.csv'), ['fajl' => UploadedFile::fake()->createWithContent($naziv, $sadrzaj)])
        ->assertSessionHasErrors('fajl');
})->with([['z.csv', "Ime;Prezime;Email\r\n"], ['z.xlsx', 'nije csv']]);

test('uvoz pravi sve naloge sa različitim šiframa', function () {
    $this->post(route('zaposleni.uvoz'), ['redovi' => [
        ['ime' => 'Test', 'prezime' => 'Prvi', 'email' => 'prvi@firma.example', 'firma_id' => 999],
        ['ime' => 'Test', 'prezime' => 'Drugi', 'email' => 'drugi@firma.example'],
    ]])->assertSessionHasNoErrors();

    $nalozi = flashPodaci('noviNalozi');
    expect($nalozi)->toHaveCount(2)
        ->and($nalozi[0]['lozinka'])->not->toBe($nalozi[1]['lozinka'])
        ->and(User::where('firma_id', $this->firma->id)->where('mora_promeniti_lozinku', true)->count())->toBe(2);
});

test('uvoz sa neispravnim redom ne pravi nijedan nalog', function () {
    $this->post(route('zaposleni.uvoz'), ['redovi' => [
        ['ime' => 'Test', 'prezime' => 'Prvi', 'email' => 'prvi@firma.example'],
        ['ime' => 'Test', 'prezime' => 'Drugi', 'email' => $this->admin->email],
    ]])->assertSessionHasErrors('redovi.1.email');

    $this->assertDatabaseMissing('users', ['email' => 'prvi@firma.example']);
});

test('nova šifra zamenjuje staru', function () {
    $zaposleni = clanFirme($this->firma);

    $this->post(route('zaposleni.lozinka', $zaposleni->id))->assertRedirect(route('zaposleni.index'));

    $zaposleni->refresh();
    expect(Hash::check(flashPodaci('noviNalozi')[0]['lozinka'], $zaposleni->password))->toBeTrue()
        ->and($zaposleni->mora_promeniti_lozinku)->toBeTrue();
});

test('deaktiviran nalog ne može da se prijavi dok se ponovo ne aktivira', function () {
    $zaposleni = clanFirme($this->firma);
    $prijava = ['email' => $zaposleni->email, 'password' => 'password'];

    $this->delete(route('zaposleni.deaktiviraj', $zaposleni->id));
    $this->post(route('logout'));
    $this->post(route('login.store'), $prijava);
    $this->assertGuest();

    $this->actingAs($this->admin)->post(route('zaposleni.aktiviraj', $zaposleni->id));
    $this->post(route('logout'));
    $this->post(route('login.store'), $prijava);
    $this->assertAuthenticatedAs($zaposleni);
});

test('admin firme ne vidi i ne menja tuđe naloge ni druge admine', function () {
    $svoj = clanFirme($this->firma);
    $tudji = clanFirme(Firma::factory()->odobrena()->create());
    $fizickoLice = clanFirme(null);

    $this->get(route('zaposleni.index'))->assertInertia(fn (Assert $page) => $page
        ->has('zaposleni', 1)
        ->where('zaposleni.0.id', $svoj->id));

    foreach ([$tudji, $fizickoLice, $this->admin] as $user) {
        $this->post(route('zaposleni.lozinka', $user->id))->assertNotFound();
        $this->delete(route('zaposleni.deaktiviraj', $user->id))->assertNotFound();
        $this->post(route('zaposleni.aktiviraj', $user->id))->assertNotFound();
    }
});

test('stranici nemaju pristup zaposleni, glavni admin ni neodobrena firma', function () {
    $neodobrena = Firma::factory()->create();

    foreach ([clanFirme($this->firma), clanFirme(null, 'Admin'), clanFirme($neodobrena, 'Firma admin')] as $user) {
        $this->actingAs($user)->get(route('zaposleni.index'))->assertForbidden();
    }
});
