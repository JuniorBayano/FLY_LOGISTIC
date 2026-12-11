<?php

namespace App\Http\Requests\Client;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Profil du client : nom, email, ville, agence préférée (le numéro ne change pas).
 */
class ProfilRequest extends FormRequest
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
            'email' => ['required', 'string', 'email', 'max:150'],
            'ville' => ['required', 'string', 'max:50'],
            'agenceId' => ['required', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.*' => 'Entrez votre nom complet.',
            'email.max' => 'Adresse email trop longue.',
            'email.*' => 'Entrez une adresse email valide.',
            'ville.*' => 'Choisissez votre ville.',
            'agenceId.*' => 'Choisissez votre agence.',
        ];
    }
}
