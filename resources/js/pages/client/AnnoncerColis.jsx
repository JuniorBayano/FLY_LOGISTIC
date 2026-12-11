import { useMemo, useState } from 'react'
import { usePage } from '@inertiajs/react'
import { Link } from '../../navigation'
import { CheckCircle2, Inbox, MapPin, Plane, Ship } from 'lucide-react'
import { FretBadge } from '../../components/Badges'
import { envoyer } from '../../api/client'
import { AlerteErreur, SelectField, SubmitButton, TextField } from '../../components/Fields'
import { useAuth } from '../../auth/contexte'
import { useConfiguration } from '../../configuration/contexte'
import { formatDate } from '../../utils/format'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'

/** Formulaire vide ; agence proposée : celle du client si elle est encore ouverte, sinon la première */
const vide = (agence) => ({ fret: 'AERIEN', description: '', cartons: '1', fournisseur: '', suivi: '', agence })

/** Annonce renvoyée par l'API → forme utilisée par l'écran */
const versEcran = (a) => ({ ...a, id: a.code, suivi: a.suivi ?? '' })

const STATUT = {
  EN_ATTENTE: { label: 'En attente de réception', cls: 'bg-accent-soft text-accent-dark' },
  RECU: { label: 'Reçu en Chine', cls: 'bg-success-soft text-success' },
  ANNULEE: { label: 'Annulée', cls: 'bg-slate-100 text-slate-500' },
}

function CarteAnnonce({ annonce, onAnnuler }) {
  const s = STATUT[annonce.statut]
  return (
    <li className="rounded-xl border border-line p-3.5">
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <p className="font-semibold text-ink">{annonce.description}</p>
          <p className="mt-0.5 text-xs text-muted">
            {annonce.cartons} carton{annonce.cartons > 1 ? 's' : ''}
            {annonce.fournisseur && ` · ${annonce.fournisseur}`} · le {formatDate(annonce.creeLe)}
          </p>
        </div>
        <FretBadge fret={annonce.fret} />
      </div>
      {annonce.suivi && (
        <p className="mt-2 text-xs text-muted">
          Suivi fournisseur : <span className="font-mono font-semibold text-ink">{annonce.suivi}</span>
        </p>
      )}
      <div className="mt-3 flex items-center justify-between gap-3">
        <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${s.cls}`}>{s.label}</span>
        {annonce.statut === 'RECU' && (
          <Link to={`/colis/${annonce.colis}`} className="text-sm font-semibold text-brand hover:underline">
            Voir {annonce.colis} →
          </Link>
        )}
        {annonce.statut === 'EN_ATTENTE' && (
          <button type="button" onClick={() => onAnnuler(annonce.id)} className="text-sm font-semibold text-danger hover:underline">
            Annuler
          </button>
        )}
      </div>
    </li>
  )
}

export default function AnnoncerColis() {
  const { utilisateur } = useAuth()
  const { ADRESSES_CHINE, AGENCES } = useConfiguration()
  const agenceParDefaut = AGENCES[utilisateur.agence] ? utilisateur.agence : Object.keys(AGENCES)[0]
  const VIDE = vide(agenceParDefaut)
  const [form, setForm] = useState(VIDE)
  const [erreurs, setErreurs] = useState({})
  const [envoyee, setEnvoyee] = useState(null)
  const [erreurServeur, setErreurServeur] = useState('')
  const [envoi, setEnvoi] = useState(false)

  // Mes annonces, envoyées par le contrôleur (rechargées après chaque envoi ou annulation)
  const liste = usePage().props.annonces
  const annonces = useMemo(() => liste.map(versEcran), [liste])

  const changer = (champ) => (e) => {
    setForm((f) => ({ ...f, [champ]: e.target.value }))
    setErreurs((er) => ({ ...er, [champ]: undefined }))
  }

  const envoyer = async (e) => {
    e.preventDefault()
    const next = {}
    if (form.description.trim().length < 3) next.description = 'Décrivez le contenu du colis.'
    if (!(Number(form.cartons) >= 1)) next.cartons = 'Au moins 1 carton.'
    setErreurs(next)
    setErreurServeur('')
    if (Object.keys(next).length) return

    setEnvoi(true)
    try {
      const annonce = versEcran(
        await envoyer('/annonces', {
          fret: form.fret,
          description: form.description.trim(),
          cartons: Number(form.cartons),
          fournisseur: form.fournisseur.trim() || null,
          suivi: form.suivi.trim() || null,
          agenceId: AGENCES[form.agence]?.id,
        }),
      )
      setEnvoyee(annonce)
      setForm(VIDE)
      window.scrollTo({ top: 0, behavior: 'smooth' })
    } catch (err) {
      const { agenceId, ...autres } = err.champs
      const parChamp = { ...autres, ...(agenceId && { agence: agenceId }) }
      setErreurs(parChamp)
      if (!Object.keys(parChamp).length) setErreurServeur(err.message)
    } finally {
      setEnvoi(false)
    }
  }

  const annuler = async (id) => {
    if (!window.confirm('Annuler cette annonce ?')) return
    try {
      await envoyer(`/annonces/${encodeURIComponent(id)}/annuler`)
    } catch (err) {
      // Ex. le colis vient d'être reçu en Chine entre-temps
      setErreurServeur(err.message)
      window.scrollTo({ top: 0, behavior: 'smooth' })
    }
  }

  const adresse = ADRESSES_CHINE[form.fret]

  return (
    <>
      <h1 className="text-2xl font-bold text-brand md:text-3xl">Annoncer un colis</h1>
      <p className="mt-1 text-sm text-muted">
        Prévenez-nous d’un colis envoyé par votre fournisseur : nous le reconnaîtrons plus vite à l’arrivée.
      </p>

      {envoyee && (
        <div className="mt-5 flex gap-3 rounded-2xl border border-success-soft bg-success-soft/60 p-4 text-sm text-success">
          <CheckCircle2 className="mt-0.5 size-5 shrink-0" />
          <p>
            <b>Annonce envoyée.</b> Notre équipe à {ADRESSES_CHINE[envoyee.fret].ville} attend « {envoyee.description} ».
            Vous serez prévenu sur WhatsApp dès sa réception.
          </p>
        </div>
      )}

      <div className="mt-5 grid gap-6 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start">
        <form onSubmit={envoyer} noValidate className={`${carte} space-y-4`}>
          {/* Mode d'envoi : il détermine l'adresse en Chine */}
          <div>
            <p className="mb-1.5 text-sm font-semibold">Mode d’envoi</p>
            <div className="grid grid-cols-2 gap-3">
              {[
                ['AERIEN', 'Aérien', Plane, '5 à 7 jours'],
                ['MARITIME', 'Maritime', Ship, '35 à 45 jours'],
              ].map(([cle, label, Icon, delai]) => (
                <button
                  key={cle}
                  type="button"
                  aria-pressed={form.fret === cle}
                  onClick={() => setForm((f) => ({ ...f, fret: cle }))}
                  className={`flex items-center gap-3 rounded-xl border-2 p-3 text-left transition-colors ${
                    form.fret === cle ? 'border-brand bg-brand-soft' : 'border-line hover:bg-page'
                  }`}
                >
                  <Icon className="size-5 shrink-0 text-brand" />
                  <span>
                    <span className="block text-sm font-semibold text-ink">{label}</span>
                    <span className="block text-xs text-muted">{delai}</span>
                  </span>
                </button>
              ))}
            </div>
            <p className="mt-2 flex items-start gap-1.5 text-xs text-muted">
              <MapPin className="mt-px size-3.5 shrink-0" />
              <span>
                À livrer par le fournisseur à l’adresse {form.fret === 'AERIEN' ? 'aérien' : 'maritime'} ({adresse.ville}).{' '}
                <Link to="/adresse-chine" className="font-semibold text-brand hover:underline">Voir l’adresse</Link>
              </span>
            </p>
          </div>

          <TextField
            label="Contenu du colis"
            placeholder="Ex. 2 cartons de téléphones et accessoires"
            value={form.description}
            onChange={changer('description')}
            error={erreurs.description}
          />

          <div className="grid gap-4 sm:grid-cols-2">
            <TextField
              label="Nombre de cartons"
              type="number"
              inputMode="numeric"
              min="1"
              value={form.cartons}
              onChange={changer('cartons')}
              error={erreurs.cartons}
            />
            <SelectField label="Agence de retrait" value={form.agence} onChange={changer('agence')} error={erreurs.agence}>
              {Object.keys(AGENCES).map((a) => <option key={a}>{a}</option>)}
            </SelectField>
          </div>

          <TextField
            label="Fournisseur (facultatif)"
            placeholder="Nom de la boutique ou du vendeur"
            value={form.fournisseur}
            onChange={changer('fournisseur')}
          />
          <TextField
            label="N° de suivi du fournisseur (facultatif)"
            placeholder="Ex. SF1420098812"
            autoCapitalize="characters"
            hint="Le numéro donné par le vendeur pour la livraison en Chine. Il nous aide à reconnaître votre colis."
            value={form.suivi}
            onChange={changer('suivi')}
          />

          <AlerteErreur>{erreurServeur}</AlerteErreur>
          <SubmitButton disabled={envoi}>{envoi ? 'Envoi…' : 'Envoyer l’annonce'}</SubmitButton>
        </form>

        {/* Mes annonces */}
        <section className={carte}>
          <div className="flex items-center justify-between gap-3">
            <h2 className="font-bold text-ink">Mes annonces</h2>
            <span className="rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-bold text-brand">{annonces?.length ?? '…'}</span>
          </div>
          {!annonces ? (
            <div className="flex justify-center py-8">
              <span className="size-6 animate-spin rounded-full border-4 border-brand-soft border-t-brand" aria-label="Chargement" />
            </div>
          ) : annonces.length ? (
            <ul className="mt-4 space-y-3">
              {annonces.map((a) => (
                <CarteAnnonce key={a.id} annonce={a} onAnnuler={annuler} />
              ))}
            </ul>
          ) : (
            <div className="flex flex-col items-center py-8 text-center">
              <Inbox className="size-8 text-muted" />
              <p className="mt-2 text-sm text-muted">Aucune annonce pour le moment.</p>
            </div>
          )}
        </section>
      </div>
    </>
  )
}
