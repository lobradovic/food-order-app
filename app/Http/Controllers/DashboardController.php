<?php

namespace App\Http\Controllers;

use App\Models\ComboObrok;
use App\Models\DnevnaPonuda;
use App\Models\Firma;
use App\Models\Jelo;
use App\Models\Rezervacija;
use App\Models\Stavka;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Početna strana za admina: šta je danas poručeno i šta još treba da se uradi.
     */
    public function index(): Response
    {
        $danas = now()->toDateString();
        $sledeciRadniDan = now()->nextWeekday()->toDateString();

        $rezervacije = Rezervacija::with(['status', 'stavkas'])
            ->zaPeriod($danas, $danas)
            ->whereHas('status', fn ($query) => $query->where('naziv_statusa', '!=', 'Otkazana'))
            ->get();
        $stavke = $rezervacije->flatMap(fn (Rezervacija $rezervacija) => $rezervacija->stavkas);
        $porcije = $stavke->flatMap(fn (Stavka $stavka) => $stavka->porcije);

        return Inertia::render('Dashboard', [
            'title' => 'Danas',
            'danas' => $danas,
            'brojke' => [
                'porudzbine' => $rezervacije->count(),
                'porcije' => $porcije->sum('kolicina'),
                'iznos' => $stavke->sum(fn (Stavka $stavka) => $stavka->trenutna_cena * $stavka->kolicina),
            ],
            'poJelima' => $porcije
                ->groupBy('jelo')
                ->map(fn (Collection $grupa, string $jelo) => ['jelo' => $jelo, 'kolicina' => $grupa->sum('kolicina')])
                ->sortByDesc('kolicina')
                ->values(),
            'novePorudzbine' => $rezervacije->where('status.naziv_statusa', 'Evidentirana')->count(),
            'zaStampu' => $rezervacije->contains(fn (Rezervacija $rezervacija) => $rezervacija->status->naziv_statusa !== 'Zavrsena'),
            'firmeNaCekanju' => Firma::where('status', Firma::NA_CEKANJU)->count(),
            'daniBezPonude' => collect(now()->isWeekday() ? [$danas, $sledeciRadniDan] : [$sledeciRadniDan])
                ->diff(DnevnaPonuda::where('aktivna', true)->get()->map(fn (DnevnaPonuda $ponuda) => $ponuda->datum->toDateString()))
                ->values(),
            'comboBezJela' => $this->comboBezJela(),
        ]);
    }

    /**
     * Aktivni combo obroci koji se danas ne vide na meniju, sa vrstama jela koje nedostaju.
     *
     * @return Collection<int, array{naziv: string, nedostaje: Collection<int, string>}>
     */
    private function comboBezJela(): Collection
    {
        $dostupna = Jelo::dostupnaDanas();

        return ComboObrok::where('aktivan', true)->with('delovi.tipJela')->orderBy('naziv')->get()->toBase()
            ->map(fn (ComboObrok $obrok) => ['naziv' => $obrok->naziv, 'nedostaje' => $obrok->vrsteBezJela($dostupna)])
            ->filter(fn (array $obrok) => $obrok['nedostaje']->isNotEmpty())
            ->values();
    }
}
