import { useMemo } from 'react'
import { router, usePage } from '@inertiajs/react'

/**
 * Réglages de l'entreprise venant du serveur (props partagées → configuration), sous la même forme
 * que les anciennes données fictives : { TARIFS, PAIEMENT, ADRESSES_CHINE, AGENCES, recharger }
 */
export function useConfiguration() {
  const configuration = usePage().props.configuration
  return useMemo(
    () => ({
      ...(configuration ? adapter(configuration) : {}),
      pret: Boolean(configuration),
      erreur: null,
      recharger: () => router.reload({ only: ['configuration'] }),
    }),
    [configuration],
  )
}

const OPERATEURS = { ORANGE_MONEY: 'Orange Money', MTN_MOMO: 'MTN MoMo' }

/** Réponse de GET /api/public/configuration → forme utilisée par les écrans */
export function adapter({ tarifs, paiement, adresses, agences }) {
  return {
    TARIFS: {
      AERIEN: tarifs.aerien,
      MARITIME: tarifs.maritime,
      minimumAerien: Number(tarifs.minimumAerien),
      minimumMaritime: Number(tarifs.minimumMaritime),
      joursGratuits: tarifs.joursGratuits,
      stockageParJour: tarifs.stockageParJour,
      rappels: tarifs.rappels,
      bloquerRemiseSiImpaye: tarifs.bloquerRemiseSiImpaye,
    },
    PAIEMENT: {
      nomCompte: paiement.nomCompte,
      operateurs: {
        ORANGE_MONEY: { nom: OPERATEURS.ORANGE_MONEY, numero: paiement.orangeMoney },
        MTN_MOMO: { nom: OPERATEURS.MTN_MOMO, numero: paiement.mtnMomo },
      },
      motifsRefus: paiement.motifsRefus,
    },
    ADRESSES_CHINE: adresses,
    // Agences de retrait actives, indexées par nom (« Douala · Akwa » → { id, adresse, horaires, whatsapp, note })
    AGENCES: Object.fromEntries(agences.map(({ nom, ...a }) => [nom, a])),
  }
}
