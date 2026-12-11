import { useState } from 'react'
import { Link, Navigate, useParams } from '../../navigation'
import {
  ArrowLeft, CheckCircle2, Clock, CreditCard, HelpCircle, MessageCircle, PackageMinus, PackageX, Shuffle,
} from 'lucide-react'
import { FretBadge } from '../../components/Badges'
import { AlerteErreur, SubmitButton, TextareaField } from '../../components/Fields'
import { envoyer as envoyerAuServeur } from '../../api/client'
import PhotosField from '../../components/PhotosField'
import { useColisClient } from '../../api/colis'
import Chargement from '../../components/Chargement'
import { ETAPES, indexEtape } from '../../utils/statuts'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'

// photo : true = obligatoire pour ce type de problème
const TYPES = [
  { cle: 'ENDOMMAGE', label: 'Colis endommagé', icon: PackageX, photo: true },
  { cle: 'MANQUANT', label: 'Article manquant', icon: PackageMinus, photo: true },
  { cle: 'MAUVAIS', label: 'Mauvais article', icon: Shuffle, photo: true },
  { cle: 'RETARD', label: 'Retard', icon: Clock },
  { cle: 'PAIEMENT', label: 'Paiement', icon: CreditCard },
  { cle: 'AUTRE', label: 'Autre', icon: HelpCircle },
]

function SignalerProblemeContenu({ colis }) {
  const [type, setType] = useState('')
  const [description, setDescription] = useState('')
  const [photos, setPhotos] = useState([])
  const [erreurs, setErreurs] = useState({})
  const [reference, setReference] = useState(null)
  const [envoi, setEnvoi] = useState(false)
  const [erreurServeur, setErreurServeur] = useState('')

  if (!colis) return <Navigate to="/mes-colis" replace />

  const choix = TYPES.find((t) => t.cle === type)
  const effacer = (champ) => setErreurs((e) => ({ ...e, [champ]: undefined }))

  const envoyer = async (e) => {
    e.preventDefault()
    const next = {}
    if (!type) next.type = 'Choisissez le type de problème.'
    if (description.trim().length < 10) next.description = 'Expliquez le problème en quelques mots (10 caractères minimum).'
    if (choix?.photo && photos.length === 0) next.photos = 'Ajoutez au moins une photo pour ce type de problème.'
    setErreurs(next)
    setErreurServeur('')
    if (Object.keys(next).length) return
    // Le serveur range les photos, crée le litige et renvoie sa référence (LT-…)
    setEnvoi(true)
    try {
      const resultat = await envoyerAuServeur(`/colis/${encodeURIComponent(colis.code)}/litiges`, {
        type,
        description: description.trim(),
        photos: photos.map((p) => p.fichier),
      })
      setReference(resultat.code)
      window.scrollTo({ top: 0 })
    } catch (err) {
      // Erreurs des photos (photos, photos.0…) → sous le champ des photos
      const parChamp = {}
      for (const [champ, message] of Object.entries(err.champs)) parChamp[champ.startsWith('photos') ? 'photos' : champ] ??= message
      setErreurs(parChamp)
      if (!Object.keys(parChamp).length) setErreurServeur(err.message)
    } finally {
      setEnvoi(false)
    }
  }

  /* ---------- Confirmation ---------- */
  if (reference) {
    return (
      <div className="mx-auto max-w-lg py-6 text-center md:py-12">
        <span className="mx-auto flex size-16 items-center justify-center rounded-full bg-success-soft text-success">
          <CheckCircle2 className="size-9" />
        </span>
        <h1 className="mt-5 text-2xl font-bold text-brand">Signalement envoyé</h1>
        <p className="mt-2 text-muted">
          Référence <span className="font-mono font-bold text-ink">{reference}</span> pour le colis{' '}
          <span className="font-mono font-semibold text-ink">{colis.code}</span>.
        </p>
        <div className="mt-6 flex items-start gap-3 rounded-2xl bg-sky-soft p-4 text-left text-sm text-brand">
          <MessageCircle className="mt-0.5 size-5 shrink-0" />
          <p>Notre équipe étudie votre demande et vous contactera sur WhatsApp. Gardez le colis et son emballage en attendant.</p>
        </div>
        <Link
          to={`/colis/${colis.code}`}
          className="mt-8 inline-flex h-12 w-full items-center justify-center rounded-xl bg-brand font-semibold text-white hover:bg-brand-dark sm:w-auto sm:px-8"
        >
          Retour au colis
        </Link>
      </div>
    )
  }

  /* ---------- Formulaire ---------- */
  return (
    <div className="mx-auto max-w-2xl">
      <Link to={`/colis/${colis.code}`} className="inline-flex h-11 items-center gap-1.5 text-sm font-semibold text-brand hover:underline">
        <ArrowLeft className="size-4" /> Retour au colis
      </Link>
      <h1 className="mt-3 text-2xl font-bold text-brand md:text-3xl">Signaler un problème</h1>

      {/* Colis concerné */}
      <div className="mt-4 flex items-center justify-between gap-3 rounded-2xl border border-line bg-white p-4 shadow-card">
        <div className="min-w-0">
          <div className="flex items-center gap-2">
            <span className="font-mono text-sm font-bold text-ink">{colis.code}</span>
            <FretBadge fret={colis.fret} />
          </div>
          <p className="mt-1 truncate text-sm text-muted">{colis.description}</p>
        </div>
        <span className="shrink-0 rounded-full bg-brand-soft px-2.5 py-1 text-xs font-semibold text-brand">
          {ETAPES[indexEtape(colis.statut)].label}
        </span>
      </div>

      <form onSubmit={envoyer} noValidate className={`${carte} mt-4 space-y-5`}>
        <div>
          <p className="mb-1.5 text-sm font-semibold">Type de problème</p>
          <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
            {TYPES.map(({ cle, label, icon: Icon }) => (
              <button
                key={cle}
                type="button"
                aria-pressed={type === cle}
                onClick={() => {
                  setType(cle)
                  effacer('type')
                  effacer('photos')
                }}
                className={`flex items-center gap-2.5 rounded-xl border-2 p-3 text-left text-sm font-semibold transition-colors ${
                  type === cle ? 'border-brand bg-brand-soft text-brand' : 'border-line text-ink hover:bg-page'
                }`}
              >
                <Icon className="size-5 shrink-0" />
                {label}
              </button>
            ))}
          </div>
          {erreurs.type && <p className="mt-1.5 text-sm text-danger">{erreurs.type}</p>}
        </div>

        <TextareaField
          label="Que s’est-il passé ?"
          placeholder="Ex. Un des deux cartons est arrivé ouvert, il manque un ordinateur portable."
          value={description}
          onChange={(e) => {
            setDescription(e.target.value)
            effacer('description')
          }}
          error={erreurs.description}
        />

        <PhotosField
          label={choix?.photo ? 'Photos (obligatoire)' : 'Photos (facultatif)'}
          hint="Jusqu’à 3 photos : le colis, l’emballage, l’étiquette…"
          photos={photos}
          onChange={(p) => {
            setPhotos(p)
            if (p.length) effacer('photos')
          }}
          error={erreurs.photos}
          onError={(msg) => setErreurs((e) => ({ ...e, photos: msg }))}
        />

        <AlerteErreur>{erreurServeur}</AlerteErreur>
        <SubmitButton disabled={envoi}>{envoi ? 'Envoi…' : 'Envoyer le signalement'}</SubmitButton>
      </form>
    </div>
  )
}

export default function SignalerProbleme() {
  const { code } = useParams()
  const { donnees, erreur, introuvable } = useColisClient(code)
  if (introuvable) return <Navigate to="/mes-colis" replace />
  if (!donnees) return <Chargement erreur={erreur} />
  return <SignalerProblemeContenu colis={donnees} />
}
