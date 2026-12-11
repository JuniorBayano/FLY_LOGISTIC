import { formatDate, formatFCFA } from './format'
import { ETAPES } from './statuts'

/**
 * Version 1 : les messages WhatsApp partent par des liens wa.me.
 * L'admin clique, WhatsApp s'ouvre avec le message déjà rédigé ; il n'a plus qu'à envoyer.
 * Plus tard, ce module pourra appeler l'API WhatsApp Business à la place.
 */
export const lienWhatsApp = (telephone, message) =>
  `https://wa.me/237${telephone.replace(/\D/g, '').slice(-9)}?text=${encodeURIComponent(message)}`

const prenom = (nom) => nom.split(' ')[0]
const suivi = (code) => `${window.location.origin}/colis/${code}`

/** Message envoyé au client quand son colis change d'étape */
export function messageStatut(colis, statut) {
  const bonjour = `Bonjour ${prenom(colis.client.nom)},`
  const etape = ETAPES.find((e) => e.key === statut).label
  const textes = {
    RECU_CHINE: `${bonjour} votre colis ${colis.code} est bien reçu à notre entrepôt en Chine.`,
    EN_TRANSIT: `${bonjour} votre colis ${colis.code} est parti de Chine ${colis.fret === 'AERIEN' ? 'en avion ✈' : 'en bateau ⛴'}.`,
    DEDOUANEMENT: `${bonjour} votre colis ${colis.code} est arrivé au Cameroun et passe la douane.`,
    PRET_RETRAIT: `${bonjour} votre colis ${colis.code} est prêt au retrait à ${colis.agence}. Montant : ${formatFCFA(colis.montant)}.`,
    RETIRE: `${bonjour} votre colis ${colis.code} a bien été retiré. Merci de votre confiance 🙏`,
  }
  return `${textes[statut] ?? `${bonjour} votre colis ${colis.code} est passé à l'étape « ${etape} ».`}\nSuivi : ${suivi(colis.code)}\n— Fly Logistics`
}

/** Relance d'un client qui n'a pas encore payé */
export const messageRelance = (colis) =>
  `Bonjour ${prenom(colis.client.nom)}, il reste ${formatFCFA(colis.montant)} à régler pour votre colis ${colis.code}.\nPayer : ${suivi(colis.code)}/payer\n— Fly Logistics`

/** Paiement validé : le client peut venir retirer son colis */
export const messagePaiementValide = (colis) =>
  `Bonjour ${prenom(colis.client.nom)}, votre paiement de ${formatFCFA(colis.montant)} pour le colis ${colis.code} est validé ✅\nVous pouvez retirer votre colis à l'agence ${colis.agence} (pensez à votre CNI).\n— Fly Logistics`

/** Preuve refusée : le client doit en renvoyer une */
export const messagePaiementRefuse = (colis, motif) =>
  `Bonjour ${prenom(colis.client.nom)}, votre preuve de paiement pour le colis ${colis.code} a été refusée.\nMotif : ${motif}.\nMerci d'envoyer une nouvelle capture : ${suivi(colis.code)}/payer\n— Fly Logistics`

/** Rappel de stockage : le colis attend à l'agence depuis plusieurs jours */
export function messageRappelStockage(colis, { jours, frais, gratuitJusquau, joursGratuits, parJour }) {
  const tarif = frais > 0
    ? `Les frais de stockage sont déjà de ${formatFCFA(frais)} (${formatFCFA(parJour)} par jour après ${joursGratuits} jours gratuits).`
    : `Le stockage est gratuit jusqu'au ${formatDate(gratuitJusquau)}, puis ${formatFCFA(parJour)} par jour.`
  return `Bonjour ${prenom(colis.client.nom)}, votre colis ${colis.code} vous attend à l'agence ${colis.agence} depuis ${jours} jours.\n${tarif}\nMerci de passer le récupérer avec votre CNI.\n— Fly Logistics`
}

/** Litige résolu : la décision est communiquée au client */
export const messageLitigeResolu = (litige, resolution) =>
  `Bonjour ${prenom(litige.client.nom)}, concernant votre réclamation ${litige.id} (colis ${litige.colis}) :\n${resolution.type}${resolution.montant ? ` · ${formatFCFA(resolution.montant)}` : ''}.\n${resolution.commentaire}\nMerci de votre patience. — Fly Logistics`

/**
 * Pour une action qui attend le serveur avant d'ouvrir WhatsApp : l'onglet est ouvert tout de suite (au clic,
 * sinon le navigateur le bloque), puis dirigé vers le message une fois l'action réussie — ou refermé en cas d'échec.
 */
export function ongletWhatsAppEnAttente(ouvrir) {
  const onglet = ouvrir ? window.open('about:blank', '_blank') : null
  return {
    envoyer: (telephone, message) => {
      if (onglet) onglet.location.href = lienWhatsApp(telephone, message)
    },
    annuler: () => onglet?.close(),
  }
}
