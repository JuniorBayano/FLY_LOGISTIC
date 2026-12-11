<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Note de suivi interne d'un litige (vérification, échange avec la Chine…), avec son auteur et son agence.
 *
 * @property int $id
 * @property int $litige_id
 * @property int $admin_id
 * @property int $agence_id
 * @property string $texte
 * @property Carbon $date
 * @property-read Admin $admin
 * @property-read Agence $agence
 */
#[Table('litige_message', timestamps: false)]
class LitigeMessage extends Model
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['date' => 'datetime'];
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
