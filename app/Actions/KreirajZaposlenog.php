<?php

namespace App\Actions;

use App\Models\Firma;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class KreirajZaposlenog
{
    public const EMAIL_ZAUZET = 'Nalog sa ovim emailom već postoji.';

    // Bez znakova koji se lako pomešaju (0/o, 1/l/i).
    private const ZNAKOVI = 'abcdefghjkmnpqrstuvwxyz23456789';

    private const DUZINA_LOZINKE = 10;

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function pravila(): array
    {
        return [
            'ime' => ['required', 'string', 'max:100'],
            'prezime' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function poruke(): array
    {
        return [
            'ime.required' => 'Nedostaje ime.',
            'prezime.required' => 'Nedostaje prezime.',
            'email.required' => 'Nedostaje email.',
            'email.email' => 'Email nije ispravan.',
            'email.unique' => self::EMAIL_ZAUZET,
        ];
    }

    /**
     * @param  array{ime: string, prezime: string, email: string}  $podaci
     * @return array{name: string, email: string, lozinka: string}
     */
    public function handle(Firma $firma, array $podaci): array
    {
        $user = new User([
            'name' => "{$podaci['ime']} {$podaci['prezime']}",
            'email' => Str::lower($podaci['email']),
        ]);
        $user->firma()->associate($firma);
        $user->role()->associate(Role::where('naziv_role', 'Korisnik')->firstOrFail());

        return $this->postaviPrivremenuLozinku($user);
    }

    /**
     * Lozinka se vraća samo ovde, u bazi ostaje njen heš.
     *
     * @return array{name: string, email: string, lozinka: string}
     */
    public function postaviPrivremenuLozinku(User $user): array
    {
        $lozinka = '';

        for ($i = 0; $i < self::DUZINA_LOZINKE; $i++) {
            $lozinka .= self::ZNAKOVI[random_int(0, strlen(self::ZNAKOVI) - 1)];
        }

        // Nasumična lozinka kratkog veka; manji broj rundi drži uvoz stotina naloga ispod par sekundi.
        $hes = Hash::make($lozinka, ['rounds' => min(8, (int) config('hashing.bcrypt.rounds', 12))]);

        $user->forceFill([
            'password' => $hes,
            'mora_promeniti_lozinku' => true,
            'remember_token' => Str::random(60),
        ])->save();

        return ['name' => $user->name, 'email' => $user->email, 'lozinka' => $lozinka];
    }
}
