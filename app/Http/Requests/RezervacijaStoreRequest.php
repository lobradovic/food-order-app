<?php

namespace App\Http\Requests;

use App\Rules\ValidanTermin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RezervacijaStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'adresa' => $this->pravilaZaAdresu(),
            'napomena' => 'nullable|string|max:1000',
            // Termin biraju samo fizička lica, sa firmama se dogovara posebno.
            'termin' => $this->user()->firma_id
                ? ['exclude']
                : ['required', 'integer', new ValidanTermin()],
            'stavke' => 'required|array|min:1',
            'stavke.*.combo_obrok_id' => 'nullable|integer',
            'stavke.*.delovi' => 'required_with:stavke.*.combo_obrok_id|array',
            'stavke.*.delovi.*' => 'integer',
            'stavke.*.jelo_id' => ['required_without:stavke.*.combo_obrok_id', 'prohibits:stavke.*.combo_obrok_id', 'integer', Rule::exists('jelos', 'id')->withoutTrashed()],
            'stavke.*.kolicina' => 'required|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'stavke.*.jelo_id.exists' => 'Neko jelo iz korpe više nije u ponudi. Uklonite ga i pokušajte ponovo.',
        ];
    }

    /**
     * Zaposlenima se isporučuje na adresu firme, a samo admin firme sme da navede drugu.
     *
     * @return array<int, string>
     */
    private function pravilaZaAdresu(): array
    {
        return match (true) {
            $this->user()->firma_id === null => ['required', 'string', 'max:255'],
            $this->user()->jeFirmaAdmin() => ['nullable', 'string', 'max:255'],
            default => ['exclude'],
        };
    }

    /**
     * Nalog firme može da poručuje tek kad glavni admin odobri firmu.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $firma = $this->user()->firma;

                if ($firma && ! $firma->jeOdobrena()) {
                    $validator->errors()->add('firma', "Poručivanje nije moguće jer firma {$firma->naziv} nije odobrena.");
                }
            },
        ];
    }
}
