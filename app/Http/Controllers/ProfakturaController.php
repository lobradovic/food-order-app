<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeriodRequest;
use App\Models\Firma;
use App\Models\Rezervacija;
use App\Models\Stavka;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ProfakturaController extends Controller
{
    /**
     * Glavni admin: profaktura za izabranu firmu, a bez firme izveštaj za sve porudžbine.
     */
    public function admin(PeriodRequest $request): Response
    {
        return $this->pdf($request, Firma::find($request->firmaId()));
    }

    /**
     * Admin firme: uvek samo svoja firma, bez obzira na parametre u adresi.
     */
    public function firma(PeriodRequest $request): Response
    {
        // Već učitana firma ima samo osnovne kolone (HandleInertiaRequests), a profakturi treba i PIB.
        return $this->pdf($request, $request->user()->firma()->first());
    }

    private function pdf(PeriodRequest $request, ?Firma $firma): Response
    {
        $od = $request->odDatuma();
        $do = $request->doDatuma();

        $rezervacije = Rezervacija::with(['firma', 'stavkas'])
            ->zaPeriod($od, $do)
            ->when($firma, fn ($query) => $query->where('firma_id', $firma->id))
            ->whereHas('status', fn ($query) => $query->where('naziv_statusa', '!=', 'Otkazana'))
            ->get();

        if ($rezervacije->isEmpty()) {
            abort(404, 'Nema porudžbina za izabrani period.');
        }

        $stavke = $this->stavke($rezervacije);
        $broj = $firma ? sprintf('PF-%d-%s-%s', $firma->id, str_replace('-', '', $od), str_replace('-', '', $do)) : null;

        return Pdf::loadView('pdf.profaktura', [
            'firma' => $firma,
            'broj' => $broj,
            'od' => Carbon::parse($od),
            'do' => Carbon::parse($do),
            'stavke' => $stavke,
            'poFirmama' => $firma ? collect() : $this->poFirmama($rezervacije),
            'ukupno' => $stavke->sum('iznos'),
        ])->stream(($broj ?? "izvestaj-{$od}-{$do}").'.pdf');
    }

    /**
     * Isto jelo ili combo obrok se sabira u jedan red, osim ako se cena menjala u toku perioda.
     *
     * @param  Collection<int, Rezervacija>  $rezervacije
     * @return Collection<int, array{naziv: string, kolicina: int, cena: float, iznos: float}>
     */
    private function stavke(Collection $rezervacije): Collection
    {
        return $rezervacije
            ->flatMap(fn (Rezervacija $rezervacija) => $rezervacija->stavkas)
            ->groupBy(fn (Stavka $stavka) => ($stavka->combo_obrok_id ? "combo-{$stavka->combo_obrok_id}" : $stavka->jelo_id).'|'.(float) $stavka->trenutna_cena)
            ->map(fn (Collection $grupa) => [
                'naziv' => $grupa->first()->naziv,
                'kolicina' => $grupa->sum('kolicina'),
                'cena' => (float) $grupa->first()->trenutna_cena,
                'iznos' => $this->iznos($grupa),
            ])
            ->sortBy([['naziv', 'asc'], ['cena', 'asc']])
            ->values();
    }

    /**
     * @param  Collection<int, Rezervacija>  $rezervacije
     * @return Collection<int, array{naziv: string, porudzbina: int, iznos: float}>
     */
    private function poFirmama(Collection $rezervacije): Collection
    {
        return $rezervacije
            ->groupBy(fn (Rezervacija $rezervacija) => $rezervacija->firma_id ?? 0)
            ->map(fn (Collection $grupa) => [
                'naziv' => $grupa->first()->firma?->naziv ?? 'Fizička lica',
                'porudzbina' => $grupa->count(),
                'iznos' => $this->iznos($grupa->flatMap(fn (Rezervacija $rezervacija) => $rezervacija->stavkas)),
            ])
            ->sortByDesc('iznos')
            ->values();
    }

    /**
     * @param  Collection<int, Stavka>  $stavke
     */
    private function iznos(Collection $stavke): float
    {
        return round($stavke->sum(fn (Stavka $stavka) => $stavka->trenutna_cena * $stavka->kolicina), 2);
    }
}
