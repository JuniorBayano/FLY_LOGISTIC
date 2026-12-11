<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Fiche client créée par un admin : le client n'a pas encore de compte (reprise de ClientDtos.NouveauClient).
 */
class NouveauClientRequest extends FormRequest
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
            'nom' => ['required', 'string', 'min:2', 'max:150'],
            'telephone' => ['required', 'string'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'ville' => ['required', 'string', 'max:50'],
            'agenceId' => ['required', 'integer'],
            'professionnel' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.*' => 'Entrez le nom.',
            'telephone.*' => 'Entrez les 9 chiffres du numéro.',
            'email.max' => 'Adresse email trop longue.',
            'email.*' => 'Adresse email invalide.',
            'ville.*' => 'Choisissez la ville.',
            'agenceId.*' => "Choisissez l'agence.",
        ];
    }
}
