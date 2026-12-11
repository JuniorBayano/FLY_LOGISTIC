<?php

namespace App\Services;

use App\Models\Annonce;
use App\Models\Colis;
use App\Models\Litige;
use App\Models\PreuvePaiement;
use Illuminate\Support\Facades\DB;

/**
 * Chiffres du portail admin : pastilles du menu et cartes du tableau de bord (prop partagée « compteurs »).
 */
class CompteursAdmin
{
    /**
     * @return array{annonces: int, preuves: int, doublons: int, guichet: int, litiges: int, dernierLitige: string|null}
     */
    public function calculer(): array
    {
        $preuves = PreuvePaiement::where('statut', 'EN_ATTENTE')->get(['id', 'reference']);
        $validees = PreuvePaiement::where('statut', 'VALIDEE')
            ->whereIn(DB::raw('upper(reference)'), $preuves->map(fn (PreuvePaiement $preuve): string => mb_strtoupper($preuve->reference)))
            ->pluck('reference')->map(fn (string $reference): string => mb_strtoupper($reference))->flip();
        $dernierLitige = Litige::where('statut', '!=', 'RESOLU')->latest('ouvert_le')->latest('id')->value('type');

        return [
            'annonces' => Annonce::where('statut', 'EN_ATTENTE')->count(),
            'preuves' => $preuves->count(),
            'doublons' => $preuves->filter(fn (PreuvePaiement $preuve): bool => $validees->has(mb_strtoupper($preuve->reference)))->count(),
            'guichet' => Colis::where('statut', 'PRET_RETRAIT')->count(),
            'litiges' => Litige::where('statut', '!=', 'RESOLU')->count(),
            'dernierLitige' => $dernierLitige ? Litige::TYPES[$dernierLitige] : null,
        ];
    }
}
