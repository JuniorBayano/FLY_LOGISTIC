<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Correction d'un colis par un super admin : champs de la saisie à la réception, et le motif de la correction.
 * Contenu, unité et prix par unité ne servent qu'aux colis spéciaux (le service les exige alors).
 */
class CorrectionColisRequest extends FormRequest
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
            'description' => ['required', 'string', 'min:3', 'max:255'],
            'cartons' => ['required', 'integer', 'min:1', 'max:999'],
            'quantite' => ['required', 'numeric', 'min:0.001', 'max:99999'],
            'valeurDeclaree' => ['nullable', 'integer', 'min:0'],
            'agenceId' => ['required', 'integer'],
            'contenu' => ['nullable', 'string', 'min:3', 'max:255'],
            'unite' => ['nullable', 'in:KG,PIECE,M3'],
            'prixUnitaire' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'motif' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.*' => 'Décrivez la marchandise.',
            'cartons.max' => '999 cartons au maximum.',
            'cartons.*' => 'Au moins 1 carton.',
            'quantite.max' => 'Quantité trop grande.',
            'quantite.*' => 'Entrez le poids, le volume ou le nombre de pièces.',
            'valeurDeclaree.*' => 'La valeur déclarée ne peut pas être négative.',
            'agenceId.*' => "Choisissez l'agence de retrait.",
            'contenu.*' => 'Précisez ce que contient le colis.',
            'unite.*' => "Choisissez l'unité de prix.",
            'prixUnitaire.*' => 'Entrez le prix par unité (en FCFA).',
            'motif.*' => 'Expliquez la correction (5 caractères au moins).',
        ];
    }
}
