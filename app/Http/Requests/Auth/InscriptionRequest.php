<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Inscription d'un client (mêmes noms de champs et messages que l'ancienne API).
 */
class InscriptionRequest extends FormRequest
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
            'telephone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'ville' => ['required', 'string', 'max:50'],
            'motDePasse' => ['required', 'string', 'min:8', 'max:72'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Entrez votre nom complet.',
            'nom.min' => 'Entrez votre nom complet.',
            'nom.max' => 'Entrez votre nom complet.',
            'telephone.required' => 'Entrez les 9 chiffres de votre numéro.',
            'telephone.max' => 'Entrez les 9 chiffres de votre numéro.',
            'email.required' => 'Entrez une adresse email valide.',
            'email.email' => 'Entrez une adresse email valide.',
            'email.max' => 'Adresse email trop longue.',
            'ville.required' => 'Choisissez votre ville.',
            'ville.max' => 'Choisissez votre ville.',
            'motDePasse.required' => 'Au moins 8 caractères.',
            'motDePasse.min' => 'Entre 8 et 72 caractères.',
            'motDePasse.max' => 'Entre 8 et 72 caractères.',
        ];
    }
}
