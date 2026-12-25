<?php

namespace App\Http\Controllers;

use App\Http\Requests\ComboObrokRequest;
use App\Models\ComboObrok;
use App\Models\Jelo;
use App\Models\TipJela;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ComboObrokController extends Controller
{
    public function index(): Response
    {
        $dostupna = Jelo::dostupnaDanas();

        return Inertia::render('ComboObrok/Index', [
            'obroci' => ComboObrok::with('delovi.tipJela')->orderBy('naziv')->get()
                ->each(fn (ComboObrok $obrok) => $obrok->setAttribute('nedostaje', $obrok->vrsteBezJela($dostupna))),
            'tipovi' => TipJela::all(['id', 'naziv_tipa']),
            'title' => 'Combo obroci',
        ]);
    }

    public function store(ComboObrokRequest $request): RedirectResponse
    {
        return $this->sacuvaj($request, new ComboObrok);
    }

    public function update(ComboObrokRequest $request, ComboObrok $comboObrok): RedirectResponse
    {
        return $this->sacuvaj($request, $comboObrok);
    }

    public function destroy(ComboObrok $comboObrok): RedirectResponse
    {
        $comboObrok->delete();

        return redirect()->route('combo-obroci.index');
    }

    private function sacuvaj(ComboObrokRequest $request, ComboObrok $obrok): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $obrok) {
            $obrok->fill(Arr::except($validated, 'delovi'))->save();
            // Porudžbine čuvaju svoj sastav, pa delovi mogu da se upišu ispočetka.
            $obrok->delovi()->delete();
            $obrok->delovi()->createMany($validated['delovi']);
        });

        return redirect()->route('combo-obroci.index');
    }
}
