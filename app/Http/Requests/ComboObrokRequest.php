<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ComboObrokRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role->naziv_role === 'Admin';
    }

    public function rules(): array
    {
        return [
            'naziv' => 'required|string|max:255',
            'opis' => 'nullable|string|max:1000',
            'cena' => 'required|integer|min:0',
            'aktivan' => 'boolean',
            'dozvoljen_specijalitet' => 'boolean',
            'delovi' => 'required|array|min:1|max:10',
            'delovi.*.tip_jela_id' => 'required|exists:tipovi_jela,id',
            'delovi.*.porcija' => ['required', 'numeric', Rule::in([0.5, 1])],
        ];
    }

    public function messages(): array
    {
        return [
            'naziv.required' => 'Unesite naziv obroka.',
            'cena.required' => 'Unesite cenu.',
            'cena.integer' => 'Cena mora da bude ceo broj.',
            'cena.min' => 'Cena ne može da bude manja od nule.',
            'delovi.required' => 'Dodajte bar jedan deo obroka.',
            'delovi.max' => 'Obrok može da ima najviše 10 delova.',
            'delovi.*.tip_jela_id.required' => 'Izaberite vrstu jela za svaki deo.',
        ];
    }
}
