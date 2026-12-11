<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Remise d'un colis au guichet : qui, où, quand, vérifications faites, frais de stockage encaissés, tiers éventuel.
 *
 * @property int $id
 * @property int $colis_id
 * @property int $admin_id
 * @property int $agence_id
 * @property Carbon $date
 * @property int $jours_stockage jours payants
 * @property int $frais_stockage FCFA
 * @property string $stockage_mode AUCUN | ESPECES | MOBILE_MONEY
 * @property int|null $stockage_preuve_id
 * @property bool $cartons_verifies
 * @property bool $piece_identite_verifiee
 * @property bool $par_tiers
 * @property string|null $tiers_nom
 * @property string|null $tiers_telephone
 * @property-read Colis $colis
 * @property-read Admin $admin
 */
#[Table('remise', timestamps: false)]
class Remise extends Model
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'jours_stockage' => 'integer',
            'frais_stockage' => 'integer',
            'cartons_verifies' => 'boolean',
            'piece_identite_verifiee' => 'boolean',
            'par_tiers' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Colis, $this>
     */
    public function colis(): BelongsTo
    {
        return $this->belongsTo(Colis::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
