<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Litige ouvert au guichet : problème constaté, description, au moins une photo.
 */
class LitigeGuichetRequest extends FormRequest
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
            'type' => ['required', 'in:ENDOMMAGE,MANQUANT,MAUVAIS,CARTONS,AUTRE'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'photos' => ['required', 'array', 'min:1', 'max:3'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.*' => 'Choisissez le problème constaté.',
            'description.*' => 'Décrivez le problème constaté.',
            'photos.max' => '3 photos maximum.',
            'photos.*.max' => 'Une photo dépasse 5 Mo.',
            'photos.*.*' => 'Envoyez des photos (JPG, PNG ou WebP).',
            'photos.*' => 'Une photo est obligatoire.',
        ];
    }
}
