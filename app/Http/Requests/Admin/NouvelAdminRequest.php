<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Nouvel administrateur (super admin) : il recevra une invitation par email.
 */
class NouvelAdminRequest extends FormRequest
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
            'nom' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'agenceId' => ['required', 'integer'],
            'superAdmin' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.*' => 'Entrez le nom.',
            'email.*' => 'Adresse email invalide.',
            'agenceId.*' => 'Choisissez l’agence.',
        ];
    }
}
