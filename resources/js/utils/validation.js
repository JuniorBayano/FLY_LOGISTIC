/** Vérifie la forme d'une adresse email (la vraie vérification se fait par l'envoi du mail) */
export const estEmail = (email) => /^\S+@\S+\.\S+$/.test(email.trim())
