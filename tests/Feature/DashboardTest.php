<?php

use App\Models\DnevnaPonuda;
use App\Models\Firma;
use App\Models\Jelo;
use App\Models\Rezervacija;
use App\Models\Role;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StatusSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RoleSeeder::class, StatusSeeder::class]);

    $this->admin = User::factory()->create();
    $this->admin->role()->associate(Role::where('naziv_role', 'Admin')->sole())->save();
});

test('admin početna je dostupna samo adminu', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();
});

test('admin posle prijave ide na admin početnu, a kupac na meni', function () {
    $this->post(route('login.store'), ['email' => $this->admin->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));
    $this->post(route('logout'));

    $this->post(route('login.store'), ['email' => User::factory()->create()->email, 'password' => 'password'])
        ->assertRedirect(route('home'));
});

test('admin početna sabira današnje porudžbine i javlja šta nedostaje', function () {
    $this->travelTo('2026-12-25 09:00'); // petak
    Firma::factory()->create();
    DnevnaPonuda::create(['datum' => '2026-12-25', 'aktivna' => true]);
    $jelo = Jelo::create(['naziv_jela' => 'Lazanja', 'cena' => 550]);

    foreach (['Evidentirana', 'Zavrsena', 'Otkazana'] as $status) {
        Rezervacija::create([
            'datum' => '2026-12-25',
            'adresa' => 'Test adresa',
            'user_id' => $this->admin->id,
            'status_id' => Status::where('naziv_statusa', $status)->value('id'),
        ])->stavkas()->create(['jelo_id' => $jelo->id, 'kolicina' => 2, 'trenutna_cena' => 550]);
    }

    $this->actingAs($this->admin)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('brojke', ['porudzbine' => 2, 'porcije' => 4, 'iznos' => 2200])
        ->where('novePorudzbine', 1)
        ->where('firmeNaCekanju', 1)
        ->where('daniBezPonude', ['2026-12-28']));
});
