<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeriodRequest;
use App\Http\Requests\RezervacijaStoreRequest;
use App\Models\ComboDeo;
use App\Models\ComboObrok;
use App\Models\Firma;
use App\Models\Jelo;
use App\Models\User;
use App\Models\Rezervacija;
use App\Models\Status;
use App\Mail\NewOrderMail;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class RezervacijaController extends Controller
{

    public function index(PeriodRequest $request): Response
    {
        $firmaId = $request->firmaId();
        $rezervacije = Rezervacija::with('user')
            ->when($firmaId, fn (Builder $query) => $query->where('firma_id', $firmaId));

        return $this->pregled($request, $rezervacije, [
            'statusi' => Status::all(['id', 'naziv_statusa']),
            'firme' => Firma::orderBy('naziv')->get(['id', 'naziv']),
            'firmaId' => $firmaId,
            'mozeDaUpravlja' => true,
            'title' => 'Porudžbine',
        ]);
    }

    /**
     * Porudžbine svih naloga iz firme prijavljenog admina firme.
     */
    public function firma(PeriodRequest $request): Response
    {
        $rezervacije = Rezervacija::with('user:id,name')
            ->where('firma_id', $request->user()->firma_id);

        return $this->pregled($request, $rezervacije, [
            'mozeDaUpravlja' => false,
            'title' => 'Porudžbine firme',
        ]);
    }

    /**
     * @param  Builder<Rezervacija>  $rezervacije
     * @param  array<string, mixed>  $props
     */
    private function pregled(PeriodRequest $request, Builder $rezervacije, array $props): Response
    {
        return Inertia::render('Rezervacija/Index', [
            'rezervacije' => $rezervacije
                ->with(['firma:id,naziv', 'status', 'stavkas'])
                ->zaPeriod($request->odDatuma(), $request->doDatuma())
                ->orderByDesc('datum')
                ->orderByDesc('termin')
                ->orderByDesc('id')
                ->get(),
            'od' => $request->odDatuma(),
            'do' => $request->doDatuma(),
            'danas' => now()->toDateString(),
            ...$props,
        ]);
    }

    public function store(RezervacijaStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $dostupna = Jelo::dostupnaDanas();

        // Ako bilo koja stavka ne prođe, ne sme da ostane nepotpuna porudžbina.
        $rezervacija = DB::transaction(function () use ($validated, $dostupna) {
            $rezervacija = Rezervacija::create([
                'datum' => now()->toDateString(),
                'termin' => $validated['termin'] ?? null,
                'adresa' => $validated['adresa'] ?? auth()->user()->firma->adresa,
                'napomena' => $validated['napomena'] ?? null,
                'user_id' => auth()->id(),
                'firma_id' => auth()->user()->firma_id,
                'status_id' => Status::where('naziv_statusa', 'Evidentirana')->value('id'),
            ]);

            foreach ($validated['stavke'] as $stavka) {
                isset($stavka['combo_obrok_id'])
                    ? $this->dodajCombo($rezervacija, $stavka, $dostupna)
                    : $this->dodajJelo($rezervacija, $stavka, $dostupna);
            }

            return $rezervacija;
        });

        $rezervacija->load(['user', 'stavkas']);
        
        $adminEmails = User::whereHas('role', fn ($q) => $q->where('naziv_role', 'Admin'))
            ->pluck('email');

        $emails = array_unique([
            ...$adminEmails,
            $rezervacija->user->email,
        ]);

        //privremeno gasimo, palimo kad ode u prod!
        //Mail::to($emails)->send(new NewOrderMail($rezervacija));
        
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Porudžbina je poslata.',
        ]);

        return redirect()->route('home')->with('success', 'Porudžbina je poslata.');
    }

    /**
     * @param  array{jelo_id: int, kolicina: int}  $stavka
     * @param  Collection<int, Jelo>  $dostupna
     */
    private function dodajJelo(Rezervacija $rezervacija, array $stavka, Collection $dostupna): void
    {
        $jelo = $dostupna->get($stavka['jelo_id']);

        if (! $jelo) {
            $naziv = Jelo::whereKey($stavka['jelo_id'])->value('naziv_jela');
            throw ValidationException::withMessages(['stavke' => "{$naziv} nije dostupno danas."]);
        }

        $rezervacija->stavkas()->create([
            'jelo_id' => $jelo->id,
            'kolicina' => $stavka['kolicina'],
            'trenutna_cena' => $jelo->cenaDanas(),
        ]);
    }

    /**
     * @param  array{combo_obrok_id: int, kolicina: int, delovi: array<int, int>}  $stavka
     * @param  Collection<int, Jelo>  $dostupna
     */
    private function dodajCombo(Rezervacija $rezervacija, array $stavka, Collection $dostupna): void
    {
        $obrok = ComboObrok::where('aktivan', true)->with('delovi')->find($stavka['combo_obrok_id']);

        if (! $obrok) {
            throw ValidationException::withMessages(['stavke' => 'Izabrani combo obrok više nije u ponudi. Uklonite ga iz korpe.']);
        }

        // Korpa može da bude od juče, a sastav obroka ili ponuda u međuvremenu promenjeni.
        $delovi = $obrok->delovi->map(function (ComboDeo $deo) use ($obrok, $stavka, $dostupna) {
            $jeloId = $stavka['delovi'][$deo->id] ?? null;

            if (! $obrok->jelaZaDeo($deo, $dostupna)->has($jeloId)) {
                throw ValidationException::withMessages([
                    'stavke' => "Izbor za {$obrok->naziv} više nije dostupan. Uklonite ga iz korpe i sastavite ponovo.",
                ]);
            }

            return ['jelo_id' => $jeloId, 'porcija' => $deo->porcija];
        });

        $rezervacija->stavkas()->create([
            'combo_obrok_id' => $obrok->id,
            'kolicina' => $stavka['kolicina'],
            'trenutna_cena' => $obrok->cena,
        ])->delovi()->createMany($delovi);
    }

    public function promeniStatus(Request $request, Rezervacija $rezervacija): RedirectResponse
    {
        $validated = $request->validate([
            'status_id' => 'required|exists:statuses,id',
        ]);

        $rezervacija->update(['status_id' => $validated['status_id']]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Status je promenjen.',
        ]);
        
        return redirect()->back(fallback: route('rezervacija.index'));
    }

    public function moje()
    {
        return Inertia::render('Rezervacija/Moje', [
            'rezervacije' => Rezervacija::with(['status', 'stavkas'])
                ->where('user_id', auth()->id())
                ->orderByDesc('datum')
                ->orderByDesc('termin')
                ->get(),
            'title' => 'Moje porudžbine',
        ]);
    }
}
