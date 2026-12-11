<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Expédition créée à la réception en Chine : client existant (clientCode) ou nouveau (nouveauClient), annonce liée facultative (reprise de ColisDtos.NouvelleExpedition).
 */
class NouvelleExpeditionRequest extends FormRequest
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
            'clientCode' => ['nullable', 'string'],
            'nouveauClient' => ['nullable', 'array'],
            'nouveauClient.nom' => ['required_with:nouveauClient', 'string', 'min:2', 'max:150'],
            'nouveauClient.telephone' => ['required_with:nouveauClient', 'string'],
            'nouveauClient.ville' => ['required_with:nouveauClient', 'string', 'max:50'],
            'nouveauClient.email' => ['nullable', 'string', 'email', 'max:150'],
            'annonceCode' => ['nullable', 'string'],
            'agenceId' => ['required', 'integer'],
            'description' => ['required', 'string', 'min:3', 'max:255'],
            'fret' => ['required', 'in:AERIEN,MARITIME'],
            'cartons' => ['required', 'integer', 'min:1', 'max:999'],
            'quantite' => ['required', 'numeric', 'min:0.001', 'max:99999'],
            'valeurDeclaree' => ['nullable', 'integer', 'min:0'],
            'whatsapp' => ['nullable', 'boolean'],
            // Colis spécial : contenu, unité et prix par unité fixés par l'admin
            'special' => ['nullable', 'boolean'],
            'contenu' => [Rule::requiredIf(fn (): bool => $this->boolean('special')), 'nullable', 'string', 'min:3', 'max:255'],
            'unite' => [Rule::requiredIf(fn (): bool => $this->boolean('special')), 'nullable', 'in:KG,PIECE,M3'],
            'prixUnitaire' => [Rule::requiredIf(fn (): bool => $this->boolean('special')), 'nullable', 'integer', 'min:1', 'max:100000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nouveauClient.nom.*' => 'Entrez le nom du client.',
            'nouveauClient.telephone.*' => 'Entrez les 9 chiffres du numéro WhatsApp.',
            'nouveauClient.ville.*' => 'Choisissez la ville.',
            'nouveauClient.email.*' => 'Adresse email invalide.',
            'agenceId.*' => "Choisissez l'agence de retrait.",
            'description.*' => 'Décrivez la marchandise.',
            'fret.*' => "Choisissez le mode d'envoi.",
            'cartons.max' => '999 cartons au maximum.',
            'cartons.*' => 'Au moins 1 carton.',
            'quantite.max' => 'Quantité trop grande.',
            'quantite.*' => 'Entrez le poids ou le volume.',
            'valeurDeclaree.*' => 'La valeur déclarée ne peut pas être négative.',
            'contenu.*' => 'Précisez ce que contient le colis.',
            'unite.*' => "Choisissez l'unité de prix.",
            'prixUnitaire.*' => 'Entrez le prix par unité (en FCFA).',
        ];
    }
}
