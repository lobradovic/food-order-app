<?php

namespace App\Actions;

use App\Concerns\CitaCsv;
use App\Models\Jelo;
use App\Models\TipJela;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProcitajJelaIzCsv
{
    use CitaCsv;

    private const NAZIVI_KOLONA = [
        'naziv_jela' => ['naziv', 'naziv jela', 'jelo'],
        'tip' => ['tip', 'tip jela', 'vrsta', 'vrsta jela'],
        'cena' => ['cena', 'cena (rsd)', 'cena rsd'],
        'opis' => ['opis'],
        'stalna_ponuda' => ['stalna ponuda', 'stalna'],
    ];

    // Drugi nazivi za tipove iz baze, bez kvačica.
    private const DRUGI_NAZIVI_TIPOVA = [
        'glavna jela' => 'glavno jelo',
        'glavno' => 'glavno jelo',
        'supa' => 'supa/corba',
        'corba' => 'supa/corba',
        'supe' => 'supa/corba',
        'corbe' => 'supa/corba',
        'supe i corbe' => 'supa/corba',
        'salate' => 'salata',
        'peciva' => 'pecivo',
        'kolaci' => 'kolac',
        'desert' => 'kolac',
        'deserti' => 'kolac',
    ];

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function pravila(): array
    {
        return [
            'naziv_jela' => ['required', 'string', 'max:255'],
            'tip_jela_id' => ['required', 'exists:tipovi_jela,id'],
            'cena' => ['required', 'integer', 'min:0'],
            'opis' => ['nullable', 'string'],
            'stalna_ponuda' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, array{red: int, naziv_jela: string, tip: string, tip_jela_id: int|null, cena: int|string, opis: string|null, stalna_ponuda: bool|string|null, postoji: bool, greska: string|null}>
     */
    public function handle(string $sadrzaj): array
    {
        $linije = $this->linije($sadrzaj);
        $raspored = array_flip(array_keys(self::NAZIVI_KOLONA));
        $prvi = array_key_first($linije);
        $izZaglavlja = $prvi === null ? [] : $this->rasporedIzZaglavlja($linije[$prvi], self::NAZIVI_KOLONA);

        if (isset($izZaglavlja['naziv_jela'])) {
            $raspored = $izZaglavlja;
            unset($linije[$prvi]);
        }

        $tipovi = TipJela::pluck('naziv_tipa', 'id');
        $tipoviPoKljucu = $tipovi->map($this->kljuc(...))->flip();
        $redovi = [];

        foreach ($linije as $broj => $polja) {
            $polje = fn (string $kolona) => trim($polja[$raspored[$kolona] ?? -1] ?? '');
            $tip = $this->kljuc($polje('tip'));
            $tipId = $tipoviPoKljucu[self::DRUGI_NAZIVI_TIPOVA[$tip] ?? $tip] ?? null;

            $redovi[] = [
                'red' => $broj,
                'naziv_jela' => $polje('naziv_jela'),
                'tip' => $tipovi[$tipId] ?? $polje('tip'),
                'tip_jela_id' => $tipId,
                'cena' => $this->cena($polje('cena')),
                'opis' => $polje('opis') ?: null,
                'stalna_ponuda' => $this->daNe($polje('stalna_ponuda')),
            ];
        }

        return $this->saProverom($redovi, $tipovi->implode(', '));
    }

    /**
     * Čita i cene kako ih ispisuje Excel, npr. „1.250,00 RSD“.
     */
    private function cena(string $tekst): int|string
    {
        $broj = preg_replace('/\s|rsd|din\.?/iu', '', $tekst);

        if (str_contains($broj, ',')) {
            $broj = str_replace(['.', ','], ['', '.'], $broj);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $broj)) {
            $broj = str_replace('.', '', $broj);
        }

        return is_numeric($broj) && floor((float) $broj) === (float) $broj ? (int) $broj : $tekst;
    }

    private function daNe(string $tekst): bool|string|null
    {
        return match ($this->kljuc($tekst)) {
            '' => null,
            'da', '1', 'x', 'true' => true,
            'ne', '0', 'false' => false,
            default => $tekst,
        };
    }

    private function kljuc(string $tekst): string
    {
        return Str::lower(Str::ascii($tekst));
    }

    /**
     * @param  array<int, array<string, mixed>>  $redovi
     * @return array<int, array<string, mixed>>
     */
    private function saProverom(array $redovi, string $tipovi): array
    {
        $postojeca = Jelo::pluck('naziv_jela')->map(fn (string $naziv) => Str::lower($naziv))->flip();
        $videna = [];

        foreach ($redovi as &$red) {
            $naziv = Str::lower($red['naziv_jela']);
            $validator = Validator::make($red, self::pravila(), [
                'naziv_jela.required' => 'Nedostaje naziv.',
                'tip_jela_id.required' => $red['tip'] === '' ? 'Nedostaje tip jela.' : "Nepoznat tip „{$red['tip']}“. Može: {$tipovi}.",
                'cena.required' => 'Nedostaje cena.',
                'cena.integer' => 'Cena mora da bude ceo broj.',
                'cena.min' => 'Cena ne može da bude manja od nule.',
                'stalna_ponuda.boolean' => 'Stalna ponuda može da bude samo Da ili Ne.',
            ]);

            $red['postoji'] = $postojeca->has($naziv);
            $red['greska'] = match (true) {
                $validator->fails() => $validator->errors()->first(),
                isset($videna[$naziv]) => "Isto jelo je već u redu {$videna[$naziv]}.",
                default => null,
            };

            $videna[$naziv] ??= $red['red'];
        }

        return $redovi;
    }
}
