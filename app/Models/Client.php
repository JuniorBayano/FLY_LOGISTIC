<?php

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * Client : se connecte avec son numéro WhatsApp (guard « client »).
 * Sans mot de passe, c'est une fiche créée par un admin : le client la complète à l'inscription.
 *
 * @property int $id
 * @property string $code CL-0482
 * @property string $nom
 * @property string $telephone 9 chiffres, sans +237
 * @property string|null $email
 * @property string $ville
 * @property string|null $quartier
 * @property int|null $agence_preferee_id
 * @property bool $professionnel
 * @property string|null $mot_de_passe_hash
 * @property Carbon|null $inscrit_le
 * @property Carbon $cree_le
 * @property int|null $cree_par_admin_id
 * @property-read Agence|null $agencePreferee
 */
#[Table('client', timestamps: false)]
#[Hidden(['mot_de_passe_hash'])]
class Client extends Authenticatable
{
    /** @use HasFactory<ClientFactory> */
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
            'professionnel' => 'boolean',
            'inscrit_le' => 'datetime',
            'cree_le' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'mot_de_passe_hash';
    }

    /**
     * @return BelongsTo<Agence, $this>
     */
    public function agencePreferee(): BelongsTo
    {
        return $this->belongsTo(Agence::class, 'agence_preferee_id');
    }

    /** Fiche créée par un admin, pas encore inscrite : pas de mot de passe */
    public function aUnCompte(): bool
    {
        return $this->mot_de_passe_hash !== null;
    }

    /**
     * Emails insensibles à la casse : toujours enregistrés en minuscules.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (?string $valeur): ?string => $valeur === null ? null : mb_strtolower(trim($valeur)));
    }

    /**
     * Profil envoyé au frontend (même forme que l'ancien GET /api/auth/moi).
     *
     * @return array{type: string, id: int, nom: string, code: string, telephone: string, email?: string, ville: string, agence?: string, clientDepuis: string}
     */
    public function versUtilisateur(): array
    {
        return array_filter([
            'type' => 'CLIENT',
            'id' => $this->id,
            'nom' => $this->nom,
            'code' => $this->code,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'ville' => $this->ville,
            'agence' => $this->agencePreferee?->nom,
            'clientDepuis' => $this->cree_le->toIso8601ZuluString(),
        ], fn ($valeur) => $valeur !== null);
    }
}
