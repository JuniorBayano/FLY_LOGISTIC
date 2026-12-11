import { useState } from 'react'
import { usePage } from '@inertiajs/react'
import { Link, Navigate } from '../navigation'
import { accueil, useAuth } from '../auth/contexte'
import AuthCard from '../components/AuthCard'
import { AlerteErreur, PasswordField, PhoneField, SubmitButton, TextField } from '../components/Fields'
import { estEmail } from '../utils/validation'

export default function Connexion() {
  const { utilisateur, connecter } = useAuth()
  // Message laissé par le serveur (ex. compte admin désactivé pendant la session)
  const [erreurServeur, setErreurServeur] = useState(usePage().props.errors?.identifiant ?? '')
  const [envoi, setEnvoi] = useState(false)
  // Les clients se connectent avec leur numéro WhatsApp, les administrateurs avec leur email
  const [mode, setMode] = useState('client')
  const [phone, setPhone] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [errors, setErrors] = useState({})

  // Déjà connecté : directement vers son espace
  if (utilisateur) return <Navigate to={accueil(utilisateur)} replace />

  const submit = async (e) => {
    e.preventDefault()
    const next = {}
    if (mode === 'client' && phone.replace(/\D/g, '').length !== 9) next.phone = 'Entrez les 9 chiffres de votre numéro.'
    if (mode === 'admin' && !estEmail(email)) next.email = 'Entrez une adresse email valide.'
    if (!password) next.password = 'Entrez votre mot de passe.'
    setErrors(next)
    setErreurServeur('')
    if (Object.keys(next).length) return

    setEnvoi(true)
    try {
      // Le serveur ouvre l'espace du compte (ou la page demandée avant la connexion, si elle est dans le bon espace)
      await connecter(mode === 'client' ? phone : email.trim(), password)
    } catch (err) {
      setErreurServeur(err.message)
      setEnvoi(false)
    }
  }

  const switchMode = () => {
    setMode((m) => (m === 'client' ? 'admin' : 'client'))
    setErrors({})
    setErreurServeur('')
  }

  return (
    <AuthCard
      subtitle={mode === 'client' ? 'Connectez-vous à votre compte Fly Logistics.' : 'Connexion administrateur'}
    >
      <form onSubmit={submit} noValidate className="space-y-4">
        {mode === 'client' ? (
          <PhoneField label="Numéro WhatsApp" value={phone} onChange={setPhone} error={errors.phone} />
        ) : (
          <TextField
            label="Email"
            type="email"
            autoComplete="username"
            placeholder="nom@fly-logistics.cm"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            error={errors.email}
          />
        )}
        <PasswordField
          label="Mot de passe"
          autoComplete="current-password"
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          error={errors.password}
        />
        <div className="text-right">
          <Link to="/mot-de-passe-oublie" className="text-sm font-semibold text-brand hover:underline">Mot de passe oublié ?</Link>
        </div>
        <AlerteErreur>{erreurServeur}</AlerteErreur>
        <SubmitButton disabled={envoi}>{envoi ? 'Connexion…' : 'Se connecter'}</SubmitButton>
      </form>

      <p className="mt-6 text-center text-sm text-muted">
        Pas encore de compte ?{' '}
        <Link to="/inscription" className="font-semibold text-brand hover:underline">Créer un compte</Link>
      </p>
      <div className="mt-4 border-t border-line pt-4 text-center">
        <button type="button" onClick={switchMode} className="text-sm font-medium text-muted hover:text-brand">
          {mode === 'client' ? 'Vous êtes administrateur ? Connexion par email' : '← Connexion client par numéro WhatsApp'}
        </button>
      </div>
    </AuthCard>
  )
}
