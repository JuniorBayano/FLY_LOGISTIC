<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Résolution d'un litige : décision, montant (remboursement, geste commercial) et message au client.
 */
class ResolutionLitigeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:REMBOURSEMENT,GESTE_COMMERCIAL,REMPLACEMENT,SANS_SUITE'],
            'montant' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'commentaire' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.*' => 'Choisissez la décision.',
            'montant.*' => 'Indiquez le montant.',
            'commentaire.*' => 'Expliquez la décision au client.',
        ];
    }
}
