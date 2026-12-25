<?php

namespace App\Http\Controllers;

use App\Actions\ProcitajJelaIzCsv;
use App\Http\Requests\JeloStoreRequest;
use App\Http\Requests\JeloUpdateRequest;
use App\Models\Jelo;
use App\Models\TipJela;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class JeloController extends Controller
{
    private const MAX_REDOVA = 500;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Inertia::render('Jelo/Index', [
            'jela' => Jelo::with('tipJela')->orderBy('naziv_jela')->get(),
            'tipovi' => TipJela::all(['id', 'naziv_tipa']),
            'title' => 'Jela',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(JeloStoreRequest $request): RedirectResponse
    {
        Jelo::create($request->validated());

        return redirect()->route('jelo.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(JeloUpdateRequest $request, Jelo $jelo): RedirectResponse
    {
        $jelo->update($request->validated());

        return redirect()->route('jelo.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Jelo $jelo): RedirectResponse
    {
        $jelo->delete();

        return redirect()->route('jelo.index');
    }

    public function pregledCsv(Request $request, ProcitajJelaIzCsv $procitajCsv): RedirectResponse
    {
        $request->validate([
            'fajl' => ['required', 'file', 'extensions:csv,txt', 'max:1024'],
        ], [
            'fajl.required' => 'Izaberite CSV fajl.',
            'fajl.extensions' => 'Fajl mora biti CSV. U Excelu izaberite Sačuvaj kao, pa CSV.',
            'fajl.max' => 'Fajl je veći od 1 MB.',
        ]);

        $redovi = $procitajCsv->handle($request->file('fajl')->getContent());

        if ($redovi === []) {
            return back()->withErrors(['fajl' => 'U fajlu nema nijednog jela.']);
        }

        if (count($redovi) > self::MAX_REDOVA) {
            return back()->withErrors(['fajl' => 'Jednim fajlom može da se uveze najviše '.self::MAX_REDOVA.' jela.']);
        }

        Inertia::flash('pregledUvoza', $redovi);

        return redirect()->route('jelo.index');
    }

    /**
     * Nova jela se dodaju, a postojeća se menjaju samo ako je to traženo.
     */
    public function uvezi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'azuriraj' => 'boolean',
            'redovi' => ['required', 'array', 'max:'.self::MAX_REDOVA],
            ...Arr::prependKeysWith(ProcitajJelaIzCsv::pravila(), 'redovi.*.'),
        ]);

        [$dodato, $izmenjeno] = DB::transaction(function () use ($validated) {
            $postojeca = Jelo::all()->keyBy(fn (Jelo $jelo) => Str::lower($jelo->naziv_jela));
            $dodato = $izmenjeno = 0;

            foreach ($validated['redovi'] as $red) {
                // Prazna polja iz fajla ne brišu ono što je već upisano.
                $podaci = array_filter($red, fn ($vrednost) => $vrednost !== null);
                $jelo = $postojeca->get(Str::lower($red['naziv_jela']));

                if (! $jelo) {
                    $postojeca->put(Str::lower($red['naziv_jela']), Jelo::create($podaci));
                    $dodato++;
                } elseif ($validated['azuriraj'] ?? false) {
                    $jelo->update($podaci);
                    $izmenjeno++;
                }
            }

            return [$dodato, $izmenjeno];
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "Dodato jela: {$dodato}, izmenjeno: {$izmenjeno}."]);

        return redirect()->route('jelo.index');
    }
}
