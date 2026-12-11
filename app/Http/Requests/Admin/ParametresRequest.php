<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Écran Paramètres enregistré en une fois (mêmes champs et messages que l'ancien PUT /api/admin/parametres).
 * L'accès est réservé aux super admins par le middleware « super.admin ».
 */
class ParametresRequest extends FormRequest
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
        $regles = [
            'tarifs' => ['required', 'array'],
            'tarifs.aerien' => ['required', 'integer', 'min:1'],
            'tarifs.minimumAerien' => ['required', 'numeric', 'min:0'],
            'tarifs.maritime' => ['required', 'integer', 'min:1'],
            'tarifs.minimumMaritime' => ['required', 'numeric', 'min:0'],

            'stockage' => ['required', 'array'],
            'stockage.joursGratuits' => ['required', 'integer', 'min:0', 'max:365'],
            'stockage.parJour' => ['required', 'integer', 'min:0'],
            'stockage.rappels' => ['present', 'array', 'max:5'],
            'stockage.rappels.*' => ['required', 'integer', 'min:1', 'max:365'],
            'stockage.bloquer' => ['required', 'boolean'],

            'paiement' => ['required', 'array'],
            'paiement.nomCompte' => ['required', 'string', 'max:100'],
            'paiement.orangeMoney' => ['required', 'string', 'max:30'],
            'paiement.mtnMomo' => ['required', 'string', 'max:30'],
            'paiement.motifs' => ['required', 'array', 'min:1', 'max:20'],
            'paiement.motifs.*' => ['required', 'string', 'max:150'],

            'whatsapp' => ['required', 'array'],
            'whatsapp.reception' => ['required', 'boolean'],
            'whatsapp.statut' => ['required', 'boolean'],
            'whatsapp.valide' => ['required', 'boolean'],
            'whatsapp.refuse' => ['required', 'boolean'],
            'whatsapp.relance' => ['required', 'boolean'],

            'agences' => ['present', 'array'],
            'agences.*.id' => ['nullable', 'integer'],
            'agences.*.nom' => ['required', 'string', 'max:100'],
            'agences.*.pays' => ['nullable', 'in:CHINE,CAMEROUN'],
            'agences.*.adresse' => ['nullable', 'string', 'max:255'],
            'agences.*.horaires' => ['nullable', 'string', 'max:100'],
            'agences.*.note' => ['nullable', 'string', 'max:255'],
            'agences.*.whatsapp' => ['nullable', 'string', 'max:30'],
            'agences.*.actif' => ['required', 'boolean'],

            'adresses' => ['required', 'array'],

            'admins' => ['present', 'array'],
            'admins.*.id' => ['required', 'integer'],
            'admins.*.actif' => ['required', 'boolean'],
        ];

        foreach (['AERIEN', 'MARITIME'] as $fret) {
            $regles += [
                "adresses.{$fret}" => ['required', 'array'],
                "adresses.{$fret}.ville" => ['required', 'string', 'max:100'],
                "adresses.{$fret}.chinois" => ['required', 'string', 'max:255'],
                "adresses.{$fret}.latin" => ['required', 'string', 'max:255'],
                "adresses.{$fret}.codePostal" => ['nullable', 'string', 'max:20'],
                "adresses.{$fret}.contact.nom" => ['nullable', 'string', 'max:100'],
                "adresses.{$fret}.contact.telephone" => ['nullable', 'string', 'max:30'],
            ];
        }

        return $regles;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tarifs.aerien.*' => 'Le tarif aérien doit être supérieur à 0.',
            'tarifs.maritime.*' => 'Le tarif maritime doit être supérieur à 0.',
            'tarifs.minimumAerien.*' => 'Le minimum ne peut pas être négatif.',
            'tarifs.minimumMaritime.*' => 'Le minimum ne peut pas être négatif.',
            'stockage.joursGratuits.max' => '365 jours au maximum.',
            'stockage.joursGratuits.*' => 'Le nombre de jours gratuits ne peut pas être négatif.',
            'stockage.parJour.*' => 'Le prix par jour ne peut pas être négatif.',
            'stockage.rappels.max' => '5 rappels au maximum.',
            'stockage.rappels.*.max' => '365 jours au maximum.',
            'stockage.rappels.*.*' => 'Un rappel se fait au plus tôt le 1er jour.',
            'paiement.nomCompte.*' => 'Entrez le nom du compte.',
            'paiement.orangeMoney.*' => 'Entrez le numéro Orange Money.',
            'paiement.mtnMomo.*' => 'Entrez le numéro MTN MoMo.',
            'paiement.motifs.max' => '20 motifs au maximum.',
            'paiement.motifs.*.max' => 'Motif trop long.',
            'paiement.motifs.*' => 'Gardez au moins un motif de refus.',
            'agences.*.nom.*' => 'Entrez le nom de l’agence.',
            'adresses.*.ville.*' => 'Entrez la ville.',
            'adresses.*.chinois.*' => 'Entrez l’adresse en chinois.',
            'adresses.*.latin.*' => 'Entrez l’adresse en lettres latines.',
        ];
    }
}
