<?php

namespace App\Models;

use Database\Factories\PreuvePaiementFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Preuve de paiement Orange Money / MTN MoMo envoyée par un client : un admin la valide ou la refuse avec un motif.
 * Un code de transaction (référence) ne peut valider qu'une seule preuve.
 *
 * @property int $id
 * @property string $code PP-502
 * @property int $colis_id
 * @property int $client_id
 * @property string $objet FRET | STOCKAGE
 * @property string $operateur ORANGE_MONEY | MTN_MOMO
 * @property string $reference code de transaction, en majuscules
 * @property string $numero_payeur 9 chiffres
 * @property int $montant_attendu
 * @property int $fichier_id
 * @property string $statut EN_ATTENTE | VALIDEE | REFUSEE
 * @property string|null $motif_refus
 * @property int|null $traite_par_admin_id
 * @property Carbon|null $traite_le
 * @property Carbon $envoye_le
 * @property-read Colis $colis
 * @property-read Client $client
 * @property-read Fichier $fichier
 * @property-read Admin|null $traitePar
 */
#[Table('preuve_paiement', timestamps: false)]
class PreuvePaiement extends Model
{
    /** @use HasFactory<PreuvePaiementFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'montant_attendu' => 'integer',
            'traite_le' => 'datetime',
            'envoye_le' => 'datetime',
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
     * @return BelongsTo<Fichier, $this>
     */
    public function fichier(): BelongsTo
    {
        return $this->belongsTo(Fichier::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function traitePar(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'traite_par_admin_id');
    }

    /**
     * Autre preuve déjà validée avec le même code de transaction (doublon à bloquer), s'il y en a une.
     */
    public function doublon(): ?self
    {
        return self::with('colis')->where('statut', 'VALIDEE')->whereKeyNot($this->id)
            ->whereRaw('upper(reference) = ?', [mb_strtoupper($this->reference)])->first();
    }
}
