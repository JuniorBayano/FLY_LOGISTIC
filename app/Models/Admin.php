<?php

namespace App\Models;

use Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * Administrateur : se connecte avec son email (guard « admin »). Un super admin gère les paramètres et les admins.
 *
 * @property int $id
 * @property string $nom
 * @property string $email
 * @property string $mot_de_passe_hash
 * @property int $agence_id
 * @property bool $super_admin
 * @property bool $actif
 * @property Carbon $cree_le
 * @property Carbon|null $derniere_connexion
 * @property-read Agence $agence
 */
#[Table('admin', timestamps: false)]
#[Hidden(['mot_de_passe_hash'])]
class Admin extends Authenticatable
{
    /** @use HasFactory<AdminFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /** Pas de « se souvenir de moi » : pas de colonne remember_token */
    protected $rememberTokenName = '';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'super_admin' => 'boolean',
            'actif' => 'boolean',
            'cree_le' => 'datetime',
            'derniere_connexion' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'mot_de_passe_hash';
    }

    /**
     * @return BelongsTo<Agence, $this>
     */
    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    /**
     * Emails insensibles à la casse : toujours enregistrés en minuscules.
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $valeur): string => mb_strtolower(trim($valeur)));
    }

    /**
     * Profil envoyé au frontend (même forme que l'ancien GET /api/auth/moi).
     *
     * @return array{type: string, id: int, nom: string, email: string, agence: string, horaires?: string, superAdmin: bool}
     */
    public function versUtilisateur(): array
    {
        return array_filter([
            'type' => 'ADMIN',
            'id' => $this->id,
            'nom' => $this->nom,
            'email' => $this->email,
            'agence' => $this->agence->nom,
            'horaires' => $this->agence->horaires,
            'superAdmin' => $this->super_admin,
        ], fn ($valeur) => $valeur !== null);
    }
}
