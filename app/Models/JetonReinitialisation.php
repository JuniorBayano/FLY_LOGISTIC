<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Lien « mot de passe oublié » ou invitation admin : seul le hash SHA-256 du jeton est stocké.
 * Appartient soit à un client, soit à un admin.
 *
 * @property int $id
 * @property string $jeton_hash
 * @property int|null $client_id
 * @property int|null $admin_id
 * @property Carbon $cree_le
 * @property Carbon $expire_le
 * @property Carbon|null $utilise_le
 * @property-read Client|null $client
 * @property-read Admin|null $admin
 */
#[Table('jeton_reinitialisation', timestamps: false)]
class JetonReinitialisation extends Model
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cree_le' => 'datetime',
            'expire_le' => 'datetime',
            'utilise_le' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function estUtilisable(): bool
    {
        return $this->utilise_le === null && now()->lessThan($this->expire_le);
    }
}
