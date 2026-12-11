<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Adresse de l'entrepôt en Chine : exactement une pour l'aérien et une pour le maritime.
 *
 * @property int $id
 * @property string $fret AERIEN | MARITIME
 * @property string $ville
 * @property string $adresse_chinois
 * @property string $adresse_latin
 * @property string|null $code_postal
 * @property string|null $contact_nom
 * @property string|null $contact_telephone
 */
#[Table('adresse_chine', timestamps: false)]
class AdresseChine extends Model
{
    protected $guarded = ['id'];

    /**
     * Forme utilisée par les écrans (adresses.AERIEN / adresses.MARITIME).
     *
     * @return array{ville: string, chinois: string, latin: string, codePostal: string|null, contact: array{nom: string|null, telephone: string|null}}
     */
    public function versEcran(): array
    {
        return [
            'ville' => $this->ville,
            'chinois' => $this->adresse_chinois,
            'latin' => $this->adresse_latin,
            'codePostal' => $this->code_postal,
            'contact' => ['nom' => $this->contact_nom, 'telephone' => $this->contact_telephone],
        ];
    }
}
