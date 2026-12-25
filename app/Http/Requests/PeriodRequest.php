<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PeriodRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'od' => ['nullable', 'required_with:do', 'date_format:Y-m-d'],
            'do' => ['nullable', 'required_with:od', 'date_format:Y-m-d', 'after_or_equal:od'],
            'firma' => ['nullable', 'integer', 'exists:firme,id'],
        ];
    }

    public function odDatuma(): string
    {
        return $this->validated('od') ?? now()->toDateString();
    }

    public function doDatuma(): string
    {
        return $this->validated('do') ?? now()->toDateString();
    }

    public function firmaId(): ?int
    {
        $firma = $this->validated('firma');

        return $firma === null ? null : (int) $firma;
    }
}
