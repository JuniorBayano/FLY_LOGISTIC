<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Action d'un admin : qui, depuis quelle agence, quoi, sur quoi et quand.
 *
 * @property int $id
 * @property int $admin_id
 * @property int $agence_id
 * @property string $action PARAMETRES_MODIFIES, ADMIN_CREE, COLIS_CREE…
 * @property string|null $cible_type
 * @property string|null $cible_code
 * @property array<string, mixed>|null $details
 * @property Carbon $date
 * @property-read Admin $admin
 * @property-read Agence $agence
 */
#[Table('journal_action', timestamps: false)]
class JournalAction extends Model
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
            'date' => 'datetime',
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
