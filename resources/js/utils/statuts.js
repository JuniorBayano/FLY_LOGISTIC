export const ETAPES = [
  { key: 'RECU_CHINE', label: 'Reçu en Chine' },
  { key: 'EN_TRANSIT', label: 'En transit' },
  { key: 'DEDOUANEMENT', label: 'Dédouanement' },
  { key: 'PRET_RETRAIT', label: 'Prêt au retrait' },
  { key: 'RETIRE', label: 'Retiré' },
]

export const indexEtape = (statut) => ETAPES.findIndex((e) => e.key === statut)

/** Colis dont le client doit encore payer le montant */
export const resteAPayer = (colis) => colis.paiement === 'A_PAYER' || colis.paiement === 'REFUSE'
