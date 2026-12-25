<?php

namespace App\Http\Controllers;

use App\Models\ComboDeo;
use App\Models\ComboObrok;
use App\Models\Jelo;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class MeniController extends Controller
{
    public function index(): Response
    {
        $dostupna = Jelo::dostupnaDanas();

        return Inertia::render('Meni/Index', [
            'ponuda' => $dostupna->map(fn (Jelo $jelo) => [
                'id' => $jelo->id,
                'naziv_jela' => $jelo->naziv_jela,
                'opis' => $jelo->opis,
                'tip' => $jelo->tipJela?->naziv_tipa,
                'cena' => $jelo->cenaDanas(),
                'izvor' => $jelo->jeNaDnevnojPonudi() ? 'dnevna' : 'stalna',
                'specijalitet' => $jelo->jeSpecijalitetDana(),
            ])->values(),
            'comboObroci' => $this->comboObroci($dostupna),
            'title' => 'Meni',
        ]);
    }

    /**
     * Combo obroci koji danas mogu da se sastave: za svaki deo postoji bar jedno jelo.
     *
     * @param  Collection<int, Jelo>  $dostupna
     * @return Collection<int, array<string, mixed>>
     */
    private function comboObroci(Collection $dostupna): Collection
    {
        return ComboObrok::where('aktivan', true)
            ->with('delovi.tipJela')
            ->orderBy('cena')
            ->get()
            ->filter(fn (ComboObrok $obrok) => $obrok->vrsteBezJela($dostupna)->isEmpty())
            ->toBase()
            ->map(fn (ComboObrok $obrok) => [
                'id' => $obrok->id,
                'naziv' => $obrok->naziv,
                'opis' => $obrok->opis,
                'cena' => (float) $obrok->cena,
                'delovi' => $obrok->delovi->map(fn (ComboDeo $deo) => [
                    'id' => $deo->id,
                    'tip' => $deo->tipJela->naziv_tipa,
                    'porcija' => $deo->porcija,
                    'jela' => $obrok->jelaZaDeo($deo, $dostupna)
                        ->map(fn (Jelo $jelo) => ['id' => $jelo->id, 'naziv_jela' => $jelo->naziv_jela])
                        ->values(),
                ]),
            ])
            ->values();
    }
}
