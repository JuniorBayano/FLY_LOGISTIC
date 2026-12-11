import { useState } from 'react'
import { Link, useSearchParams } from '../navigation'
import { CheckCircle2, LinkIcon } from 'lucide-react'
import { soumettre } from '../api/client'
import AuthCard from '../components/AuthCard'
import { AlerteErreur, PasswordField, SubmitButton } from '../components/Fields'

/** Écran de résultat : lien invalide ou mot de passe changé */
function Etat({ icone: Icone, couleur, titre, texte, lien, libelle }) {
  return (
    <AuthCard onglets={false}>
      <div className="text-center">
        <span className={`mx-auto flex size-14 items-center justify-center rounded-full ${couleur}`}>
          <Icone className="size-7" />
        </span>
        <h1 className="mt-4 text-2xl font-bold text-brand">{titre}</h1>
        <p className="mt-2 text-sm text-muted">{texte}</p>
      </div>
      <Link to={lien} className="mt-6 flex h-12 items-center justify-center rounded-xl bg-brand font-semibold text-white hover:bg-brand-dark">
        {libelle}
      </Link>
    </AuthCard>
  )
}

/**
 * Page ouverte depuis le lien reçu par email (…/reinitialiser-mot-de-passe?jeton=…).
 * valide : le serveur a vérifié que le lien existe, n'a pas expiré et n'a pas déjà servi.
 */
/** Même règle que le serveur (MotDePasseService) */
const assezSolidePourAdmin = (mdp) => mdp.length >= 10 && /\p{L}/u.test(mdp) && /\d/.test(mdp)

export default function ReinitialiserMotDePasse({ valide: lienValide, admin = false }) {
  const [params] = useSearchParams()
  const jeton = params.get('jeton')
  const [form, setForm] = useState({ nouveau: '', confirmation: '' })
  const [erreurs, setErreurs] = useState({})
  const [termine, setTermine] = useState(false)
  const [valide, setValide] = useState(Boolean(jeton && lienValide))
  const [erreurServeur, setErreurServeur] = useState('')
  const [envoi, setEnvoi] = useState(false)

  const changer = (champ) => (e) => {
    setForm((f) => ({ ...f, [champ]: e.target.value }))
    setErreurs((er) => ({ ...er, [champ]: undefined }))
  }

  const valider = async (e) => {
    e.preventDefault()
    const next = {}
    if (admin && !assezSolidePourAdmin(form.nouveau)) next.nouveau = 'Au moins 10 caractères, avec des lettres et des chiffres.'
    else if (form.nouveau.length < 8) next.nouveau = 'Au moins 8 caractères.'
    if (form.confirmation !== form.nouveau) next.confirmation = 'Les mots de passe ne correspondent pas.'
    setErreurs(next)
    setErreurServeur('')
    if (Object.keys(next).length) return

    setEnvoi(true)
    try {
      await soumettre('/reinitialiser-mot-de-passe', { jeton, motDePasse: form.nouveau })
      setTermine(true)
    } catch (err) {
      if (err.champs.jeton) setValide(false)
      else if (err.champs.motDePasse) setErreurs({ nouveau: err.champs.motDePasse })
      else setErreurServeur(err.message)
      setEnvoi(false)
    }
  }

  if (!valide) {
    return (
      <Etat
        icone={LinkIcon}
        couleur="bg-danger-soft text-danger"
        titre="Lien invalide ou expiré"
        texte="Ce lien ne fonctionne plus. Demandez-en un nouveau : il est valable 30 minutes."
        lien="/mot-de-passe-oublie"
        libelle="Demander un nouveau lien"
      />
    )
  }

  if (termine) {
    return (
      <Etat
        icone={CheckCircle2}
        couleur="bg-success-soft text-success"
        titre="Mot de passe changé"
        texte="Vous pouvez maintenant vous connecter avec votre nouveau mot de passe."
        lien="/connexion"
        libelle="Se connecter"
      />
    )
  }

  return (
    <AuthCard onglets={false} title="Nouveau mot de passe" subtitle={admin ? 'Compte admin : au moins 10 caractères, avec des lettres et des chiffres.' : 'Choisissez un mot de passe d’au moins 8 caractères.'}>
      <form onSubmit={valider} noValidate className="space-y-4">
        <PasswordField label="Nouveau mot de passe" autoComplete="new-password" value={form.nouveau} onChange={changer('nouveau')} error={erreurs.nouveau} />
        <PasswordField label="Confirmer le mot de passe" autoComplete="new-password" value={form.confirmation} onChange={changer('confirmation')} error={erreurs.confirmation} />
        <AlerteErreur>{erreurServeur}</AlerteErreur>
        <SubmitButton disabled={envoi}>{envoi ? 'Enregistrement…' : 'Enregistrer le mot de passe'}</SubmitButton>
      </form>
    </AuthCard>
  )
}
