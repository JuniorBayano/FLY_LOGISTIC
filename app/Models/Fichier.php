<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Fichier envoyé (capture de paiement, photo de litige), rangé sur le disque privé « local ».
 *
 * @property int $id
 * @property string $chemin relatif au disque local (storage/app/private)
 * @property string $nom_origine
 * @property string $type_mime
 * @property int $taille octets
 * @property Carbon $depose_le
 */
#[Table('fichier', timestamps: false)]
class Fichier extends Model
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'taille' => 'integer',
            'depose_le' => 'datetime',
        ];
    }

    /** 1 887 000 → « 1,8 Mo » ; 943 000 → « 921 Ko » */
    public function tailleLisible(): string
    {
        if ($this->taille < 1024 * 1024) {
            return max(1, (int) round($this->taille / 1024)).' Ko';
        }

        return str_replace('.', ',', number_format($this->taille / 1024 / 1024, 1)).' Mo';
    }
}
