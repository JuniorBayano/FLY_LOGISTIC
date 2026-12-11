<?php

namespace App\Models;

use Database\Factories\LitigeFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Litige : réclamation du client (« Signaler un problème ») ou problème constaté au guichet.
 * Suivi interne par les admins (notes), puis résolution communiquée au client.
 *
 * @property int $id
 * @property string $code LT-017
 * @property int $colis_id
 * @property int $client_id
 * @property string $type ENDOMMAGE | MANQUANT | MAUVAIS | CARTONS | RETARD | PAIEMENT | AUTRE
 * @property string $description
 * @property string $source CLIENT | GUICHET
 * @property int|null $ouvert_par_admin_id
 * @property string $statut OUVERT | EN_COURS | RESOLU
 * @property Carbon $ouvert_le
 * @property string|null $resolution_type REMBOURSEMENT | GESTE_COMMERCIAL | REMPLACEMENT | SANS_SUITE
 * @property int|null $resolution_montant
 * @property string|null $resolution_message
 * @property int|null $resolu_par_admin_id
 * @property Carbon|null $resolu_le
 * @property-read Colis $colis
 * @property-read Client $client
 * @property-read Admin|null $ouvertPar
 * @property-read Admin|null $resoluPar
 */
#[Table('litige', timestamps: false)]
class Litige extends Model
{
    /** @use HasFactory<LitigeFactory> */
    use HasFactory;

    /** Libellés affichés (écrans et messages WhatsApp) */
    public const TYPES = [
        'ENDOMMAGE' => 'Colis endommagé',
        'MANQUANT' => 'Article manquant',
        'MAUVAIS' => 'Mauvais article',
        'CARTONS' => 'Nombre de cartons incorrect',
        'RETARD' => 'Retard',
        'PAIEMENT' => 'Paiement',
        'AUTRE' => 'Autre',
    ];

    /** Types pour lesquels le client doit joindre au moins une photo */
    public const TYPES_AVEC_PHOTO = ['ENDOMMAGE', 'MANQUANT', 'MAUVAIS'];

    public const RESOLUTIONS = [
        'REMBOURSEMENT' => 'Remboursement',
        'GESTE_COMMERCIAL' => 'Geste commercial',
        'REMPLACEMENT' => 'Remplacement de l’article',
        'SANS_SUITE' => 'Sans suite (réclamation non fondée)',
    ];

    /** Résolutions qui demandent un montant en FCFA */
    public const RESOLUTIONS_AVEC_MONTANT = ['REMBOURSEMENT', 'GESTE_COMMERCIAL'];

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ouvert_le' => 'datetime',
            'resolution_montant' => 'integer',
            'resolu_le' => 'datetime',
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
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function ouvertPar(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'ouvert_par_admin_id');
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function resoluPar(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'resolu_par_admin_id');
    }

    /**
     * @return BelongsToMany<Fichier, $this>
     */
    public function photos(): BelongsToMany
    {
        return $this->belongsToMany(Fichier::class, 'litige_photo')->orderBy('fichier.id');
    }

    /**
     * Suivi interne, du plus ancien au plus récent : jamais montré au client.
     *
     * @return HasMany<LitigeMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(LitigeMessage::class)->orderBy('date')->orderBy('id');
    }
}
