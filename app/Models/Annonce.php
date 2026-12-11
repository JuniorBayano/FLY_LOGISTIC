<?php

namespace App\Models;

use Database\Factories\AnnonceFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Annonce : le client prévient qu'un fournisseur lui envoie un colis en Chine.
 * L'agent en Chine s'en sert pour reconnaître le carton à l'arrivée.
 *
 * @property int $id
 * @property string $code AN-121
 * @property int $client_id
 * @property string $description
 * @property string $fret AERIEN | MARITIME
 * @property int $cartons
 * @property string|null $fournisseur
 * @property string|null $suivi_fournisseur en majuscules, sans espaces
 * @property int $agence_retrait_id
 * @property string $statut EN_ATTENTE | RECU | ANNULEE
 * @property Carbon $cree_le
 * @property Carbon|null $annulee_le
 * @property-read Client $client
 * @property-read Agence $agenceRetrait
 * @property-read Colis|null $colis
 */
#[Table('annonce', timestamps: false)]
class Annonce extends Model
{
    /** @use HasFactory<AnnonceFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cartons' => 'integer',
            'cree_le' => 'datetime',
            'annulee_le' => 'datetime',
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
     * Colis créé à partir de cette annonce (une fois reçue en Chine).
     *
     * @return HasOne<Colis, $this>
     */
    public function colis(): HasOne
    {
        return $this->hasOne(Colis::class);
    }

    /**
     * Annonce vue par son client (même forme que l'ancien GET /api/client/annonces).
     *
     * @return array<string, mixed>
     */
    public function versClient(): array
    {
        return array_filter([
            'code' => $this->code,
            'description' => $this->description,
            'fret' => $this->fret,
            'cartons' => $this->cartons,
            'fournisseur' => $this->fournisseur,
            'suivi' => $this->suivi_fournisseur,
            'agence' => $this->agenceRetrait->nom,
            'statut' => $this->statut,
            'creeLe' => $this->cree_le->toIso8601ZuluString(),
            'colis' => $this->statut === 'RECU' ? $this->colis?->code : null,
        ], fn ($valeur) => $valeur !== null);
    }

    /**
     * Annonce vue par un admin : avec le client.
     *
     * @return array<string, mixed>
     */
    public function versAdmin(): array
    {
        return [
            ...$this->versClient(),
            'client' => ['code' => $this->client->code, 'nom' => $this->client->nom, 'telephone' => $this->client->telephone],
        ];
    }
}
