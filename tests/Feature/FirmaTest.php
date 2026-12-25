<?php

use App\Models\Firma;
use App\Models\Jelo;
use App\Models\Rezervacija;
use App\Models\Role;
use App\Models\User;
use App\Rules\ValidanPib;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RoleSeeder::class, StatusSeeder::class]);
    $this->travelTo(now()->setTime(8, 0));
});

function podaciZaFirmu(array $izmene = []): array
{
    return [
        'tip_naloga' => 'pravno',
        'name' => 'Test Admin',
        'email' => 'admin@firma.example',
        'password' => 'password',
        'password_confirmation' => 'password',
        'firma_naziv' => 'Test Firma',
        'firma_pib' => '100000008',
        'firma_maticni_broj' => '12345678',
        'firma_email' => 'office@firma.example',
        'firma_adresa' => 'Test adresa 1',
        ...$izmene,
    ];
}

function korisnikSaRolom(string $rola, ?Firma $firma = null): User
{
    $user = User::factory()->create();
    $user->role()->associate(Role::where('naziv_role', $rola)->sole());
    $user->firma()->associate($firma);
    $user->save();

    return $user;
}

test('pravno lice registracijom dobija firmu na čekanju i rolu admina firme', function () {
    $this->post(route('register.store'), podaciZaFirmu(['status' => 'odobrena', 'role_id' => 1]))
        ->assertRedirect(route('home', absolute: false));

    $user = User::sole();
    expect($user->role->naziv_role)->toBe('Firma admin')
        ->and($user->firma->pib)->toBe('100000008')
        ->and($user->firma->status)->toBe(Firma::NA_CEKANJU);
});

test('PIB i matični broj mogu da se nalepe sa razmacima i prefiksom', function () {
    $this->post(route('register.store'), podaciZaFirmu(['firma_pib' => ' RS 100 000 008', 'firma_maticni_broj' => '12 345 678']))
        ->assertSessionHasNoErrors();

    expect(Firma::sole()->only('pib', 'maticni_broj'))->toBe(['pib' => '100000008', 'maticni_broj' => '12345678']);
});

test('fizičko lice nema firmu', function () {
    $this->post(route('register.store'), podaciZaFirmu(['tip_naloga' => 'fizicko']));

    expect(User::sole()->firma_id)->toBeNull();
    $this->assertDatabaseCount('firme', 0);
});

test('neispravni podaci firme ne prave ni nalog ni firmu', function (array $izmene, string $polje) {
    Firma::factory()->create(['pib' => '104052135']);

    $this->post(route('register.store'), podaciZaFirmu($izmene))->assertSessionHasErrors($polje);

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('firme', 1);
})->with([
    'pogrešna kontrolna cifra' => [['firma_pib' => '100000009'], 'firma_pib'],
    'zauzet PIB' => [['firma_pib' => '104052135'], 'firma_pib'],
    'kratak matični broj' => [['firma_maticni_broj' => '1234'], 'firma_maticni_broj'],
    'bez naziva' => [['firma_naziv' => ''], 'firma_naziv'],
]);

test('kontrolna cifra PIB-a', function (string $pib, bool $ispravan) {
    expect(Validator::make(['pib' => $pib], ['pib' => new ValidanPib])->passes())->toBe($ispravan);
})->with([
    ['104052135', true],
    ['100002887', true],
    ['104052136', false],
    ['10405213', false],
    ['10405213a', false],
]);

test('samo glavni admin vidi firme i menja im status', function () {
    $firma = Firma::factory()->create();
    $adminFirme = korisnikSaRolom('Firma admin', $firma);

    $this->actingAs($adminFirme);
    $this->get(route('firma.index'))->assertForbidden();
    $this->patch(route('firma.status', $firma), ['status' => Firma::ODOBRENA])->assertForbidden();

    $this->actingAs(korisnikSaRolom('Admin'));
    $this->get(route('firma.index'))->assertInertia(fn (Assert $page) => $page
        ->component('Firma/Index')
        ->where('firme.0.administratori.0.email', $adminFirme->email));
    $this->patch(route('firma.status', $firma), ['status' => Firma::ODOBRENA])->assertRedirect(route('firma.index'));

    expect($firma->fresh()->jeOdobrena())->toBeTrue();
});

test('poručivati može samo odobrena firma i porudžbina je pamti', function () {
    $jelo = Jelo::create(['naziv_jela' => 'Lazanja', 'cena' => 550, 'stalna_ponuda' => true]);
    $porudzbina = ['termin' => 11, 'adresa' => 'Test adresa', 'stavke' => [['jelo_id' => $jelo->id, 'kolicina' => 1]]];

    foreach ([Firma::factory(), Firma::factory()->blokirana()] as $factory) {
        $this->actingAs(korisnikSaRolom('Firma admin', $factory->create()))
            ->post(route('rezervacija.store'), $porudzbina)
            ->assertSessionHasErrors('firma');
    }
    $this->assertDatabaseCount('rezervacijas', 0);

    $firma = Firma::factory()->odobrena()->create();
    $this->actingAs(korisnikSaRolom('Firma admin', $firma))
        ->post(route('rezervacija.store'), $porudzbina)
        ->assertSessionHasNoErrors();

    expect(Rezervacija::sole()->firma_id)->toBe($firma->id);
});

test('brisanje jela čuva stavke starih porudžbina', function () {
    $jelo = Jelo::create(['naziv_jela' => 'Lazanja', 'cena' => 550, 'stalna_ponuda' => true]);
    $porudzbina = ['termin' => 11, 'adresa' => 'Test adresa', 'stavke' => [['jelo_id' => $jelo->id, 'kolicina' => 1]]];
    $this->actingAs(korisnikSaRolom('Admin'));
    $this->post(route('rezervacija.store'), $porudzbina)->assertSessionHasNoErrors();

    $this->delete(route('jelo.destroy', $jelo))->assertRedirect(route('jelo.index'));

    expect(Rezervacija::sole()->stavkas->sole()->jelo->naziv_jela)->toBe('Lazanja');
    $this->post(route('rezervacija.store'), $porudzbina)->assertSessionHasErrors('stavke.0.jelo_id');
});
