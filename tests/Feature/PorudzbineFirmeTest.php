<?php

use App\Mail\NewOrderMail;
use App\Models\Firma;
use App\Models\Jelo;
use App\Models\Rezervacija;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StatusSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RoleSeeder::class, StatusSeeder::class]);
    $this->travelTo(now()->setTime(8, 0));
    $this->firma = Firma::factory()->odobrena()->create(['adresa' => 'Adresa firme 1']);
    $this->jelo = Jelo::create(['naziv_jela' => 'Lazanja', 'cena' => 550, 'stalna_ponuda' => true]);
});

function nalog(string $rola, ?Firma $firma = null): User
{
    $user = User::factory()->create();
    $user->role()->associate(Role::where('naziv_role', $rola)->sole());
    $user->firma()->associate($firma);
    $user->save();

    return $user;
}

function porudzbina(User $user, ?string $datum = null): Rezervacija
{
    return Rezervacija::create([
        'datum' => $datum ?? now()->toDateString(),
        'adresa' => 'Test adresa',
        'user_id' => $user->id,
        'firma_id' => $user->firma_id,
        'status_id' => 1,
    ]);
}

test('zaposleni poručuje bez termina, uvek na adresu firme', function () {
    $this->actingAs(nalog('Korisnik', $this->firma))
        ->post(route('rezervacija.store'), [
            'termin' => 11,
            'adresa' => 'Neka druga adresa',
            'stavke' => [['jelo_id' => $this->jelo->id, 'kolicina' => 1]],
        ])
        ->assertSessionHasNoErrors();

    expect(Rezervacija::sole()->only('termin', 'adresa'))->toBe(['termin' => null, 'adresa' => 'Adresa firme 1']);
});

test('admin firme može da navede drugu adresu, a prazna je adresa firme', function (?string $adresa, string $ocekivana) {
    $this->actingAs(nalog('Firma admin', $this->firma))
        ->post(route('rezervacija.store'), [
            'adresa' => $adresa,
            'stavke' => [['jelo_id' => $this->jelo->id, 'kolicina' => 20]],
        ])
        ->assertSessionHasNoErrors();

    expect(Rezervacija::sole()->only('termin', 'adresa'))->toBe(['termin' => null, 'adresa' => $ocekivana]);
})->with([['Sala za sastanke', 'Sala za sastanke'], ['', 'Adresa firme 1']]);

test('fizičko lice i dalje mora da unese termin i adresu', function () {
    $this->actingAs(nalog('Korisnik'))
        ->post(route('rezervacija.store'), ['stavke' => [['jelo_id' => $this->jelo->id, 'kolicina' => 1]]])
        ->assertSessionHasErrors(['termin', 'adresa']);
});

test('admin firme vidi današnje porudžbine svojih zaposlenih i ničije druge', function () {
    $svoja = porudzbina(nalog('Korisnik', $this->firma));
    $jucerasnja = porudzbina($svoja->user, now()->subDay()->toDateString());
    $tudja = porudzbina(nalog('Korisnik', $drugaFirma = Firma::factory()->odobrena()->create()));
    porudzbina(nalog('Korisnik'));

    $this->actingAs(nalog('Firma admin', $this->firma));

    $this->get(route('rezervacija.firma', ['firma_id' => $drugaFirma->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Rezervacija/Index')
            ->has('rezervacije', 1)
            ->where('rezervacije.0.id', $svoja->id)
            ->missing('rezervacije.0.user.email')
            ->where('mozeDaUpravlja', false));
    $this->get(route('rezervacija.firma', ['od' => $jucerasnja->datum, 'do' => $jucerasnja->datum]))
        ->assertInertia(fn (Assert $page) => $page->has('rezervacije', 1)->where('rezervacije.0.id', $jucerasnja->id));
    $this->get(route('rezervacija.firma', ['od' => $jucerasnja->datum, 'do' => $svoja->datum]))
        ->assertInertia(fn (Assert $page) => $page->has('rezervacije', 2));

    $this->get(route('rezervacija.index'))->assertForbidden();
    $this->patch(route('rezervacija.status', $tudja), ['status_id' => 2])->assertForbidden();
    $this->patch(route('rezervacija.status', $svoja), ['status_id' => 2])->assertForbidden();
});

test('pregled firme nije dostupan zaposlenom', function () {
    $this->actingAs(nalog('Korisnik', $this->firma))->get(route('rezervacija.firma'))->assertForbidden();
});

test('glavni admin vidi sve porudžbine za datum i ostaje na njemu posle promene statusa', function () {
    $porudzbina = porudzbina(nalog('Korisnik', $this->firma));
    porudzbina(nalog('Korisnik'));
    $this->actingAs(nalog('Admin'));
    $adresa = route('rezervacija.index', ['od' => now()->toDateString(), 'do' => now()->toDateString()]);

    $this->get($adresa)->assertInertia(fn (Assert $page) => $page->has('rezervacije', 2)->where('mozeDaUpravlja', true));
    $this->from($adresa)
        ->patch(route('rezervacija.status', $porudzbina), ['status_id' => 2])
        ->assertRedirect($adresa);
});

test('štampa i mejl rade za porudžbinu bez termina', function () {
    $porudzbina = porudzbina(nalog('Korisnik', $this->firma));
    $porudzbina->stavkas()->create(['jelo_id' => $this->jelo->id, 'kolicina' => 1, 'trenutna_cena' => 550]);
    $this->actingAs(nalog('Admin'));

    $this->get(route('pdf.orders'))->assertOk();
    $this->get(route('nalepnice.stampaj'))->assertOk();

    $mejl = new NewOrderMail($porudzbina);
    $mejl->assertHasSubject('Nova porudžbina — po dogovoru');
    $mejl->assertSeeInHtml('po dogovoru');
});
