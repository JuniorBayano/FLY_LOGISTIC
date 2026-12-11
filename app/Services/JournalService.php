<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\JournalAction;

/**
 * Enregistre les actions des admins (table journal_action).
 * À appeler dans la même transaction que l'action : si l'action échoue, rien n'est noté.
 */
class JournalService
{
    /**
     * @param  string  $action  ex. PARAMETRES_MODIFIES, ADMIN_CREE
     * @param  string|null  $cibleType  ex. PARAMETRES, ADMIN, COLIS
     * @param  string|null  $cibleCode  ex. FL-9842-CMR, l'email d'un admin
     * @param  array<string, mixed>  $details  informations utiles pour comprendre l'action plus tard
     */
    public function noter(Admin $admin, string $action, ?string $cibleType = null, ?string $cibleCode = null, array $details = []): void
    {
        JournalAction::create([
            'admin_id' => $admin->id,
            'agence_id' => $admin->agence_id,
            'action' => $action,
            'cible_type' => $cibleType,
            'cible_code' => $cibleCode,
            'details' => $details === [] ? null : $details,
            'date' => now(),
        ]);
    }
}
