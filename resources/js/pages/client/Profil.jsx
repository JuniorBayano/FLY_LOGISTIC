import { useState } from 'react'
import { Link } from '../../navigation'
import { CheckCircle2, ChevronRight, LogOut, MapPin, MessageCircle } from 'lucide-react'
import { soumettre } from '../../api/client'
import { useAuth } from '../../auth/contexte'
import { AlerteErreur, PasswordField, PhoneField, SelectField, TextField } from '../../components/Fields'
import { useConfiguration } from '../../configuration/contexte'
import { VILLES } from '../../utils/villes'
import { formatTelephone, initiales } from '../../utils/format'
import { estEmail } from '../../utils/validation'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'
const bouton = 'inline-flex h-11 items-center justify-center rounded-xl bg-brand px-5 text-sm font-semibold text-white hover:bg-brand-dark'

function Confirmation({ children }) {
  return (
    <p className="flex items-center gap-2 text-sm font-semibold text-success">
      <CheckCircle2 className="size-4" /> {children}
    </p>
  )
}

function MesInformations() {
  const { utilisateur } = useAuth()
  const { AGENCES } = useConfiguration()
  // Agence préférée : la sienne si elle est encore ouverte, sinon la première
  const agence = AGENCES[utilisateur.agence] ? utilisateur.agence : Object.keys(AGENCES)[0]
  const [form, setForm] = useState({ nom: utilisateur.nom, email: utilisateur.email ?? '', ville: utilisateur.ville, agence })
  const [erreurs, setErreurs] = useState({})
  const [enregistre, setEnregistre] = useState(false)
  const [erreurServeur, setErreurServeur] = useState('')
  const [envoi, setEnvoi] = useState(false)

  const changer = (champ) => (e) => {
    setForm((f) => ({ ...f, [champ]: e.target.value }))
    setErreurs((er) => ({ ...er, [champ]: undefined }))
    setEnregistre(false)
  }

  const enregistrer = async (e) => {
    e.preventDefault()
    const next = {}
    if (form.nom.trim().length < 2) next.nom = 'Entrez votre nom complet.'
    if (!estEmail(form.email)) next.email = 'Entrez une adresse email valide.'
    setErreurs(next)
    setErreurServeur('')
    if (Object.keys(next).length) return

    setEnvoi(true)
    try {
      // Le serveur renvoie la personne connectée à jour : le nouveau nom s'affiche aussitôt dans l'en-tête
      const page = await soumettre(
        '/profil',
        { nom: form.nom.trim(), email: form.email.trim(), ville: form.ville, agenceId: AGENCES[form.agence]?.id },
        { methode: 'put' },
      )
      const profil = page.props.auth.utilisateur
      setForm((f) => ({ ...f, nom: profil.nom, email: profil.email }))
      setEnregistre(true)
    } catch (err) {
      const { agenceId, ...autres } = err.champs
      const parChamp = { ...autres, ...(agenceId && { agence: agenceId }) }
      setErreurs(parChamp)
      if (!Object.keys(parChamp).length) setErreurServeur(err.message)
    } finally {
      setEnvoi(false)
    }
  }

  return (
    <form onSubmit={enregistrer} noValidate className={`${carte} space-y-4`}>
      <h2 className="font-bold text-ink">Mes informations</h2>
      <TextField label="Nom complet" autoComplete="name" value={form.nom} onChange={changer('nom')} error={erreurs.nom} />
      <PhoneField
        label="Numéro WhatsApp"
        value={formatTelephone(utilisateur.telephone)}
        onChange={() => {}}
        disabled
        hint="Vos colis sont rattachés à ce numéro. Pour le changer, contactez l’agence sur WhatsApp."
      />
      <TextField
        label="Email"
        type="email"
        autoComplete="email"
        hint="Utilisé pour réinitialiser votre mot de passe en cas d’oubli."
        value={form.email}
        onChange={changer('email')}
        error={erreurs.email}
      />
      <div className="grid gap-4 sm:grid-cols-2">
        <SelectField label="Ville de résidence" value={form.ville} onChange={changer('ville')}>
          {VILLES.map((v) => <option key={v}>{v}</option>)}
        </SelectField>
        <SelectField label="Agence de retrait préférée" value={form.agence} onChange={changer('agence')} error={erreurs.agence}>
          {Object.keys(AGENCES).map((a) => <option key={a}>{a}</option>)}
        </SelectField>
      </div>
      <AlerteErreur>{erreurServeur}</AlerteErreur>
      <div className="flex flex-wrap items-center gap-4">
        <button type="submit" disabled={envoi} className={`${bouton} disabled:opacity-60`}>{envoi ? 'Enregistrement…' : 'Enregistrer'}</button>
        {enregistre && <Confirmation>Modifications enregistrées</Confirmation>}
      </div>
    </form>
  )
}

function MotDePasse() {
  const vide = { actuel: '', nouveau: '', confirmation: '' }
  const [form, setForm] = useState(vide)
  const [erreurs, setErreurs] = useState({})
  const [change, setChange] = useState(false)
  const [erreurServeur, setErreurServeur] = useState('')
  const [envoi, setEnvoi] = useState(false)

  const changer = (champ) => (e) => {
    setForm((f) => ({ ...f, [champ]: e.target.value }))
    setErreurs((er) => ({ ...er, [champ]: undefined }))
    setChange(false)
  }

  const valider = async (e) => {
    e.preventDefault()
    const next = {}
    if (!form.actuel) next.actuel = 'Entrez votre mot de passe actuel.'
    if (form.nouveau.length < 8) next.nouveau = 'Au moins 8 caractères.'
    if (form.confirmation !== form.nouveau) next.confirmation = 'Les mots de passe ne correspondent pas.'
    setErreurs(next)
    setErreurServeur('')
    if (Object.keys(next).length) return

    setEnvoi(true)
    try {
      await soumettre('/profil/mot-de-passe', { actuel: form.actuel, nouveau: form.nouveau }, { methode: 'put' })
      setForm(vide)
      setChange(true)
    } catch (err) {
      setErreurs(err.champs)
      if (!Object.keys(err.champs).length) setErreurServeur(err.message)
    } finally {
      setEnvoi(false)
    }
  }

  return (
    <form onSubmit={valider} noValidate className={`${carte} space-y-4`}>
      <h2 className="font-bold text-ink">Mot de passe</h2>
      <PasswordField label="Mot de passe actuel" autoComplete="current-password" value={form.actuel} onChange={changer('actuel')} error={erreurs.actuel} />
      <div className="grid gap-4 sm:grid-cols-2">
        <PasswordField label="Nouveau mot de passe" autoComplete="new-password" value={form.nouveau} onChange={changer('nouveau')} error={erreurs.nouveau} />
        <PasswordField label="Confirmer" autoComplete="new-password" value={form.confirmation} onChange={changer('confirmation')} error={erreurs.confirmation} />
      </div>
      <AlerteErreur>{erreurServeur}</AlerteErreur>
      <div className="flex flex-wrap items-center gap-4">
        <button type="submit" disabled={envoi} className={`${bouton} disabled:opacity-60`}>{envoi ? 'Modification…' : 'Changer le mot de passe'}</button>
        {change && <Confirmation>Mot de passe changé</Confirmation>}
      </div>
    </form>
  )
}

export default function Profil() {
  const { deconnecter, utilisateur } = useAuth()
  const raccourcis = [
    { to: '/aide', label: 'Aide & contact WhatsApp', icon: MessageCircle },
    { to: '/adresse-chine', label: 'Mon adresse en Chine', icon: MapPin },
  ]

  return (
    <div className="mx-auto max-w-4xl">
      <h1 className="text-2xl font-bold text-brand md:text-3xl">Mon profil</h1>

      {/* Identité */}
      <section className="mt-5 flex items-center gap-4 rounded-2xl bg-brand p-4 text-white shadow-card md:p-5">
        <span className="flex size-14 shrink-0 items-center justify-center rounded-full bg-white/15 text-lg font-bold">
          {initiales(utilisateur.nom)}
        </span>
        <div className="min-w-0">
          <p className="truncate text-lg font-bold">{utilisateur.nom}</p>
          <p className="font-mono text-sm text-brand-soft">{utilisateur.code}</p>
          {utilisateur.clientDepuis && (
            <p className="mt-0.5 text-xs text-brand-soft">
              Client depuis {new Intl.DateTimeFormat('fr-FR', { month: 'long', year: 'numeric' }).format(new Date(utilisateur.clientDepuis))}
            </p>
          )}
        </div>
      </section>

      <div className="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_300px] lg:items-start">
        <div className="space-y-5">
          <MesInformations />
          <MotDePasse />
        </div>

        <div className="space-y-3">
          <nav className="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            {raccourcis.map(({ to, label, icon: Icon }) => (
              <Link key={to} to={to} className="flex items-center gap-3 border-b border-line p-4 text-sm font-semibold text-ink last:border-0 hover:bg-page">
                <Icon className="size-5 text-brand" />
                <span className="flex-1">{label}</span>
                <ChevronRight className="size-4 text-muted" />
              </Link>
            ))}
          </nav>
          <button
            type="button"
            onClick={deconnecter}
            className="flex h-12 w-full items-center justify-center gap-2 rounded-2xl bg-danger-soft text-sm font-semibold text-danger hover:opacity-90"
          >
            <LogOut className="size-4" /> Se déconnecter
          </button>
        </div>
      </div>
    </div>
  )
}
