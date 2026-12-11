<?php

namespace App\Services;

use App\Models\Fichier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichiers envoyés par les clients et les admins (captures, photos) : disque privé, jamais servis sans contrôle d'accès.
 */
class FichierService
{
    /**
     * Range le fichier sous un nom tiré au hasard (le nom d'origine est gardé en base).
     *
     * @param  string  $dossier  ex. preuves, litiges
     */
    public function enregistrer(UploadedFile $fichier, string $dossier): Fichier
    {
        $extension = strtolower($fichier->guessExtension() ?? $fichier->getClientOriginalExtension() ?: 'bin');
        $chemin = $fichier->storeAs($dossier, Str::uuid()->toString().'.'.$extension, 'local');

        return Fichier::create([
            'chemin' => $chemin,
            'nom_origine' => mb_substr($fichier->getClientOriginalName(), 0, 255),
            'type_mime' => $fichier->getMimeType() ?? 'application/octet-stream',
            'taille' => $fichier->getSize(),
            'depose_le' => now(),
        ]);
    }

    /**
     * Affiche le fichier dans le navigateur (404 s'il manque sur le disque, ex. fichiers de la démo).
     */
    public function afficher(Fichier $fichier): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($fichier->chemin), 404);

        return Storage::disk('local')->response($fichier->chemin, $fichier->nom_origine, [
            'Content-Type' => $fichier->type_mime,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
