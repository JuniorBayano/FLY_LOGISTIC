<?php

namespace App\Models;

use Database\Factories\ColisFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Colis : créé à la réception en Chine, suivi étape par étape jusqu'à la remise au guichet.
 *
 * @property int $id
 * @property string $code FL-4821-CMR
 * @property int $client_id
 * @property int|null $annonce_id
 * @property string $description
 * @property string $fret AERIEN | MARITIME
 * @property int $cartons
 * @property int|null $valeur_declaree
 * @property string $quantite kg ou m³, 3 décimales
 * @property string $quantite_facturee
 * @property int $tarif_applique copie du tarif à la création
 * @property int $montant FCFA
 * @property int $agence_retrait_id
 * @property string $statut RECU_CHINE | EN_TRANSIT | DEDOUANEMENT | PRET_RETRAIT | RETIRE
 * @property string|null $position
 * @property Carbon|null $arrivee_estimee
 * @property string $statut_paiement A_PAYER | PREUVE_ENVOYEE | REFUSE | PAYE
 * @property Carbon|null $pret_depuis arrivée à l'agence : départ du calcul du stockage
 * @property bool $special prix fixé par l'admin (par kg, par pièce ou par m³)
 * @property string|null $contenu ce que contient un colis spécial
 * @property string|null $unite KG | PIECE | M3, seulement pour un colis spécial
 * @property int $cree_par_admin_id
 * @property Carbon $cree_le
 * @property Carbon $modifie_le
 * @property-read Client $client
 * @property-read Agence $agenceRetrait
 * @property-read Annonce|null $annonce
 */
#[Table('colis', timestamps: false)]
class Colis extends Model
{
    /** @use HasFactory<ColisFactory> */
    use HasFactory;

    public const ETAPES = ['RECU_CHINE', 'EN_TRANSIT', 'DEDOUANEMENT', 'PRET_RETRAIT', 'RETIRE'];

    /** Unités possibles d'un colis spécial, par mode d'envoi */
    public const UNITES = ['AERIEN' => ['KG', 'PIECE'], 'MARITIME' => ['M3']];

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'special' => 'boolean',
            'cartons' => 'integer',
            'valeur_declaree' => 'integer',
            'quantite' => 'decimal:3',
            'quantite_facturee' => 'decimal:3',
            'tarif_applique' => 'integer',
            'montant' => 'integer',
            'arrivee_estimee' => 'date',
            'pret_depuis' => 'datetime',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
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
     * @return BelongsTo<Agence, $this>
     */
    public function agenceRetrait(): BelongsTo
    {
        return $this->belongsTo(Agence::class, 'agence_retrait_id');
    }

    /**
     * @return BelongsTo<Annonce, $this>
     */
    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class);
    }

    /**
     * Étapes dans l'ordre où elles ont été enregistrées.
     *
     * @return HasMany<HistoriqueColis, $this>
     */
    public function historique(): HasMany
    {
        return $this->hasMany(HistoriqueColis::class)->orderBy('date')->orderBy('id');
    }

    /**
     * Preuves de paiement envoyées pour ce colis, de la plus ancienne à la plus récente.
     *
     * @return HasMany<PreuvePaiement, $this>
     */
    public function preuves(): HasMany
    {
        return $this->hasMany(PreuvePaiement::class)->orderBy('envoye_le')->orderBy('id');
    }

    /**
     * Rappels de stockage déjà faits pour ce colis.
     *
     * @return HasMany<RappelStockage, $this>
     */
    public function rappels(): HasMany
    {
        return $this->hasMany(RappelStockage::class)->orderBy('jour');
    }

    /** Motif de la dernière preuve refusée, à montrer au client tant qu'il n'a pas renvoyé de preuve */
    public function motifRefus(): ?string
    {
        if ($this->statut_paiement !== 'REFUSE') {
            return null;
        }

        return $this->preuves->last(fn (PreuvePaiement $preuve): bool => $preuve->statut === 'REFUSEE')?->motif_refus;
    }

    public function estRetire(): bool
    {
        return $this->statut === 'RETIRE';
    }

    /** Fret encore dû : à payer, ou preuve refusée */
    public function resteAPayer(): bool
    {
        return in_array($this->statut_paiement, ['A_PAYER', 'REFUSE'], true);
    }

    /** Unité de facturation : celle choisie pour un colis spécial, sinon kg (aérien) ou m³ (maritime) */
    public function uniteFacturee(): string
    {
        return $this->unite ?? ($this->fret === 'AERIEN' ? 'KG' : 'M3');
    }

    /** « kg », « pièce(s) » ou « m³ » */
    public static function libelleUnite(string $unite, bool $pluriel = false): string
    {
        return match ($unite) {
            'PIECE' => $pluriel ? 'pièces' : 'pièce',
            'M3' => 'm³',
            default => 'kg',
        };
    }
}
