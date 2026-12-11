<?php

namespace App\Http\Requests\Client;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Changement de mot de passe par le client connecté.
 */
class MotDePasseRequest extends FormRequest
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
            'actuel' => ['required', 'string'],
            'nouveau' => ['required', 'string', 'min:8', 'max:72'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'actuel.required' => 'Entrez votre mot de passe actuel.',
            'nouveau.required' => 'Au moins 8 caractères.',
            'nouveau.*' => 'Entre 8 et 72 caractères.',
        ];
    }
}
