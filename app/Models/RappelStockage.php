<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Rappel WhatsApp fait à un client dont le colis attend à l'agence (ex. au 5ᵉ et au 7ᵉ jour).
 * Un seul rappel par colis et par jour : les autres admins le voient comme fait.
 *
 * @property int $id
 * @property int $colis_id
 * @property int $jour jour depuis l'arrivée à l'agence
 * @property int $admin_id
 * @property int $agence_id
 * @property Carbon $fait_le
 * @property-read Colis $colis
 * @property-read Admin $admin
 */
#[Table('rappel_stockage', timestamps: false)]
class RappelStockage extends Model
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jour' => 'integer',
            'fait_le' => 'datetime',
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
