<?php

namespace App\Http\Requests\Client;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Annonce d'un colis par le client (reprise de AnnonceDtos.NouvelleAnnonce).
 */
class NouvelleAnnonceRequest extends FormRequest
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
            'fret' => ['required', 'in:AERIEN,MARITIME'],
            'description' => ['required', 'string', 'min:3', 'max:255'],
            'cartons' => ['required', 'integer', 'min:1', 'max:999'],
            'fournisseur' => ['nullable', 'string', 'max:150'],
            'suivi' => ['nullable', 'string', 'max:100'],
            'agenceId' => ['required', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fret.*' => "Choisissez le mode d'envoi.",
            'description.required' => 'Décrivez le contenu du colis.',
            'description.*' => 'Décrivez le contenu du colis (3 caractères au moins).',
            'cartons.max' => '999 cartons au maximum.',
            'cartons.*' => 'Au moins 1 carton.',
            'fournisseur.*' => 'Nom du fournisseur trop long.',
            'suivi.*' => 'Numéro de suivi trop long.',
            'agenceId.*' => "Choisissez l'agence de retrait.",
        ];
    }
}
