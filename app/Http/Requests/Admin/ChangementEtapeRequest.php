<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Nouvelle étape / position d'un colis (reprise de ColisDtos.ChangementEtape).
 */
class ChangementEtapeRequest extends FormRequest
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
            'statut' => ['required', 'in:RECU_CHINE,EN_TRANSIT,DEDOUANEMENT,PRET_RETRAIT,RETIRE'],
            'lieu' => ['nullable', 'string', 'max:255'],
            'arriveeEstimee' => ['nullable', 'date_format:Y-m-d'],
            'whatsapp' => ['nullable', 'boolean'],
            'motif' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'statut.*' => "Choisissez l'étape.",
            'lieu.*' => 'Position trop longue.',
            'arriveeEstimee.*' => 'Date d’arrivée invalide.',
            'motif.*' => 'Motif trop long (255 caractères au maximum).',
        ];
    }
}
