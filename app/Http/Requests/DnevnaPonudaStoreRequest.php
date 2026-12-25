<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DnevnaPonudaStoreRequest extends FormRequest
{
    // public function authorize(): bool
    // {
    //     return auth()->check() && auth()->user()->role->naziv_role === 'Admin';
        
    // }

    public function rules(): array
    {
        return [
            'datum' => 'required|date|unique:dnevna_ponudas,datum',
            'aktivna' => 'boolean',
            // Bez jela sme da bude samo ponuda koja beleži čega iz stalne ponude nema.
            'jela' => 'required_without:izuzeta|array',
            'izuzeta' => 'array',
            'izuzeta.*' => 'integer|exists:jelos,id',
            'jela.*.id' => 'required|exists:jelos,id',
            'jela.*.cena' => 'required|numeric|min:0',
            'jela.*.kolicina_dostupna' => 'nullable|integer|min:0',
            'jela.*.specijalitet' => 'boolean',
        ];
    }
}