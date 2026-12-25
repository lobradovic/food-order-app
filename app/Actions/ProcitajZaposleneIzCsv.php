<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProcitajZaposleneIzCsv
{
    private const NAZIVI_KOLONA = [
        'ime' => ['ime'],
        'prezime' => ['prezime'],
        'email' => ['email', 'e-mail', 'mejl', 'imejl'],
    ];

    /**
     * Čita CSV, uključujući onaj iz srpskog Excela (tačka-zarez, windows-1250).
     *
     * @return array<int, array{red: int, ime: string, prezime: string, email: string, greska: string|null}>
     */
    public function handle(string $sadrzaj): array
    {
        $linije = $this->linije($this->uUtf8($sadrzaj));
        $raspored = ['ime' => 0, 'prezime' => 1, 'email' => 2];
        $prvi = array_key_first($linije);

        // Prvi red bez email adrese je zaglavlje.
        if ($prvi !== null && ! str_contains(implode('', $linije[$prvi]), '@')) {
            $raspored = $this->rasporedIzZaglavlja($linije[$prvi]) ?? $raspored;
            unset($linije[$prvi]);
        }

        $redovi = [];

        foreach ($linije as $broj => $polja) {
            $redovi[] = [
                'red' => $broj,
                'ime' => trim($polja[$raspored['ime']] ?? ''),
                'prezime' => trim($polja[$raspored['prezime']] ?? ''),
                'email' => Str::lower(trim($polja[$raspored['email']] ?? '')),
            ];
        }

        return $this->saGreskama($redovi);
    }

    private function uUtf8(string $sadrzaj): string
    {
        if (! mb_check_encoding($sadrzaj, 'UTF-8')) {
            $sadrzaj = iconv('CP1250', 'UTF-8//IGNORE', $sadrzaj) ?: '';
        }

        return Str::chopStart($sadrzaj, "\u{FEFF}");
    }

    /**
     * @return array<int, array<int, string>> Neprazni redovi, sa brojem reda iz fajla kao ključem.
     */
    private function linije(string $sadrzaj): array
    {
        $tekst = preg_split('/\r\n|\r|\n/', $sadrzaj) ?: [];
        $prvi = collect($tekst)->first(fn (string $red) => trim($red) !== '', '');
        $separator = collect([';', ',', "\t"])->sortByDesc(fn (string $znak) => substr_count($prvi, $znak))->first();

        $linije = [];

        foreach ($tekst as $indeks => $red) {
            $polja = str_getcsv($red, $separator, '"', '');

            if (trim(implode('', $polja)) !== '') {
                $linije[$indeks + 1] = $polja;
            }
        }

        return $linije;
    }

    /**
     * @param  array<int, string>  $zaglavlje
     * @return array<string, int>|null
     */
    private function rasporedIzZaglavlja(array $zaglavlje): ?array
    {
        $zaglavlje = array_map(fn (string $naziv) => Str::lower(trim($naziv)), $zaglavlje);
        $raspored = [];

        foreach (self::NAZIVI_KOLONA as $kolona => $nazivi) {
            $pozicija = array_key_first(array_intersect($zaglavlje, $nazivi));

            if ($pozicija === null) {
                return null;
            }

            $raspored[$kolona] = $pozicija;
        }

        return $raspored;
    }

    /**
     * @param  array<int, array{red: int, ime: string, prezime: string, email: string}>  $redovi
     * @return array<int, array{red: int, ime: string, prezime: string, email: string, greska: string|null}>
     */
    private function saGreskama(array $redovi): array
    {
        $zauzeti = User::withTrashed()
            ->whereIn('email', array_column($redovi, 'email'))
            ->pluck('email')
            ->flip();
        $videni = [];

        foreach ($redovi as &$red) {
            $validator = Validator::make(
                $red,
                KreirajZaposlenog::pravila(),
                KreirajZaposlenog::poruke(),
            );

            $red['greska'] = match (true) {
                $validator->fails() => $validator->errors()->first(),
                isset($videni[$red['email']]) => "Isti email je već u redu {$videni[$red['email']]}.",
                $zauzeti->has($red['email']) => KreirajZaposlenog::EMAIL_ZAUZET,
                default => null,
            };

            $videni[$red['email']] ??= $red['red'];
        }

        return $redovi;
    }
}
