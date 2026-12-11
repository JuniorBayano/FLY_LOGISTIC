<?php

namespace App\Models;

use Database\Factories\AgenceFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Agence Fly Logistics : en Chine (réception) ou au Cameroun (retrait).
 *
 * @property int $id
 * @property string $nom
 * @property string $pays CHINE | CAMEROUN
 * @property string|null $adresse
 * @property string|null $horaires
 * @property string|null $note
 * @property string|null $whatsapp
 * @property bool $actif
 */
#[Table('agence', timestamps: false)]
class Agence extends Model
{
    /** @use HasFactory<AgenceFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }
}
