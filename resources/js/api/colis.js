import { useState } from 'react'
import { router, usePage } from '@inertiajs/react'
import { requeteFichier } from './client'

// ---------------------------------------------------------------- conversions

/** « dans environ 14 jours », « demain », « très bientôt » à partir d'une date (AAAA-MM-JJ) */
export function delaiArrivee(dateIso) {
  if (!dateIso) return undefined
  const jours = Math.round((new Date(`${dateIso}T12:00:00`) - new Date()) / 86400000)
  if (jours <= 0) return 'très bientôt'
  if (jours === 1) return 'demain'
  return `environ ${jours} jours`
}

const dateCourte = (iso) => new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short' }).format(new Date(iso))

/** Colis reçu en prop (espace client) → forme utilisée par les écrans client */
export const versColisClient = (c) => ({
  ...c,
  quantite: Number(c.quantite),
  quantiteFacturee: Number(c.quantiteFacturee),
  arriveeEstimee: delaiArrivee(c.arriveeEstimee),
  retireLe: c.retireLe ? dateCourte(c.retireLe) : undefined,
})

/** Colis reçu en prop (portail admin) → forme utilisée par les écrans admin */
export const versColisAdmin = (c) => ({
  ...c,
  quantite: Number(c.quantite),
  quantiteFacturee: c.quantiteFacturee == null ? undefined : Number(c.quantiteFacturee),
  codeClient: c.client.code,
  client: { ...c.client, phone: c.client.telephone },
})

// ---------------------------------------------------------------- chargement

/**
 * Données d'une page, reçues en prop depuis le contrôleur Laravel (même interface que l'ancien chargement par l'API).
 * donnees : la prop convertie ; introuvable = true si le serveur a envoyé null (colis inconnu ou d'un autre client).
 * setDonnees remplace l'affichage en attendant les props suivantes ; elles reprennent la main dès qu'elles changent.
 */
function useChargement(nom, convertir) {
  const brut = usePage().props[nom]
  const [etat, setEtat] = useState(() => ({ brut, donnees: brut == null ? null : convertir(brut) }))
  let donnees = etat.donnees
  if (etat.brut !== brut) {
    donnees = brut == null ? null : convertir(brut)
    setEtat({ brut, donnees })
  }
  return {
    donnees,
    erreur: '',
    introuvable: brut == null,
    setDonnees: (d) => setEtat((x) => ({ ...x, donnees: d })),
    recharger: () => router.reload({ only: [nom] }),
  }
}

const listeClient = (l) => l.map(versColisClient)
const listeAdmin = (l) => l.map(versColisAdmin)

export const useMesColis = () => useChargement('colis', listeClient)
export const useColisClient = () => useChargement('colis', versColisClient)
export const useColisAdmin = () => useChargement('colis', listeAdmin)
export const useDetailColisAdmin = () => useChargement('colis', versColisAdmin)

// ---------------------------------------------------------------- factures

const nomFacture = (code) => `Facture-${code}.pdf`

/** /admin/colis/FL-4821-CMR/facture ou /colis/FL-4821-CMR/facture */
const urlFacture = (espace, code) => `${espace === 'admin' ? '/admin' : ''}/colis/${encodeURIComponent(code)}/facture`

function telecharger(blob, nom) {
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = nom
  document.body.appendChild(a)
  a.click()
  a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 10000)
}

/** Télécharge la facture PDF d'un colis. espace : 'admin' ou 'client' */
export async function telechargerFacture(espace, code) {
  telecharger(await requeteFichier(urlFacture(espace, code)), nomFacture(code))
}

/** Le téléphone sait-il partager un fichier (menu « Partager » → WhatsApp) ? */
export const partageDeFichierPossible = () => {
  try {
    return Boolean(navigator.canShare?.({ files: [new File([''], 'test.pdf', { type: 'application/pdf' })] }))
  } catch {
    return false
  }
}

/**
 * Ouvre le menu de partage du téléphone avec la facture PDF jointe (l'admin choisit WhatsApp puis le client).
 * Sans partage de fichier (ordinateur) : la facture est téléchargée, à glisser dans WhatsApp Web.
 * @returns 'partage' | 'telechargement' | 'annule'
 */
export async function partagerFacture(espace, code, texte) {
  const blob = await requeteFichier(urlFacture(espace, code))
  const fichier = new File([blob], nomFacture(code), { type: 'application/pdf' })
  if (navigator.canShare?.({ files: [fichier] })) {
    try {
      await navigator.share({ files: [fichier], text: texte, title: `Facture ${code}` })
      return 'partage'
    } catch (e) {
      if (e?.name === 'AbortError') return 'annule' // l'admin a fermé le menu de partage
      // Partage refusé par le navigateur (ex. délai depuis l'appui dépassé) : on télécharge à la place
    }
  }
  telecharger(blob, fichier.name)
  return 'telechargement'
}
