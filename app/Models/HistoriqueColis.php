<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Une étape d'un colis : quoi, où, quand, et qui l'a enregistrée (admin + agence au moment de l'action).
 *
 * @property int $id
 * @property int $colis_id
 * @property string $statut
 * @property string|null $lieu
 * @property Carbon $date
 * @property int $admin_id
 * @property int $agence_id
 * @property bool $whatsapp_propose
 * @property string|null $motif retour à une étape précédente
 * @property-read Admin $admin
 * @property-read Agence $agence
 */
#[Table('historique_colis', timestamps: false)]
class HistoriqueColis extends Model
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'whatsapp_propose' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    /**
     * @return BelongsTo<Agence, $this>
     */
    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }
}
