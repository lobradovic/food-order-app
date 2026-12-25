<?php

namespace App\Http\Controllers;

use App\Models\Firma;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FirmaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Firma/Index', [
            'firme' => Firma::with('administratori:id,name,email,firma_id')
                ->orderByRaw('case when status = ? then 0 else 1 end', [Firma::NA_CEKANJU])
                ->orderBy('naziv')
                ->get(),
            'title' => 'Firme',
        ]);
    }

    public function promeniStatus(Request $request, Firma $firma): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([Firma::ODOBRENA, Firma::BLOKIRANA])],
        ]);

        $firma->status = $validated['status'];
        $firma->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $firma->jeOdobrena() ? 'Firma je odobrena.' : 'Firma je blokirana.',
        ]);

        return redirect()->route('firma.index');
    }
}
