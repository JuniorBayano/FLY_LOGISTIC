import { router } from '@inertiajs/react'

// Appels au serveur Laravel.
// soumettre() / envoyer() : envoi d'un formulaire par Inertia (le serveur répond par une redirection).
// requeteFichier() : téléchargement d'un fichier protégé (facture PDF).

/** Erreur renvoyée par l'API : { statut, code, message, champs } (champs : erreur par champ de formulaire) */
export class ErreurApi extends Error {
  constructor({ statut, code, message, champs }) {
    super(message)
    this.statut = statut
    this.code = code
    this.champs = champs ?? {}
  }
}

/** Télécharge un fichier protégé (ex. facture PDF : '/colis/FL-4821-CMR/facture') avec la session Laravel. Renvoie un Blob. */
export async function requeteFichier(url) {
  let reponse
  try {
    reponse = await fetch(url, { credentials: 'same-origin' })
  } catch {
    throw new ErreurApi({ statut: 0, code: 'RESEAU', message: 'Impossible de joindre le serveur. Vérifiez votre connexion internet.' })
  }
  if (reponse.ok) return reponse.blob()
  throw new ErreurApi({
    statut: reponse.status,
    code: 'FICHIER',
    message: reponse.status === 404 ? 'Document introuvable.' : 'Le document n’a pas pu être préparé. Réessayez.',
  })
}

/**
 * Envoie un formulaire à Laravel (Inertia) et renvoie une promesse :
 * résolue quand le serveur a répondu (la page affichée peut avoir changé),
 * rejetée avec une ErreurApi { message, champs } si le serveur refuse (erreurs par champ).
 * Une erreur sous « general » ne concerne aucun champ (ex. « Cette annonce est déjà annulée. ») : elle devient le message.
 * soumettre('/connexion', { identifiant, motDePasse }) ; soumettre(url, donnees, { methode: 'put' })
 */
export function soumettre(url, donnees = {}, { methode = 'post', ...options } = {}) {
  return new Promise((resoudre, rejeter) => {
    router.visit(url, {
      method: methode,
      data: donnees,
      preserveScroll: true,
      ...options,
      onSuccess: (page) => resoudre(page),
      onError: ({ general, ...champs }) =>
        rejeter(new ErreurApi({ statut: 422, code: 'VALIDATION', message: general ?? Object.values(champs)[0], champs })),
      onHttpException: (reponse) => {
        rejeter(
          new ErreurApi({
            statut: reponse.status,
            code: 'ERREUR_SERVEUR',
            message:
              reponse.status === 429
                ? 'Trop de tentatives. Patientez une minute puis réessayez.'
                : 'Une erreur est survenue. Réessayez dans un instant.',
          }),
        )
        return false
      },
      onNetworkError: () => {
        rejeter(new ErreurApi({ statut: 0, code: 'RESEAU', message: 'Impossible de joindre le serveur. Vérifiez votre connexion internet.' }))
        return false
      },
    })
  })
}

/**
 * Action sur la page en cours (créer, annuler, changer d'étape…) : les props de la page sont rechargées
 * et l'état des composants est gardé. Renvoie l'objet que le serveur a mis dans le flash « resultat »
 * (même forme que l'ancienne réponse JSON de l'API).
 * envoyer('/annonces', { fret, description }) ; envoyer(`/admin/colis/${code}/etape`, { statut }, 'patch')
 */
export async function envoyer(url, donnees = {}, methode = 'post') {
  const page = await soumettre(url, donnees, { methode, preserveState: true })
  return page.flash?.resultat
}
