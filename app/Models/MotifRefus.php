<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Motif proposé à l'admin quand il refuse une preuve de paiement.
 *
 * @property int $id
 * @property string $libelle
 * @property int $ordre
 */
#[Table('motif_refus', timestamps: false)]
class MotifRefus extends Model
{
    protected $guarded = ['id'];
}
