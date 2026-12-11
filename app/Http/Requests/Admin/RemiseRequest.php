<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Vérifications de la remise au guichet (cases cochées par l'admin) et tiers éventuel.
 */
class RemiseRequest extends FormRequest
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
            'cartons' => ['accepted'],
            'pieceIdentite' => ['accepted'],
            'stockageEncaisse' => ['nullable', 'boolean'],
            'tiers' => ['nullable', 'array'],
            'tiers.nom' => ['required_with:tiers', 'string', 'min:2', 'max:150'],
            'tiers.telephone' => ['required_with:tiers', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cartons.*' => 'Comptez et remettez tous les cartons.',
            'pieceIdentite.*' => 'Vérifiez la pièce d’identité.',
            'tiers.nom.*' => 'Entrez le nom du tiers.',
            'tiers.telephone.*' => 'Entrez les 9 chiffres du numéro du tiers.',
        ];
    }
}
