<?php

use App\Models\DnevnaPonuda;
use App\Models\Jelo;
use App\Models\Role;
use App\Models\TipJela;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TipJelaSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RoleSeeder::class, TipJelaSeeder::class]);

    $this->jela = collect(['Glavno jelo', 'Salata', 'Salata', 'Supa/Čorba', 'Kolač'])
        ->map(fn (string $tip, int $i) => Jelo::create([
            'naziv_jela' => "Jelo {$i}",
            'cena' => 100 + $i,
            'tip_jela_id' => TipJela::where('naziv_tipa', $tip)->value('id'),
        ]));

    $this->admin = User::factory()->create();
    $this->admin->role()->associate(Role::where('naziv_role', 'Admin')->sole())->save();
});

test('dnevna ponuda prima više jela svake vrste', function () {
    $this->actingAs($this->admin)->post(route('dnevna-ponuda.store'), [
        'datum' => now()->toDateString(),
        'aktivna' => true,
        'jela' => $this->jela->map(fn (Jelo $jelo) => ['id' => $jelo->id, 'cena' => $jelo->cena])->all(),
    ])->assertSessionHasNoErrors();

    expect(DnevnaPonuda::sole()->jelos)->toHaveCount(5);

    $this->get(route('dnevna-ponuda.index'))->assertInertia(fn (Assert $page) => $page
        ->where('jelos.1.tip', 'Salata')
        ->where('ponude.0.jelos.3.tip_jela.naziv_tipa', 'Supa/Čorba'));

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('ponuda', 5)
        ->where('ponuda.0.tip', 'Glavno jelo')
        ->where('ponuda.4.tip', 'Kolač')
        ->where('ponuda.4.izvor', 'dnevna'));
});
