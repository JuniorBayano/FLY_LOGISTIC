<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Connexion : numéro WhatsApp (client) ou email (admin) + mot de passe.
 */
class ConnexionRequest extends FormRequest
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
            'identifiant' => ['required', 'string', 'max:150'],
            'motDePasse' => ['required', 'string', 'max:72'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifiant.required' => 'Entrez votre numéro ou votre email.',
            'motDePasse.required' => 'Entrez votre mot de passe.',
        ];
    }
}
