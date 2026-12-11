<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Réglages de l'entreprise : une seule ligne (id = 1).
 *
 * @property int $id
 * @property int $tarif_aerien FCFA / kg
 * @property string $minimum_aerien kg, 3 décimales
 * @property int $tarif_maritime FCFA / m³
 * @property string $minimum_maritime m³, 3 décimales
 * @property int $jours_gratuits
 * @property int $stockage_par_jour FCFA / jour / colis
 * @property bool $bloquer_remise_si_impaye
 * @property string $nom_compte_paiement
 * @property string $numero_orange_money
 * @property string $numero_mtn_momo
 * @property bool $wa_reception
 * @property bool $wa_statut
 * @property bool $wa_paiement_valide
 * @property bool $wa_paiement_refuse
 * @property bool $wa_relance
 * @property array<int, int> $rappels_stockage
 * @property Carbon $modifie_le
 * @property int|null $modifie_par_admin_id
 * @property-read Admin|null $modifiePar
 */
#[Table('parametres', timestamps: false)]
class Parametres extends Model
{
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tarif_aerien' => 'integer',
            'minimum_aerien' => 'decimal:3',
            'tarif_maritime' => 'integer',
            'minimum_maritime' => 'decimal:3',
            'jours_gratuits' => 'integer',
            'stockage_par_jour' => 'integer',
            'bloquer_remise_si_impaye' => 'boolean',
            'wa_reception' => 'boolean',
            'wa_statut' => 'boolean',
            'wa_paiement_valide' => 'boolean',
            'wa_paiement_refuse' => 'boolean',
            'wa_relance' => 'boolean',
            'rappels_stockage' => 'array',
            'modifie_le' => 'datetime',
        ];
    }

    /** La ligne unique des réglages */
    public static function charger(): self
    {
        return self::query()->findOrFail(1);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function modifiePar(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'modifie_par_admin_id');
    }
}
