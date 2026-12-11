import { useEffect, useState } from 'react'
import { Link } from '../navigation'
import { ArrowLeft, MailCheck } from 'lucide-react'
import { soumettre } from '../api/client'
import AuthCard from '../components/AuthCard'
import { SubmitButton, TextField } from '../components/Fields'
import { estEmail } from '../utils/validation'

const DELAI_RENVOI = 60 // secondes avant de pouvoir redemander un lien

/** Mot de passe oublié — même page pour les clients et les administrateurs */
export default function MotDePasseOublie() {
  const [email, setEmail] = useState('')
  const [erreur, setErreur] = useState('')
  const [envoye, setEnvoye] = useState(false)
  const [attente, setAttente] = useState(0)
  const [envoi, setEnvoi] = useState(false)

  useEffect(() => {
    if (attente <= 0) return
    const t = setTimeout(() => setAttente((s) => s - 1), 1000)
    return () => clearTimeout(t)
  }, [attente])

  const envoyer = async (e) => {
    e?.preventDefault()
    if (!estEmail(email)) return setErreur('Entrez une adresse email valide.')
    setEnvoi(true)
    try {
      // Le serveur répond pareil que le compte existe ou non
      await soumettre('/mot-de-passe-oublie', { email: email.trim() })
      setEnvoye(true)
      setAttente(DELAI_RENVOI)
    } catch (err) {
      setErreur(err.champs.email ?? err.message)
    } finally {
      setEnvoi(false)
    }
  }

  if (envoye) {
    return (
      <AuthCard onglets={false}>
        <div className="text-center">
          <span className="mx-auto flex size-14 items-center justify-center rounded-full bg-success-soft text-success">
            <MailCheck className="size-7" />
          </span>
          <h1 className="mt-4 text-2xl font-bold text-brand">Vérifiez vos emails</h1>
          {/* Message volontairement identique que le compte existe ou non (sécurité) */}
          <p className="mt-2 text-sm text-muted">
            Si un compte existe pour <b className="text-ink">{email}</b>, vous allez recevoir un lien pour choisir un
            nouveau mot de passe. Il est valable 30 minutes.
          </p>
          <p className="mt-2 text-xs text-muted">Rien reçu ? Regardez dans les spams ou les promotions.</p>
        </div>

        <button
          type="button"
          onClick={() => envoyer()}
          disabled={attente > 0 || envoi}
          className="mt-6 h-12 w-full rounded-xl bg-brand-soft font-semibold text-brand transition-colors hover:bg-sky-soft disabled:cursor-not-allowed disabled:opacity-60"
        >
          {attente > 0 ? `Renvoyer le lien dans ${attente} s` : 'Renvoyer le lien'}
        </button>
        <Link to="/connexion" className="mt-3 flex h-12 items-center justify-center rounded-xl bg-brand font-semibold text-white hover:bg-brand-dark">
          Retour à la connexion
        </Link>
      </AuthCard>
    )
  }

  return (
    <AuthCard
      onglets={false}
      title="Mot de passe oublié"
      subtitle="Entrez l’email de votre compte : nous vous enverrons un lien pour choisir un nouveau mot de passe."
    >
      <form onSubmit={envoyer} noValidate className="space-y-4">
        <TextField
          label="Email"
          type="email"
          autoComplete="email"
          placeholder="nom@gmail.com"
          value={email}
          onChange={(e) => {
            setEmail(e.target.value)
            setErreur('')
          }}
          error={erreur}
        />
        <SubmitButton disabled={envoi}>{envoi ? 'Envoi…' : 'Envoyer le lien'}</SubmitButton>
      </form>
      <Link to="/connexion" className="mt-6 flex items-center justify-center gap-1.5 text-sm font-semibold text-brand hover:underline">
        <ArrowLeft className="size-4" /> Retour à la connexion
      </Link>
    </AuthCard>
  )
}
