<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Firma;
use App\Models\Role;
use App\Models\User;
use App\Rules\ValidanPib;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * Pravno lice uz nalog dobija i firmu, koja čeka odobrenje glavnog admina.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $jePravnoLice = ($input['tip_naloga'] ?? null) === 'pravno';

        // Brojevi se često kopiraju sa razmacima ili prefiksom RS.
        foreach (['firma_pib', 'firma_maticni_broj'] as $polje) {
            if (is_string($input[$polje] ?? null)) {
                $input[$polje] = preg_replace('/^RS|[\s.\-]+/iu', '', trim($input[$polje]));
            }
        }

        Validator::make($input, [
            'tip_naloga' => ['nullable', Rule::in(['fizicko', 'pravno'])],
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            ...($jePravnoLice ? $this->firmaRules() : []),
        ], $this->firmaMessages())->validate();

        return DB::transaction(function () use ($input, $jePravnoLice) {
            $user = new User([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            if ($jePravnoLice) {
                $firma = Firma::create([
                    'naziv' => $input['firma_naziv'],
                    'pib' => $input['firma_pib'],
                    'maticni_broj' => $input['firma_maticni_broj'],
                    'email' => $input['firma_email'],
                    'adresa' => $input['firma_adresa'],
                ]);

                $user->firma()->associate($firma);
                $user->role()->associate(Role::where('naziv_role', 'Firma admin')->firstOrFail());
            }

            $user->save();

            return $user;
        });
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function firmaRules(): array
    {
        return [
            'firma_naziv' => ['required', 'string', 'max:255'],
            'firma_pib' => ['required', new ValidanPib, Rule::unique(Firma::class, 'pib')],
            'firma_maticni_broj' => ['required', 'digits:8'],
            'firma_email' => ['required', 'string', 'email', 'max:255'],
            'firma_adresa' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function firmaMessages(): array
    {
        return [
            'firma_naziv.required' => 'Unesite naziv firme.',
            'firma_pib.required' => 'Unesite PIB.',
            'firma_pib.unique' => 'Firma sa ovim PIB-om je već registrovana.',
            'firma_maticni_broj.required' => 'Unesite matični broj.',
            'firma_maticni_broj.digits' => 'Matični broj mora imati tačno 8 cifara.',
            'firma_email.required' => 'Unesite email firme.',
            'firma_email.email' => 'Email firme nije ispravan.',
            'firma_adresa.required' => 'Unesite adresu firme.',
        ];
    }
}
