import { arrondiCentaineSuperieure } from './format'

/**
 * Calcul du fret : quantité (kg ou m³) × tarif, minimum facturable appliqué, total arrondi à la centaine supérieure.
 * tarifs : TARIFS de useConfiguration(). Le backend refait ce calcul : c'est lui qui fait foi.
 */
export function calculerFret(fret, quantite, tarifs) {
  const q = Number(String(quantite).replace(',', '.')) || 0
  const minimum = fret === 'AERIEN' ? tarifs.minimumAerien : tarifs.minimumMaritime
  const facturee = q > 0 ? Math.max(q, minimum) : 0
  const brut = facturee * tarifs[fret]
  return { quantite: q, facturee, minimumApplique: q > 0 && q < minimum, tarif: tarifs[fret], brut, total: arrondiCentaineSuperieure(brut) }
}

/**
 * Colis spécial : quantité (kg, pièces ou m³) × prix par unité fixé par l'admin, sans minimum, arrondi à la centaine supérieure.
 */
export function calculerSpecial(quantite, prixUnitaire) {
  const q = Number(String(quantite).replace(',', '.')) || 0
  const prix = Number(prixUnitaire) || 0
  const brut = q * prix
  return { quantite: q, facturee: q, minimumApplique: false, tarif: prix, brut, total: arrondiCentaineSuperieure(brut) }
}
