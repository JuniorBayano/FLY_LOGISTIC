import { useState } from 'react'
import { Link, Navigate } from '../navigation'
import { accueil, useAuth } from '../auth/contexte'
import AuthCard from '../components/AuthCard'
import { AlerteErreur, PasswordField, PhoneField, SelectField, SubmitButton, TextField } from '../components/Fields'
import { VILLES } from '../utils/villes'
import { estEmail } from '../utils/validation'

export default function Inscription() {
  const [form, setForm] = useState({ nom: '', phone: '', email: '', ville: '', password: '', confirm: '' })
  const [errors, setErrors] = useState({})
  const [erreurServeur, setErreurServeur] = useState('')
  const [envoi, setEnvoi] = useState(false)
  const { utilisateur, inscrire } = useAuth()
  const set = (key) => (value) => setForm((f) => ({ ...f, [key]: value }))

  if (utilisateur) return <Navigate to={accueil(utilisateur)} replace />

  const submit = async (e) => {
    e.preventDefault()
    const next = {}
    if (form.nom.trim().length < 2) next.nom = 'Entrez votre nom complet.'
    if (form.phone.replace(/\D/g, '').length !== 9) next.phone = 'Entrez les 9 chiffres de votre numéro.'
    if (!estEmail(form.email)) next.email = 'Entrez une adresse email valide.'
    if (!form.ville) next.ville = 'Choisissez votre ville.'
    if (form.password.length < 8) next.password = 'Au moins 8 caractères.'
    if (form.confirm !== form.password) next.confirm = 'Les mots de passe ne correspondent pas.'
    setErrors(next)
    setErreurServeur('')
    if (Object.keys(next).length) return

    setEnvoi(true)
    try {
      // Le serveur connecte le client et ouvre « Mes colis »
      await inscrire({ nom: form.nom.trim(), telephone: form.phone, email: form.email.trim(), ville: form.ville, motDePasse: form.password })
    } catch (err) {
      // Noms des champs côté serveur → noms des champs du formulaire
      const { telephone, motDePasse, ...autres } = err.champs
      const parChamp = { ...autres, ...(telephone && { phone: telephone }), ...(motDePasse && { password: motDePasse }) }
      setErrors(parChamp)
      if (!Object.keys(parChamp).length) setErreurServeur(err.message)
      setEnvoi(false)
    }
  }

  return (
    <AuthCard title="Créer mon compte" subtitle="Vos colis enregistrés avec votre numéro WhatsApp apparaîtront automatiquement.">
      <form onSubmit={submit} noValidate className="space-y-4">
        <TextField
          label="Nom complet"
          autoComplete="name"
          placeholder="Ex. Tsafack junior"
          value={form.nom}
          onChange={(e) => set('nom')(e.target.value)}
          error={errors.nom}
        />
        <PhoneField
          label="Numéro WhatsApp"
          hint="Le suivi de vos colis vous sera envoyé sur ce numéro."
          value={form.phone}
          onChange={set('phone')}
          error={errors.phone}
        />
        <TextField
          label="Email"
          type="email"
          autoComplete="email"
          placeholder="Ex. nom@gmail.com"
          hint="Il servira à réinitialiser votre mot de passe en cas d’oubli."
          value={form.email}
          onChange={(e) => set('email')(e.target.value)}
          error={errors.email}
        />
        <SelectField label="Ville de résidence" value={form.ville} onChange={(e) => set('ville')(e.target.value)} error={errors.ville}>
          <option value="" disabled>Choisir votre ville</option>
          {VILLES.map((v) => <option key={v}>{v}</option>)}
        </SelectField>
        <PasswordField
          label="Mot de passe"
          autoComplete="new-password"
          value={form.password}
          onChange={(e) => set('password')(e.target.value)}
          error={errors.password}
        />
        <PasswordField
          label="Confirmer le mot de passe"
          autoComplete="new-password"
          value={form.confirm}
          onChange={(e) => set('confirm')(e.target.value)}
          error={errors.confirm}
        />
        <AlerteErreur>{erreurServeur}</AlerteErreur>
        <SubmitButton disabled={envoi}>{envoi ? 'Création du compte…' : 'Créer mon compte'}</SubmitButton>
      </form>

      <p className="mt-6 text-center text-sm text-muted">
        Déjà un compte ?{' '}
        <Link to="/connexion" className="font-semibold text-brand hover:underline">Se connecter</Link>
      </p>
    </AuthCard>
  )
}
