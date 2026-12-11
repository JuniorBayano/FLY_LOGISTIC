import { useState } from 'react'
import { usePage } from '@inertiajs/react'
import { Link, useSearchParams } from '../../navigation'
import { ArrowLeft, CheckCircle2, Image, MessageCircle, Phone, ShieldCheck, Store, UserRound, X } from 'lucide-react'
import { AlerteErreur, SelectField, TextareaField, TextField } from '../../components/Fields'
import Modal from '../../components/Modal'
import { envoyer } from '../../api/client'
import { useAuth } from '../../auth/contexte'
import { formatDateHeure, formatFCFA, formatTelephone, ilYa } from '../../utils/format'
import { lienWhatsApp, messageLitigeResolu, ongletWhatsAppEnAttente } from '../../utils/whatsapp'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'
const titre = 'text-[11px] font-bold tracking-wider text-muted uppercase'

const STATUT = {
  OUVERT: { label: 'Ouvert', cls: 'bg-danger-soft text-danger' },
  EN_COURS: { label: 'En cours', cls: 'bg-accent-soft text-accent-dark' },
  RESOLU: { label: 'Résolu', cls: 'bg-success-soft text-success' },
}

const ONGLETS = [
  ['ACTIFS', 'À traiter'],
  ['RESOLU', 'Résolus'],
  ['TOUS', 'Tous'],
]

// Décisions possibles ; avecMontant = un montant en FCFA est demandé ; cle = valeur envoyée au serveur
const RESOLUTIONS = [
  { cle: 'REMBOURSEMENT', type: 'Remboursement', avecMontant: true },
  { cle: 'GESTE_COMMERCIAL', type: 'Geste commercial', avecMontant: true },
  { cle: 'REMPLACEMENT', type: 'Remplacement de l’article' },
  { cle: 'SANS_SUITE', type: 'Sans suite (réclamation non fondée)' },
]

function Statut({ statut }) {
  const s = STATUT[statut]
  return <span className={`rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap ${s.cls}`}>{s.label}</span>
}

/* ---------- Résolution ---------- */
function ModalResolution({ ouvert, litige, onFermer, onResoudre, envoi, erreur }) {
  const [type, setType] = useState(RESOLUTIONS[0].type)
  const [montant, setMontant] = useState('')
  const [commentaire, setCommentaire] = useState('')
  const [prevenir, setPrevenir] = useState(true)
  const [erreurs, setErreurs] = useState({})
  const choix = RESOLUTIONS.find((r) => r.type === type)

  const valider = () => {
    const next = {}
    if (choix.avecMontant && !(Number(montant) > 0)) next.montant = 'Indiquez le montant.'
    if (commentaire.trim().length < 5) next.commentaire = 'Expliquez la décision au client.'
    setErreurs(next)
    if (Object.keys(next).length) return
    onResoudre({ cle: choix.cle, type, montant: choix.avecMontant ? Number(montant) : 0, commentaire: commentaire.trim(), prevenir })
  }

  return (
    <Modal
      ouvert={ouvert}
      onFermer={onFermer}
      titre={`Résoudre ${litige.id}`}
      pied={
        <div className="grid grid-cols-2 gap-2">
          <button type="button" onClick={onFermer} className="h-11 rounded-xl bg-brand-soft text-sm font-semibold text-brand">Annuler</button>
          <button type="button" onClick={valider} disabled={envoi} className="h-11 rounded-xl bg-success text-sm font-semibold text-white hover:opacity-90 disabled:opacity-60">
            {envoi ? 'Envoi…' : 'Clôturer le litige'}
          </button>
        </div>
      }
    >
      <div className="space-y-4">
        <SelectField label="Décision" value={type} onChange={(e) => setType(e.target.value)}>
          {RESOLUTIONS.map((r) => <option key={r.type}>{r.type}</option>)}
        </SelectField>
        {choix.avecMontant && (
          <TextField
            label="Montant (FCFA)"
            inputMode="numeric"
            value={montant}
            onChange={(e) => { setMontant(e.target.value.replace(/\D/g, '')); setErreurs((x) => ({ ...x, montant: undefined })) }}
            error={erreurs.montant}
          />
        )}
        <TextareaField
          label="Message au client"
          rows={3}
          placeholder="Ex. Remboursement de 2 paires par Orange Money sous 48 h."
          value={commentaire}
          onChange={(e) => { setCommentaire(e.target.value); setErreurs((x) => ({ ...x, commentaire: undefined })) }}
          error={erreurs.commentaire}
        />
        <label className="flex min-h-11 cursor-pointer items-center gap-3 text-sm">
          <input type="checkbox" checked={prevenir} onChange={(e) => setPrevenir(e.target.checked)} className="size-5 shrink-0 accent-[var(--color-success)]" />
          Envoyer la décision au client sur WhatsApp
        </label>
        <AlerteErreur>{erreur}</AlerteErreur>
      </div>
    </Modal>
  )
}

/* ---------- Photo d'un litige (image absente du serveur : icône à la place, ex. données de démo) ---------- */
function PhotoLitige({ photo }) {
  const [manquante, setManquante] = useState(false)
  if (manquante) {
    return (
      <div className="flex aspect-square flex-col items-center justify-center gap-1 rounded-xl border border-line bg-page p-2 text-center">
        <Image className="size-6 text-muted" />
        <span className="w-full truncate text-[10px] text-muted">{photo.nom}</span>
      </div>
    )
  }
  return (
    <a href={photo.url} target="_blank" rel="noreferrer" title={photo.nom} className="block aspect-square overflow-hidden rounded-xl border border-line bg-page">
      <img src={photo.url} alt={photo.nom} className="size-full object-cover" onError={() => setManquante(true)} />
    </a>
  )
}

/* ---------- Détail d'un litige ---------- */
function Detail({ litige, onMaj }) {
  const [note, setNote] = useState('')
  const [modal, setModal] = useState(false)
  const [envoi, setEnvoi] = useState(false)
  const [erreur, setErreur] = useState('')
  const resolu = litige.statut === 'RESOLU'

  // Chaque action est enregistrée par le serveur (auteur, agence, date) ; la liste se recharge ensuite
  const action = async (url, donnees) => {
    setEnvoi(true)
    setErreur('')
    try {
      await envoyer(url, donnees)
      return true
    } catch (e) {
      setErreur(e.message)
      return false
    } finally {
      setEnvoi(false)
    }
  }

  const ajouterNote = async (e) => {
    e.preventDefault()
    if (!note.trim()) return
    if (await action(`/admin/litiges/${litige.id}/notes`, { texte: note.trim() })) setNote('')
  }

  const prendreEnCharge = () => action(`/admin/litiges/${litige.id}/prise-en-charge`)

  const resoudre = async ({ prevenir, cle, ...resolution }) => {
    const whatsapp = ongletWhatsAppEnAttente(prevenir)
    if (await action(`/admin/litiges/${litige.id}/resolution`, { type: cle, montant: resolution.montant || null, commentaire: resolution.commentaire })) {
      onMaj(`${litige.id} résolu · ${resolution.type}`)
      whatsapp.envoyer(litige.client.phone, messageLitigeResolu(litige, resolution))
      setModal(false)
    } else {
      whatsapp.annuler()
    }
  }

  return (
    <div className="space-y-4">
      <section className={`${carte} space-y-4`}>
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <div className="flex flex-wrap items-center gap-2">
              <h2 className="font-mono text-lg font-bold text-brand">{litige.id}</h2>
              <Statut statut={litige.statut} />
            </div>
            <p className="mt-1 font-semibold text-ink">{litige.motif}</p>
            <p className="text-sm text-muted">
              Colis{' '}
              <Link to={`/admin/colis/${litige.colis}`} className="font-mono font-semibold text-brand hover:underline">{litige.colis}</Link>
            </p>
          </div>
          <span className="inline-flex items-center gap-1.5 rounded-full bg-page px-2.5 py-1 text-xs font-semibold text-muted">
            {litige.source === 'GUICHET' ? <Store className="size-3.5" /> : <UserRound className="size-3.5" />}
            {litige.source === 'GUICHET' ? 'Ouvert au guichet' : 'Signalé par le client'}
          </span>
        </div>

        <div className="rounded-xl bg-page p-3">
          <p className="text-sm text-ink">« {litige.description} »</p>
          <p className="mt-1.5 text-xs text-muted">
            {formatDateHeure(litige.ouvertLe)} ·{' '}
            {litige.ouvertPar ? `par ${litige.ouvertPar.nom} (${litige.ouvertPar.agence})` : `par ${litige.client.nom}`}
          </p>
        </div>

        {litige.photos.length > 0 && (
          <div>
            <p className={titre}>Photos · {litige.photos.length}</p>
            {/* Photos envoyées : un clic les ouvre en grand */}
            <ul className="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-4">
              {litige.photos.map((p) => (
                <li key={p.url}>
                  <PhotoLitige photo={p} />
                </li>
              ))}
            </ul>
          </div>
        )}

        <div className="flex flex-wrap items-center gap-3 border-t border-line pt-4">
          <div className="min-w-0 flex-1">
            <p className="font-semibold text-ink">{litige.client.nom}</p>
            <p className="text-xs text-muted">+237 {formatTelephone(litige.client.phone)}</p>
          </div>
          <a href={`tel:+237${litige.client.phone}`} aria-label="Appeler le client" className="flex size-10 items-center justify-center rounded-xl bg-brand-soft text-brand hover:bg-sky-soft">
            <Phone className="size-4" />
          </a>
          <a
            href={lienWhatsApp(litige.client.phone, `Bonjour ${litige.client.nom.split(' ')[0]}, au sujet de votre réclamation ${litige.id} (colis ${litige.colis}) : `)}
            target="_blank"
            rel="noreferrer"
            className="inline-flex h-10 items-center gap-1.5 rounded-xl bg-success px-3 text-sm font-semibold text-white hover:opacity-90"
          >
            <MessageCircle className="size-4" /> WhatsApp
          </a>
        </div>
      </section>

      {resolu && litige.resolution && (
        <section className="flex gap-3 rounded-2xl border border-success-soft bg-success-soft/60 p-4 text-sm text-success">
          <ShieldCheck className="mt-0.5 size-5 shrink-0" />
          <div>
            <p className="font-bold">
              {litige.resolution.type}
              {litige.resolution.montant > 0 && ` · ${formatFCFA(litige.resolution.montant)}`}
            </p>
            <p className="mt-0.5 text-ink">{litige.resolution.commentaire}</p>
            <p className="mt-1 text-xs text-muted">
              {formatDateHeure(litige.resolution.date)} · par {litige.resolution.par.nom} ({litige.resolution.par.agence})
            </p>
          </div>
        </section>
      )}

      <AlerteErreur>{erreur}</AlerteErreur>

      {/* Suivi interne : visible par tous les admins, jamais par le client */}
      <section className={carte}>
        <p className={titre}>Suivi interne</p>
        {litige.suivi.length ? (
          <ol className="mt-3 space-y-3">
            {litige.suivi.map((s, i) => (
              <li key={i} className="rounded-xl bg-page p-3 text-sm">
                <p className="text-ink">{s.texte}</p>
                <p className="mt-1 text-xs text-muted">{formatDateHeure(s.date)} · {s.par.nom} ({s.par.agence})</p>
              </li>
            ))}
          </ol>
        ) : (
          <p className="mt-2 text-sm text-muted">Aucune note pour l’instant.</p>
        )}
        {!resolu && (
          <form onSubmit={ajouterNote} className="mt-3 flex gap-2">
            <input
              value={note}
              onChange={(e) => setNote(e.target.value)}
              placeholder="Ajouter une note (vérification, échange avec la Chine…)"
              className="h-11 min-w-0 flex-1 rounded-xl border border-line bg-white px-3 placeholder:text-slate-400 focus:border-brand focus:outline-none md:text-sm"
            />
            <button type="submit" disabled={envoi} className="h-11 rounded-xl bg-brand-soft px-4 text-sm font-semibold text-brand hover:bg-sky-soft disabled:opacity-60">Ajouter</button>
          </form>
        )}
      </section>

      {!resolu && (
        <div className="grid gap-2 sm:grid-cols-2">
          {litige.statut === 'OUVERT' ? (
            <button type="button" onClick={prendreEnCharge} disabled={envoi} className="h-12 rounded-xl bg-brand-soft text-sm font-semibold text-brand hover:bg-sky-soft disabled:opacity-60">
              Prendre en charge
            </button>
          ) : (
            <span className="hidden sm:block" />
          )}
          <button type="button" onClick={() => setModal(true)} className="h-12 rounded-xl bg-success text-sm font-semibold text-white hover:opacity-90">
            Résoudre le litige
          </button>
        </div>
      )}

      <ModalResolution key={litige.id} ouvert={modal} litige={litige} onFermer={() => setModal(false)} onResoudre={resoudre} envoi={envoi} erreur={erreur} />
    </div>
  )
}

export default function Litiges() {
  const [params, setParams] = useSearchParams()
  const { utilisateur } = useAuth()
  // Litiges envoyés par le contrôleur (rechargés après chaque action)
  const litiges = usePage().props.litiges
  const [onglet, setOnglet] = useState('ACTIFS')
  const [confirmation, setConfirmation] = useState(null)

  const filtre = (l) => (onglet === 'TOUS' ? true : onglet === 'RESOLU' ? l.statut === 'RESOLU' : l.statut !== 'RESOLU')
  const visibles = litiges.filter(filtre)
  const choisi = litiges.find((l) => l.id === params.get('litige'))
  const actif = choisi ?? visibles[0]

  const maj = (message) => setConfirmation(message)

  const compte = (cle) => litiges.filter(cle === 'TOUS' ? () => true : cle === 'RESOLU' ? (l) => l.statut === 'RESOLU' : (l) => l.statut !== 'RESOLU').length

  return (
    <>
      <h1 className="text-2xl font-bold text-brand">Litiges</h1>
      <p className="mt-0.5 text-sm text-muted">Réclamations des clients et problèmes constatés au guichet.</p>

      {confirmation && (
        <div className="mt-4 flex items-start gap-3 rounded-xl border border-success-soft bg-success-soft/60 p-3 text-sm text-success">
          <CheckCircle2 className="mt-0.5 size-5 shrink-0" />
          <p className="flex-1">{confirmation} · par {utilisateur.nom}</p>
          <button type="button" onClick={() => setConfirmation(null)} aria-label="Masquer"><X className="size-4" /></button>
        </div>
      )}

      <div className="mt-5 grid gap-4 lg:grid-cols-[320px_minmax(0,1fr)] lg:items-start">
        <section className={`${carte} ${choisi ? 'hidden lg:block' : ''}`}>
          <div className="grid grid-cols-3 gap-1 rounded-xl bg-page p-1">
            {ONGLETS.map(([cle, label]) => (
              <button
                key={cle}
                type="button"
                onClick={() => { setOnglet(cle); setParams({}) }}
                className={`rounded-lg px-2 py-2 text-xs font-semibold ${onglet === cle ? 'bg-brand text-white' : 'text-muted hover:text-brand'}`}
              >
                {label} {compte(cle)}
              </button>
            ))}
          </div>
          {visibles.length ? (
            <ul className="mt-3 space-y-2">
              {visibles.map((l) => (
                <li key={l.id}>
                  <button
                    type="button"
                    onClick={() => setParams({ litige: l.id })}
                    className={`w-full rounded-xl border p-3 text-left transition-colors hover:bg-page ${actif?.id === l.id ? 'border-brand lg:ring-1 lg:ring-brand' : 'border-line'}`}
                  >
                    <div className="flex items-center justify-between gap-2">
                      <span className="font-mono text-xs font-bold text-muted">{l.id} · {l.colis}</span>
                      <Statut statut={l.statut} />
                    </div>
                    <p className="mt-1.5 font-semibold text-ink">{l.motif}</p>
                    <p className="text-xs text-muted">
                      {l.client.nom} · {l.source === 'GUICHET' ? 'guichet' : 'client'} · {ilYa(l.ouvertLe)}
                    </p>
                  </button>
                </li>
              ))}
            </ul>
          ) : (
            <p className="py-10 text-center text-sm text-muted">Aucun litige ici.</p>
          )}
        </section>

        <div className={`min-w-0 ${choisi ? '' : 'hidden lg:block'}`}>
          <button type="button" onClick={() => setParams({})} className="mb-3 inline-flex h-11 items-center gap-1.5 text-sm font-semibold text-brand lg:hidden">
            <ArrowLeft className="size-4" /> Litiges
          </button>
          {actif ? (
            <Detail key={actif.id} litige={actif} onMaj={maj} />
          ) : (
            <div className={`${carte} flex flex-col items-center py-16 text-center`}>
              <ShieldCheck className="size-10 text-success" />
              <p className="mt-3 font-bold text-ink">Aucun litige à traiter</p>
            </div>
          )}
        </div>
      </div>
    </>
  )
}
