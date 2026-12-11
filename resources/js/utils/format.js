/** 58500 → "58 500" */
export const formatNombre = (n) => new Intl.NumberFormat('fr-FR').format(n).replace(/ | /g, ' ')

/** 58500 → "58 500 FCFA" */
export const formatFCFA = (n) => `${formatNombre(n)} FCFA`

/** Unité de facturation → libellé : KG → « kg », M3 → « m³ », PIECE → « pièce(s) » */
export const libelleUnite = (unite, q = 1) => ({ KG: 'kg', M3: 'm³' })[unite] ?? (q > 1 ? 'pièces' : 'pièce')

/** 14.2 + AERIEN → "14,2 kg" ; 2 + MARITIME → "2,0 m³" ; 40 + PIECE (colis spécial) → "40 pièces" */
export const formatQuantite = (q, fret, unite) =>
  unite === 'PIECE'
    ? `${formatNombre(q)} ${libelleUnite(unite, q)}`
    : `${q.toFixed(1).replace('.', ',')} ${fret === 'AERIEN' ? 'kg' : 'm³'}`

export const initiales = (nom = '') =>
  nom.split(/\s+/).filter(Boolean).slice(0, 2).map((m) => m[0].toUpperCase()).join('')

const fmtDate = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short' })
const fmtHeure = new Intl.DateTimeFormat('fr-FR', { hour: '2-digit', minute: '2-digit' })

/** "2026-10-03T09:30" → "3 oct." */
export const formatDate = (iso) => fmtDate.format(new Date(iso))

/** "2026-10-03T09:30" → "3 oct. · 09:30" */
export const formatDateHeure = (iso) => `${fmtDate.format(new Date(iso))} · ${fmtHeure.format(new Date(iso))}`

/** "690000000" → "690 00 00 00" */
export const formatTelephone = (n) => n.replace(/^(\d{3})(\d{2})(\d{2})(\d{2})$/, '$1 $2 $3 $4')

/** "il y a 8 min", "il y a 2 h", "il y a 3 j" */
export function ilYa(iso) {
  const min = Math.round((Date.now() - new Date(iso).getTime()) / 60000)
  if (min < 1) return 'à l’instant'
  if (min < 60) return `il y a ${min} min`
  const h = Math.round(min / 60)
  if (h < 24) return `il y a ${h} h`
  return `il y a ${Math.round(h / 24)} j`
}

/**
 * Règle validée avec le client : toujours arrondir à la centaine SUPÉRIEURE (58 504 → 58 600, 58 500 → 58 500).
 * Le montant est d'abord ramené à 3 décimales pour effacer les imprécisions de calcul (0,1 × 123 000 = 12 300,000000000002).
 */
export const arrondiCentaineSuperieure = (n) => Math.ceil(Math.round(n * 1000) / 1000 / 100) * 100
