<?php

namespace App\Http\Controllers;

use App\Actions\KreirajZaposlenog;
use App\Actions\ProcitajZaposleneIzCsv;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ZaposleniController extends Controller
{
    private const MAX_REDOVA = 500;

    public function __construct(private KreirajZaposlenog $kreirajZaposlenog) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Zaposleni/Index', [
            'zaposleni' => $this->zaposleni($request)
                ->orderBy('name')
                ->get()
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'aktivan' => ! $user->trashed(),
                    'ceka_prvu_prijavu' => $user->mora_promeniti_lozinku,
                ]),
            'title' => 'Zaposleni',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->emailMalimSlovima($request);

        $pravila = KreirajZaposlenog::pravila();
        $pravila['email'][] = Rule::unique(User::class);
        $validated = $request->validate($pravila, KreirajZaposlenog::poruke());

        $nalog = $this->kreirajZaposlenog->handle($request->user()->firma, $validated);

        return $this->saLozinkama([$nalog]);
    }

    public function pregledCsv(Request $request, ProcitajZaposleneIzCsv $procitajCsv): RedirectResponse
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
            return back()->withErrors(['fajl' => 'U fajlu nema nijednog zaposlenog.']);
        }

        if (count($redovi) > self::MAX_REDOVA) {
            return back()->withErrors(['fajl' => 'Jednim fajlom može da se uveze najviše '.self::MAX_REDOVA.' zaposlenih.']);
        }

        Inertia::flash('pregledUvoza', $redovi);

        return redirect()->route('zaposleni.index');
    }

    public function uvezi(Request $request): RedirectResponse
    {
        $request->merge([
            'redovi' => collect($request->array('redovi'))
                ->map(fn ($red) => is_array($red) && is_string($red['email'] ?? null)
                    ? [...$red, 'email' => Str::lower($red['email'])]
                    : $red)
                ->all(),
        ]);

        $pravila = collect(KreirajZaposlenog::pravila())
            ->mapWithKeys(fn (array $pravilo, string $polje) => ["redovi.*.{$polje}" => $pravilo])
            ->all();
        $pravila['redovi.*.email'][] = 'distinct';
        $pravila['redovi.*.email'][] = Rule::unique(User::class, 'email');

        $validated = $request->validate([
            'redovi' => ['required', 'array', 'max:'.self::MAX_REDOVA],
            ...$pravila,
        ]);

        $firma = $request->user()->firma;
        $nalozi = DB::transaction(fn () => array_map(
            fn (array $red) => $this->kreirajZaposlenog->handle($firma, $red),
            $validated['redovi'],
        ));

        return $this->saLozinkama($nalozi);
    }

    public function novaLozinka(Request $request, int $zaposleni): RedirectResponse
    {
        $user = $this->zaposleni($request)->withoutTrashed()->findOrFail($zaposleni);

        return $this->saLozinkama([$this->kreirajZaposlenog->postaviPrivremenuLozinku($user)]);
    }

    public function deaktiviraj(Request $request, int $zaposleni): RedirectResponse
    {
        $this->zaposleni($request)->findOrFail($zaposleni)->delete();

        return $this->saPorukom('Nalog je deaktiviran.');
    }

    public function aktiviraj(Request $request, int $zaposleni): RedirectResponse
    {
        $this->zaposleni($request)->findOrFail($zaposleni)->restore();

        return $this->saPorukom('Nalog je ponovo aktivan.');
    }

    /**
     * Zaposleni isključivo iz firme prijavljenog admina, bez naloga koje su korisnici sami obrisali.
     */
    private function zaposleni(Request $request): HasMany
    {
        return $request->user()->firma->users()
            ->withTrashed()
            ->whereHas('role', fn ($q) => $q->where('naziv_role', 'Korisnik'))
            ->whereNotLike('email', '%@obrisan.invalid');
    }

    private function emailMalimSlovima(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
    }

    /**
     * @param  array<int, array{name: string, email: string, lozinka: string}>  $nalozi
     */
    private function saLozinkama(array $nalozi): RedirectResponse
    {
        Inertia::flash('noviNalozi', $nalozi);

        return redirect()->route('zaposleni.index');
    }

    private function saPorukom(string $poruka): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $poruka]);

        return redirect()->route('zaposleni.index');
    }
}
