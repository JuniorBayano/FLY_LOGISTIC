import { router, usePage } from '@inertiajs/react'
import { soumettre } from '../api/client'

/**
 * Personne connectée + connecter / inscrire / deconnecter.
 * La personne connectée vient des props partagées par Laravel (HandleInertiaRequests → auth.utilisateur).
 * connecter et inscrire envoient le formulaire : en cas de succès, le serveur ouvre directement le bon espace.
 */
export function useAuth() {
  const utilisateur = usePage().props.auth?.utilisateur ?? null
  return {
    utilisateur,
    verification: false,
    connecter: (identifiant, motDePasse) => soumettre('/connexion', { identifiant, motDePasse }),
    inscrire: (donnees) => soumettre('/inscription', donnees),
    // Après une modification du profil : on recharge la personne connectée depuis le serveur
    majUtilisateur: () => router.reload({ only: ['auth'] }),
    deconnecter: () => router.post('/deconnexion'),
  }
}

/** Page d'accueil selon le type de compte */
export const accueil = (utilisateur) => (utilisateur?.type === 'ADMIN' ? '/admin' : '/mes-colis')
