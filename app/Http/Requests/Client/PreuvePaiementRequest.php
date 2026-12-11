<?php

namespace App\Http\Requests\Client;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Preuve de paiement du client : opérateur, code de transaction, numéro qui a payé, capture (5 Mo max).
 * Les noms des champs sont ceux du formulaire « Payer mon colis ».
 */
class PreuvePaiementRequest extends FormRequest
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
            'operateur' => ['required', 'in:ORANGE_MONEY,MTN_MOMO'],
            'transaction' => ['required', 'string', 'min:6', 'max:100'],
            'payeur' => ['required', 'string', 'max:20'],
            'fichier' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'operateur.*' => 'Choisissez votre moyen de paiement.',
            'transaction.*' => 'Recopiez le code de transaction reçu par SMS.',
            'payeur.*' => 'Entrez les 9 chiffres du numéro.',
            'fichier.max' => 'Image trop lourde (5 Mo maximum).',
            'fichier.mimes' => 'Envoyez une image (JPG, PNG ou WebP).',
            'fichier.*' => 'Ajoutez la capture de votre paiement.',
        ];
    }
}
