<?php

use App\Models\Jelo;
use App\Models\Rezervacija;
use App\Models\Role;
use App\Models\Status;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StatusSeeder;

beforeEach(function () {
    $this->seed([RoleSeeder::class, StatusSeeder::class]);
    $this->travelTo(now()->setTime(8, 0));
});

function napraviRezervaciju(User $user, string $datum, string $status = 'Evidentirana'): Rezervacija
{
    $jelo = Jelo::create(['naziv_jela' => "Jelo {$datum} {$status}", 'cena' => 550, 'stalna_ponuda' => true]);
    $rezervacija = Rezervacija::create([
        'datum' => $datum,
        'termin' => 11,
        'adresa' => 'Test adresa',
        'user_id' => $user->id,
        'status_id' => Status::where('naziv_statusa', $status)->value('id'),
    ]);
    $rezervacija->stavkas()->create(['jelo_id' => $jelo->id, 'kolicina' => 2, 'trenutna_cena' => 550]);

    return $rezervacija;
}

function napraviAdmina(): User
{
    $admin = User::factory()->create();
    $admin->role()->associate(Role::where('naziv_role', 'Admin')->first())->save();

    return $admin;
}

test('porudžbina se čuva sa svim stavkama', function () {
    $jelo = Jelo::create(['naziv_jela' => 'Lazanja', 'cena' => 550, 'stalna_ponuda' => true]);

    $this->actingAs(User::factory()->create())
        ->post(route('rezervacija.store'), [
            'termin' => 11,
            'adresa' => 'Test adresa',
            'stavke' => [['jelo_id' => $jelo->id, 'kolicina' => 2]],
        ])
        ->assertRedirect(route('home'));

    expect(Rezervacija::sole()->stavkas)->toHaveCount(1);
});

test('nedostupno jelo ne ostavlja nepotpunu porudžbinu', function () {
    $dostupno = Jelo::create(['naziv_jela' => 'Lazanja', 'cena' => 550, 'stalna_ponuda' => true]);
    $nedostupno = Jelo::create(['naziv_jela' => 'Karbonara', 'cena' => 550, 'stalna_ponuda' => false]);

    $this->actingAs(User::factory()->create())
        ->post(route('rezervacija.store'), [
            'termin' => 11,
            'adresa' => 'Test adresa',
            'stavke' => [
                ['jelo_id' => $dostupno->id, 'kolicina' => 1],
                ['jelo_id' => $nedostupno->id, 'kolicina' => 1],
            ],
        ])
        ->assertSessionHasErrors(['stavke' => 'Karbonara nije dostupno danas.']);

    $this->assertDatabaseCount('rezervacijas', 0);
    $this->assertDatabaseCount('stavkas', 0);
});

test('radni nalog sadrži samo aktivne porudžbine za izabrani datum', function () {
    $user = User::factory()->create();
    $danas = now()->toDateString();
    $juce = now()->subDay()->toDateString();
    $danasnja = napraviRezervaciju($user, $danas);
    napraviRezervaciju($user, $danas, 'Otkazana');
    $jucerasnja = napraviRezervaciju($user, $juce);

    $prikazane = [];
    Pdf::shouldReceive('loadView')->twice()->andReturnUsing(function ($view, $data) use (&$prikazane) {
        $prikazane[] = $data['orders']->modelKeys();

        return Mockery::mock(DomPdf::class, ['stream' => response('pdf')]);
    });

    $this->actingAs(napraviAdmina());
    $this->get(route('pdf.orders'))->assertOk();
    $this->get(route('pdf.orders', ['datum' => $juce]))->assertOk();

    expect($prikazane)->toBe([[$danasnja->id], [$jucerasnja->id]]);
});

test('nalepnice se štampaju samo za izabrani datum', function () {
    $user = User::factory()->create();
    napraviRezervaciju($user, now()->toDateString());
    napraviRezervaciju($user, now()->subDay()->toDateString());

    $this->actingAs(napraviAdmina())->get(route('nalepnice.stampaj'))->assertOk();

    // Dve nalepnice od današnje porudžbine, pa je sledeća slobodna pozicija treća.
    $this->assertDatabaseHas('stanje_nalepnicas', ['trenutna_pozicija' => 3]);
});

test('štampa bez porudžbina za datum vraća 404', function () {
    $this->actingAs(napraviAdmina());

    $this->get(route('pdf.orders'))->assertNotFound();
    $this->get(route('nalepnice.stampaj'))->assertNotFound();
});

test('brisanje naloga čuva porudžbine i oslobađa email', function () {
    $user = User::factory()->create(['email' => 'zaposleni@example.com']);
    $rezervacija = napraviRezervaciju($user, now()->toDateString());

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('home'));

    expect($rezervacija->fresh()->user->name)->toBe($user->name);
    $this->assertDatabaseMissing('users', ['email' => 'zaposleni@example.com']);
});
