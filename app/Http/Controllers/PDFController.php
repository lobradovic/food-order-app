<?php

namespace App\Http\Controllers;
use App\Models\Rezervacija;
use App\Models\StanjeNalepnica;
use Barryvdh\DomPDF\Facade\Pdf; 

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PDFController extends Controller
{
    private const PO_ARKU=40;

    /**
     * Aktivne porudžbine za traženi datum (podrazumevano danas), redom po terminu.
     */
    private function aktivneRezervacije(string $datum): Collection
    {
        return Rezervacija::with(['user', 'firma', 'stavkas'])
            ->where('datum', $datum)
            ->whereHas('status', fn ($q) => $q->whereNotIn('naziv_statusa', ['Otkazana', 'Zavrsena']))
            ->orderBy('termin')
            ->orderBy('firma_id')
            ->orderBy('created_at')
            ->get();
    }

    private function trazeniDatum(Request $request): string
    {
        $validated = $request->validate(['datum' => 'nullable|date_format:Y-m-d']);

        return $validated['datum'] ?? now()->toDateString();
    }

    public function generatePDF(Request $request)
    {
        $datum = $this->trazeniDatum($request);
        $orders = $this->aktivneRezervacije($datum);

        if ($orders->isEmpty()) {
            abort(404, 'Nema aktivnih porudžbina za izabrani datum.');
        }

        $summary = $orders
            ->flatMap(fn ($rezervacija) => $rezervacija->stavkas)
            ->flatMap(fn ($stavka) => $stavka->porcije)
            ->groupBy('jelo')
            ->map(fn ($grupa) => $grupa->sum('kolicina'))
            ->sortDesc();

        $data = [
            'title' => 'Spisak narudzbina - ' . Carbon::parse($datum)->format('d.m.Y'),
            'orders' => $orders,
            'summary' => $summary,
        ];

        $pdf = PDF::loadView('pdf.workOrders', $data);

        return $pdf->stream('narudzbenica.pdf');
    }

    public function stampajNalepnice(Request $request)
    {
        $rezervacije = $this->aktivneRezervacije($this->trazeniDatum($request));

        // Ravna lista nalepnica — jedna po komadu, iz svih rezervacija za taj datum, redom
        $stavke = [];
        foreach ($rezervacije as $rezervacija) {
            foreach ($rezervacija->stavkas as $stavka) {
                for ($i = 0; $i < $stavka->kolicina; $i++) {
                    $stavke[] = [
                        'ime' => $rezervacija->user?->name,
                        'jelo' => $stavka->naziv,
                        'sastav' => $stavka->sastav,
                        'napomena' => $rezervacija->napomena,
                    ];
                }
            }
        }

        if (empty($stavke)) {
            abort(404, 'Nema aktivnih porudžbina za izabrani datum.');
        }

        $stanje = StanjeNalepnica::lockForUpdate()->firstOrFail();
        $pocetnaPozicija = $stanje->trenutna_pozicija;

        $novaPozicija = (($pocetnaPozicija - 1 + count($stavke)) % self::PO_ARKU) + 1;
        $stanje->update(['trenutna_pozicija' => $novaPozicija]);

        $ukupnoSlotova = $pocetnaPozicija - 1 + count($stavke);
        $brojArkova = (int) ceil($ukupnoSlotova / self::PO_ARKU) ?: 1;

        $arci = [];
        $indeksStavke = 0;

        for ($a = 0; $a < $brojArkova; $a++) {
            $slotovi = array_fill(0, self::PO_ARKU, null);
            $pocetnaNaArku = $a === 0 ? $pocetnaPozicija : 1;

            for ($pozicija = $pocetnaNaArku; $pozicija <= self::PO_ARKU && $indeksStavke < count($stavke); $pozicija++) {
                $slotovi[$pozicija - 1] = $stavke[$indeksStavke];
                $indeksStavke++;
            }

            $arci[] = $slotovi;
        }

        $pdf = PDF::loadView('pdf.nalepnice', ['arci' => $arci])
            ->setPaper('a4', 'portrait');

        return $pdf->stream('nalepnice.pdf');
    }
}
