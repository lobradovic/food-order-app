<?php

namespace App\Concerns;

use Illuminate\Support\Str;

/**
 * Čitanje CSV fajla, uključujući onaj iz srpskog Excela (tačka-zarez, windows-1250).
 */
trait CitaCsv
{
    /**
     * @return array<int, array<int, string>> Neprazni redovi, sa brojem reda iz fajla kao ključem.
     */
    private function linije(string $sadrzaj): array
    {
        $tekst = preg_split('/\r\n|\r|\n/', $this->uUtf8($sadrzaj)) ?: [];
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
     * @param  array<string, array<int, string>>  $naziviKolona  Kolona => nazivi koji se priznaju u zaglavlju.
     * @return array<string, int> Pozicije kolona koje su pronađene.
     */
    private function rasporedIzZaglavlja(array $zaglavlje, array $naziviKolona): array
    {
        $zaglavlje = array_map(fn (string $naziv) => Str::lower(trim($naziv)), $zaglavlje);
        $raspored = [];

        foreach ($naziviKolona as $kolona => $nazivi) {
            $pozicija = array_key_first(array_intersect($zaglavlje, $nazivi));

            if ($pozicija !== null) {
                $raspored[$kolona] = $pozicija;
            }
        }

        return $raspored;
    }

    private function uUtf8(string $sadrzaj): string
    {
        if (! mb_check_encoding($sadrzaj, 'UTF-8')) {
            $sadrzaj = iconv('CP1250', 'UTF-8//IGNORE', $sadrzaj) ?: '';
        }

        return Str::chopStart($sadrzaj, "\u{FEFF}");
    }
}
