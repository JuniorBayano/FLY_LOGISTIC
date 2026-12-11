<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Fichier;
use App\Models\Litige;
use App\Models\LitigeMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Litiges : signalés par le client ou ouverts au guichet, suivis par les admins (notes internes), puis résolus.
 */
class LitigeService
{
    public function __construct(private FichierService $fichiers, private JournalService $journal) {}

    /**
     * « Signaler un problème » sur un de ses colis.
     *
     * @param  list<UploadedFile>  $photos
     *
     * @throws ValidationException
     */
    public function signaler(Client $client, string $codeColis, string $type, string $description, array $photos): Litige
    {
        $colis = Colis::where('code', $codeColis)->where('client_id', $client->id)->first()
            ?? throw ValidationException::withMessages(['general' => 'Colis introuvable.']);
        if (in_array($type, Litige::TYPES_AVEC_PHOTO, true) && $photos === []) {
            throw ValidationException::withMessages(['photos' => 'Ajoutez au moins une photo pour ce type de problème.']);
        }

        return $this->ouvrir($colis, $type, $description, 'CLIENT', null, $photos);
    }

    /**
     * Problème constaté au guichet (photo obligatoire), tracé dans le journal.
     *
     * @param  list<UploadedFile>  $photos
     *
     * @throws ValidationException
     */
    public function ouvrirAuGuichet(string $codeColis, string $type, string $description, array $photos, Admin $auteur): Litige
    {
        $colis = Colis::where('code', $codeColis)->first()
            ?? throw ValidationException::withMessages(['general' => 'Colis introuvable.']);

        $litige = $this->ouvrir($colis, $type, $description, 'GUICHET', $auteur, $photos);
        $this->journal->noter($auteur, 'LITIGE_OUVERT', 'LITIGE', $litige->code, ['colis' => $colis->code, 'type' => $type]);

        return $litige;
    }

    /**
     * @param  list<UploadedFile>  $photos
     */
    private function ouvrir(Colis $colis, string $type, string $description, string $source, ?Admin $auteur, array $photos): Litige
    {
        return DB::transaction(function () use ($colis, $type, $description, $source, $auteur, $photos): Litige {
            $litige = Litige::create([
                'code' => sprintf('LT-%03d', Compteurs::suivant('LITIGE')),
                'colis_id' => $colis->id,
                'client_id' => $colis->client_id,
                'type' => $type,
                'description' => trim($description),
                'source' => $source,
                'ouvert_par_admin_id' => $auteur?->id,
                'statut' => 'OUVERT',
                'ouvert_le' => now(),
            ]);
            foreach ($photos as $photo) {
                $litige->photos()->attach($this->fichiers->enregistrer($photo, 'litiges')->id);
            }

            return $litige;
        });
    }

    /**
     * Tous les litiges, du plus récent au plus ancien (écran « Litiges »).
     *
     * @return list<array<string, mixed>>
     */
    public function tous(): array
    {
        return Litige::with(['colis', 'client', 'ouvertPar.agence', 'resoluPar.agence', 'photos', 'messages.admin', 'messages.agence'])
            ->latest('ouvert_le')->latest('id')->get()
            ->map(fn (Litige $litige): array => $this->versAdmin($litige))->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function versAdmin(Litige $litige): array
    {
        $litige->loadMissing(['colis', 'client', 'ouvertPar.agence', 'resoluPar.agence', 'photos', 'messages.admin', 'messages.agence']);

        return array_filter([
            'id' => $litige->code,
            'colis' => $litige->colis->code,
            'client' => ['nom' => $litige->client->nom, 'phone' => $litige->client->telephone],
            'type' => $litige->type,
            'motif' => Litige::TYPES[$litige->type],
            'source' => $litige->source,
            'description' => $litige->description,
            'photos' => $litige->photos->map(fn (Fichier $photo): array => [
                'nom' => $photo->nom_origine,
                'url' => route('admin.litiges.photo', [$litige->code, $photo->id]),
            ])->all(),
            'ouvertLe' => $litige->ouvert_le->toIso8601ZuluString(),
            'ouvertPar' => $litige->ouvertPar ? ['nom' => $litige->ouvertPar->nom, 'agence' => $litige->ouvertPar->agence->nom] : null,
            'statut' => $litige->statut,
            'suivi' => $litige->messages->map(fn (LitigeMessage $message): array => [
                'date' => $message->date->toIso8601ZuluString(),
                'par' => ['nom' => $message->admin->nom, 'agence' => $message->agence->nom],
                'texte' => $message->texte,
            ])->all(),
            'resolution' => $litige->statut === 'RESOLU' && $litige->resolution_type ? [
                'cle' => $litige->resolution_type,
                'type' => Litige::RESOLUTIONS[$litige->resolution_type],
                'montant' => $litige->resolution_montant ?? 0,
                'commentaire' => $litige->resolution_message,
                'date' => $litige->resolu_le?->toIso8601ZuluString(),
                'par' => $litige->resoluPar ? ['nom' => $litige->resoluPar->nom, 'agence' => $litige->resoluPar->agence->nom] : null,
            ] : null,
        ], fn ($valeur) => $valeur !== null);
    }

    /**
     * @throws ValidationException
     */
    public function noter(string $code, string $texte, Admin $auteur): Litige
    {
        $litige = $this->actif($code);
        $this->ajouterNote($litige, trim($texte), $auteur);

        return $litige;
    }

    /**
     * Un admin prend le litige en charge : il passe « En cours », avec une note dans le suivi.
     *
     * @throws ValidationException
     */
    public function prendreEnCharge(string $code, Admin $auteur): Litige
    {
        $litige = $this->actif($code);
        if ($litige->statut !== 'OUVERT') {
            throw ValidationException::withMessages(['general' => 'Ce litige est déjà pris en charge.']);
        }

        DB::transaction(function () use ($litige, $auteur): void {
            $litige->update(['statut' => 'EN_COURS']);
            $this->ajouterNote($litige, 'Pris en charge.', $auteur);
            $this->journal->noter($auteur, 'LITIGE_PRIS_EN_CHARGE', 'LITIGE', $litige->code);
        });

        return $litige;
    }

    /**
     * Décision finale, communiquée au client.
     *
     * @param  array{type: string, montant?: int|null, commentaire: string}  $donnees
     *
     * @throws ValidationException
     */
    public function resoudre(string $code, array $donnees, Admin $auteur): Litige
    {
        $litige = $this->actif($code);
        $avecMontant = in_array($donnees['type'], Litige::RESOLUTIONS_AVEC_MONTANT, true);
        if ($avecMontant && ! ((int) ($donnees['montant'] ?? 0) > 0)) {
            throw ValidationException::withMessages(['montant' => 'Indiquez le montant.']);
        }

        DB::transaction(function () use ($litige, $donnees, $avecMontant, $auteur): void {
            $litige->update([
                'statut' => 'RESOLU',
                'resolution_type' => $donnees['type'],
                'resolution_montant' => $avecMontant ? (int) $donnees['montant'] : null,
                'resolution_message' => trim($donnees['commentaire']),
                'resolu_par_admin_id' => $auteur->id,
                'resolu_le' => now(),
            ]);
            $this->journal->noter($auteur, 'LITIGE_RESOLU', 'LITIGE', $litige->code, array_filter([
                'resolution' => $donnees['type'],
                'montant' => $avecMontant ? (int) $donnees['montant'] : null,
            ], fn ($valeur) => $valeur !== null));
        });

        return $litige;
    }

    private function ajouterNote(Litige $litige, string $texte, Admin $auteur): void
    {
        LitigeMessage::create([
            'litige_id' => $litige->id,
            'admin_id' => $auteur->id,
            'agence_id' => $auteur->agence_id,
            'texte' => $texte,
            'date' => now(),
        ]);
    }

    /**
     * @throws ValidationException
     */
    private function actif(string $code): Litige
    {
        $litige = Litige::where('code', $code)->first()
            ?? throw ValidationException::withMessages(['general' => 'Litige introuvable.']);
        if ($litige->statut === 'RESOLU') {
            throw ValidationException::withMessages(['general' => 'Ce litige est déjà résolu.']);
        }

        return $litige;
    }
}
