<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TipJela;

class TipJelaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        TipJela::insert([
            ['naziv_tipa' => 'Glavno jelo'],
            ['naziv_tipa' => 'Salata'],
            ['naziv_tipa' => 'Pecivo'],
            ['naziv_tipa' => 'Supa/Čorba'],
            ['naziv_tipa' => 'Kolač'],
        ]);
    }
}
