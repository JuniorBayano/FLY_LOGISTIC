<?php

namespace App\Http\Requests\Client;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * « Signaler un problème » : type, description et jusqu'à 3 photos (obligatoires pour un colis abîmé ou incomplet).
 */
class SignalementRequest extends FormRequest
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
            'type' => ['required', 'in:ENDOMMAGE,MANQUANT,MAUVAIS,RETARD,PAIEMENT,AUTRE'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:3'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.*' => 'Choisissez le type de problème.',
            'description.*' => 'Expliquez le problème en quelques mots (10 caractères minimum).',
            'photos.max' => '3 photos maximum.',
            'photos.*.max' => 'Une photo dépasse 5 Mo.',
            'photos.*.*' => 'Envoyez des photos (JPG, PNG ou WebP).',
        ];
    }
}
