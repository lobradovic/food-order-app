<?php

namespace App\Actions;

use App\Concerns\CitaCsv;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProcitajZaposleneIzCsv
{
    use CitaCsv;

    private const NAZIVI_KOLONA = [
        'ime' => ['ime'],
        'prezime' => ['prezime'],
        'email' => ['email', 'e-mail', 'mejl', 'imejl'],
    ];

    /**
     * @return array<int, array{red: int, ime: string, prezime: string, email: string, greska: string|null}>
     */
    public function handle(string $sadrzaj): array
    {
        $linije = $this->linije($sadrzaj);
        $raspored = ['ime' => 0, 'prezime' => 1, 'email' => 2];
        $prvi = array_key_first($linije);

        // Prvi red bez email adrese je zaglavlje.
        if ($prvi !== null && ! str_contains(implode('', $linije[$prvi]), '@')) {
            $izZaglavlja = $this->rasporedIzZaglavlja($linije[$prvi], self::NAZIVI_KOLONA);
            $raspored = count($izZaglavlja) === count($raspored) ? $izZaglavlja : $raspored;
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
