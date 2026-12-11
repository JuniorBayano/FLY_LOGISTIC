<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Nouveau mot de passe choisi avec le lien reçu par email.
 */
class ReinitialisationRequest extends FormRequest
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
            'jeton' => ['required', 'string'],
            'motDePasse' => ['required', 'string', 'min:8', 'max:72'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jeton.required' => 'Ce lien n’est plus valable. Demandez un nouveau lien.',
            'motDePasse.required' => 'Au moins 8 caractères.',
            'motDePasse.min' => 'Entre 8 et 72 caractères.',
            'motDePasse.max' => 'Entre 8 et 72 caractères.',
        ];
    }
}
