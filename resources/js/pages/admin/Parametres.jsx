import { useState } from 'react'
import { CheckCircle2, History, KeyRound, Pencil, Plane, Plus, Ship, ShieldCheck, ShieldOff, X } from 'lucide-react'
import { envoyer, soumettre } from '../../api/client'
import { Link } from '../../navigation'
import { useAuth } from '../../auth/contexte'
import { AlerteErreur, SelectField, TextField } from '../../components/Fields'
import Modal from '../../components/Modal'
import BarreActionMobile from '../../components/admin/BarreActionMobile'
import { formatTelephone } from '../../utils/format'
import { estEmail } from '../../utils/validation'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'

/** Prop « parametres » (même forme que l'ancien GET /api/admin/parametres) → état de l'écran */
const versEcran = (api) => ({
  tarifs: {
    aerien: api.tarifs.aerien,
    minimumAerien: Number(api.tarifs.minimumAerien),
    maritime: api.tarifs.maritime,
    minimumMaritime: Number(api.tarifs.minimumMaritime),
  },
  stockage: {
    joursGratuits: api.stockage.joursGratuits,
    parJour: api.stockage.parJour,
    rappels: api.stockage.rappels.join(', '),
    bloquer: api.stockage.bloquer,
  },
  // Toutes les agences (Cameroun + Chine) : la section « Agences de retrait » n'affiche que celles du Cameroun
  agences: api.agences,
  adresses: api.adresses,
  paiement: {
    orange: api.paiement.orangeMoney,
    momo: api.paiement.mtnMomo,
    nomCompte: api.paiement.nomCompte,
    motifs: api.paiement.motifs,
  },
  whatsapp: api.whatsapp,
  admins: api.admins,
})

/** État de l'écran → données envoyées (PUT /admin/parametres) */
const versApi = (p) => ({
  tarifs: p.tarifs,
  stockage: {
    joursGratuits: p.stockage.joursGratuits,
    parJour: p.stockage.parJour,
    rappels: p.stockage.rappels.split(/[,\s]+/).filter(Boolean).map(Number),
    bloquer: p.stockage.bloquer,
  },
  paiement: { nomCompte: p.paiement.nomCompte, orangeMoney: p.paiement.orange, mtnMomo: p.paiement.momo, motifs: p.paiement.motifs },
  whatsapp: p.whatsapp,
  agences: p.agences,
  adresses: p.adresses,
  admins: p.admins,
})

/** Champs numériques laissés vides : on le signale avant d'envoyer */
const champsVides = (p) =>
  [
    [p.tarifs.aerien, 'Tarif aérien'],
    [p.tarifs.minimumAerien, 'Poids minimum'],
    [p.tarifs.maritime, 'Tarif maritime'],
    [p.tarifs.minimumMaritime, 'Volume minimum'],
    [p.stockage.joursGratuits, 'Jours gratuits'],
    [p.stockage.parJour, 'Prix du stockage par jour'],
  ]
    .filter(([v]) => v === '' || v == null || Number.isNaN(Number(v)))
    .map(([, nom]) => nom)

/* ---------- Petits éléments ---------- */
function Entete({ titre, sousTitre, badge }) {
  return (
    <div className="mb-4 flex items-start justify-between gap-3">
      <div>
        <h2 className="font-bold text-ink">{titre}</h2>
        {sousTitre && <p className="text-xs text-muted">{sousTitre}</p>}
      </div>
      {badge}
    </div>
  )
}

/** Ligne « libellé ……… [valeur] unité », comme sur la maquette */
function Valeur({ label, icon: Icon, value, onChange, unite, decimal = false, largeur = 'w-28' }) {
  return (
    <label className="flex items-center justify-between gap-3 border-b border-dashed border-line py-2.5 last:border-0">
      <span className="flex items-center gap-2 text-sm text-ink">
        {Icon && <Icon className="size-4 text-muted" />} {label}
      </span>
      <span className="flex items-center gap-2">
        <input
          inputMode={decimal ? 'decimal' : 'numeric'}
          value={String(value).replace('.', ',')}
          onChange={(e) => {
            const brut = e.target.value.replace(',', '.').replace(decimal ? /[^\d.]/g : /\D/g, '')
            onChange(brut === '' ? '' : decimal && brut.endsWith('.') ? brut : Number(brut))
          }}
          className={`${largeur} h-10 rounded-lg border border-line bg-page px-2.5 text-right font-semibold focus:border-brand focus:bg-white focus:outline-none md:text-sm`}
        />
        {unite && <span className="w-16 text-xs text-muted">{unite}</span>}
      </span>
    </label>
  )
}

function Interrupteur({ actif, onChange, label }) {
  return (
    <button
      type="button"
      role="switch"
      aria-checked={actif}
      aria-label={label}
      onClick={() => onChange(!actif)}
      className={`relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors ${actif ? 'bg-success' : 'bg-slate-300'}`}
    >
      <span className={`inline-block size-5 rounded-full bg-white shadow transition-transform ${actif ? 'translate-x-5.5' : 'translate-x-0.5'}`} />
    </button>
  )
}

/* ---------- Gestion d'un autre admin (super admin) : rôle, lien de mot de passe, journal ---------- */
function ModalGererAdmin({ admin, onFermer, onRole, onLien }) {
  const [envoi, setEnvoi] = useState(null)
  const [erreur, setErreur] = useState('')

  const action = async (cle, url, donnees, suite) => {
    setEnvoi(cle)
    setErreur('')
    try {
      suite(await envoyer(url, donnees))
    } catch (e) {
      setErreur(Object.values(e.champs)[0] ?? e.message)
    } finally {
      setEnvoi(null)
    }
  }
  const bouton = 'flex w-full items-start gap-3 rounded-xl border border-line p-3 text-left hover:bg-page disabled:opacity-50'

  return (
    <Modal ouvert onFermer={onFermer} titre={`Gérer ${admin.nom}`}>
      <div className="space-y-2">
        <p className="text-sm text-muted">
          {admin.email} · {admin.agence} · {admin.superAdmin ? 'Super admin' : 'Admin'}
          {!admin.actif && ' · compte désactivé'}
        </p>
        <button
          type="button"
          disabled={envoi !== null}
          onClick={() => action('role', `/admin/admins/${admin.id}/role`, { superAdmin: !admin.superAdmin }, (r) => onRole(r.superAdmin))}
          className={bouton}
        >
          {admin.superAdmin ? <ShieldOff className="mt-0.5 size-5 shrink-0 text-danger" /> : <ShieldCheck className="mt-0.5 size-5 shrink-0 text-brand" />}
          <span>
            <span className="block text-sm font-semibold text-ink">
              {envoi === 'role' ? 'Enregistrement…' : admin.superAdmin ? 'Retirer le rôle super admin' : 'Donner le rôle super admin'}
            </span>
            <span className="block text-xs text-muted">
              {admin.superAdmin ? 'Il ne pourra plus modifier les paramètres ni les comptes.' : 'Il pourra modifier les paramètres, les tarifs et les comptes administrateurs.'}
            </span>
          </span>
        </button>
        <button
          type="button"
          disabled={envoi !== null}
          onClick={() => action('lien', `/admin/admins/${admin.id}/lien`, {}, onLien)}
          className={bouton}
        >
          <KeyRound className="mt-0.5 size-5 shrink-0 text-brand" />
          <span>
            <span className="block text-sm font-semibold text-ink">{envoi === 'lien' ? 'Envoi…' : 'Envoyer un lien de mot de passe'}</span>
            <span className="block text-xs text-muted">
              Jamais connecté : nouvelle invitation (valable 3 jours). Sinon : lien pour choisir un nouveau mot de passe (30 min).
            </span>
          </span>
        </button>
        <Link to={`/admin/admins/${admin.id}/journal`} className={bouton}>
          <History className="mt-0.5 size-5 shrink-0 text-brand" />
          <span>
            <span className="block text-sm font-semibold text-ink">Voir son journal d’actions</span>
            <span className="block text-xs text-muted">Colis, paiements, remises, litiges… avec la date et l’agence.</span>
          </span>
        </Link>
        <AlerteErreur>{erreur}</AlerteErreur>
      </div>
    </Modal>
  )
}

/* ---------- Fenêtres d'édition ---------- */
function ModalAgence({ agence, onFermer, onEnregistrer }) {
  const [f, setF] = useState(agence ?? { id: null, pays: 'CAMEROUN', nom: '', adresse: '', horaires: '', note: '', whatsapp: '', actif: true })
  const [erreur, setErreur] = useState('')
  const valider = () => {
    if (f.nom.trim().length < 2 || (f.adresse ?? '').trim().length < 5) return setErreur('Le nom et l’adresse sont obligatoires.')
    if (f.whatsapp && f.whatsapp.replace(/\D/g, '').length < 9) return setErreur('Le numéro WhatsApp doit avoir au moins 9 chiffres.')
    onEnregistrer(f)
  }
  return (
    <Modal
      ouvert
      onFermer={onFermer}
      titre={agence ? `Modifier ${agence.nom}` : 'Nouvelle agence de retrait'}
      pied={
        <div className="grid grid-cols-2 gap-2">
          <button type="button" onClick={onFermer} className="h-11 rounded-xl bg-brand-soft text-sm font-semibold text-brand">Annuler</button>
          <button type="button" onClick={valider} className="h-11 rounded-xl bg-brand text-sm font-semibold text-white">Valider</button>
        </div>
      }
    >
      <div className="space-y-4">
        <TextField label="Nom" placeholder="Ex. Douala · Bonamoussadi" value={f.nom} onChange={(e) => setF({ ...f, nom: e.target.value })} />
        <TextField label="Adresse" value={f.adresse ?? ''} onChange={(e) => setF({ ...f, adresse: e.target.value })} />
        <TextField label="Horaires" placeholder="Lun–Sam · 08h00–18h30" value={f.horaires ?? ''} onChange={(e) => setF({ ...f, horaires: e.target.value })} />
        <TextField label="WhatsApp de l’agence" placeholder="237 690 00 00 00" inputMode="tel" value={f.whatsapp ?? ''} onChange={(e) => setF({ ...f, whatsapp: e.target.value.replace(/[^\d ]/g, '') })} />
        <TextField label="Note (facultatif)" placeholder="Ex. Maritime uniquement" value={f.note ?? ''} onChange={(e) => setF({ ...f, note: e.target.value })} />
        {erreur && <p className="text-sm text-danger">{erreur}</p>}
      </div>
    </Modal>
  )
}

function ModalAdresse({ mode, adresse, onFermer, onEnregistrer }) {
  const [f, setF] = useState(structuredClone(adresse))
  return (
    <Modal
      ouvert
      onFermer={onFermer}
      titre={`Adresse ${mode === 'AERIEN' ? 'aérien' : 'maritime'}`}
      pied={
        <div className="grid grid-cols-2 gap-2">
          <button type="button" onClick={onFermer} className="h-11 rounded-xl bg-brand-soft text-sm font-semibold text-brand">Annuler</button>
          <button type="button" onClick={() => onEnregistrer(f)} className="h-11 rounded-xl bg-brand text-sm font-semibold text-white">Valider</button>
        </div>
      }
    >
      <div className="space-y-4">
        <TextField label="Ville" value={f.ville} onChange={(e) => setF({ ...f, ville: e.target.value })} />
        <TextField label="Adresse en chinois" value={f.chinois} onChange={(e) => setF({ ...f, chinois: e.target.value })} />
        <TextField label="Adresse en lettres latines" value={f.latin} onChange={(e) => setF({ ...f, latin: e.target.value })} />
        <div className="grid grid-cols-2 gap-3">
          <TextField label="Code postal" value={f.codePostal ?? ''} onChange={(e) => setF({ ...f, codePostal: e.target.value })} />
          <TextField label="Contact" value={f.contact.nom ?? ''} onChange={(e) => setF({ ...f, contact: { ...f.contact, nom: e.target.value } })} />
        </div>
        <TextField label="Téléphone du contact" value={f.contact.telephone ?? ''} onChange={(e) => setF({ ...f, contact: { ...f.contact, telephone: e.target.value } })} />
        <p className="text-xs text-muted">Les clients voient cette adresse dans « Adresse Chine », avec leur code client.</p>
      </div>
    </Modal>
  )
}

function ModalAdmin({ agences, onFermer, onCree }) {
  const [f, setF] = useState({ nom: '', email: '', agenceId: agences[0]?.id, superAdmin: false })
  const [erreurs, setErreurs] = useState({})
  const [erreurServeur, setErreurServeur] = useState('')
  const [envoi, setEnvoi] = useState(false)
  const valider = async () => {
    const next = {}
    if (f.nom.trim().length < 2) next.nom = 'Entrez le nom.'
    if (!estEmail(f.email)) next.email = 'Adresse email invalide.'
    setErreurs(next)
    setErreurServeur('')
    if (Object.keys(next).length) return
    setEnvoi(true)
    try {
      // Le serveur renvoie l'écran à jour : on y retrouve le nouvel admin par son email
      const email = f.email.trim().toLowerCase()
      const page = await soumettre('/admin/admins', { ...f, nom: f.nom.trim(), email, agenceId: Number(f.agenceId) })
      onCree(page.props.parametres.admins.find((a) => a.email === email))
    } catch (err) {
      if (Object.keys(err.champs).length) setErreurs(err.champs)
      else setErreurServeur(err.message)
      setEnvoi(false)
    }
  }
  return (
    <Modal
      ouvert
      onFermer={onFermer}
      titre="Nouvel administrateur"
      pied={
        <div className="grid grid-cols-2 gap-2">
          <button type="button" onClick={onFermer} className="h-11 rounded-xl bg-brand-soft text-sm font-semibold text-brand">Annuler</button>
          <button type="button" onClick={valider} disabled={envoi} className="h-11 rounded-xl bg-brand text-sm font-semibold text-white disabled:opacity-60">
            {envoi ? 'Envoi…' : 'Créer et inviter'}
          </button>
        </div>
      }
    >
      <div className="space-y-4">
        <TextField label="Nom" value={f.nom} onChange={(e) => setF({ ...f, nom: e.target.value })} error={erreurs.nom} />
        <TextField label="Email (identifiant de connexion)" type="email" value={f.email} onChange={(e) => setF({ ...f, email: e.target.value })} error={erreurs.email} />
        <SelectField label="Agence" value={f.agenceId} onChange={(e) => setF({ ...f, agenceId: e.target.value })} error={erreurs.agenceId}>
          {agences.map((a) => <option key={a.id} value={a.id}>{a.nom}</option>)}
        </SelectField>
        <label className="flex items-start gap-3 rounded-xl border border-line p-3">
          <input type="checkbox" checked={f.superAdmin} onChange={(e) => setF({ ...f, superAdmin: e.target.checked })} className="mt-0.5 size-5 shrink-0 accent-brand" />
          <span className="text-sm">
            <span className="font-semibold">Super administrateur</span>
            <span className="block text-xs text-muted">Peut modifier les paramètres, les tarifs et les comptes administrateurs.</span>
          </span>
        </label>
        <p className="text-xs text-muted">Il recevra un email pour choisir son mot de passe (lien valable 3 jours). Ses actions seront enregistrées à son nom et à cette agence.</p>
        <AlerteErreur>{erreurServeur}</AlerteErreur>
      </div>
    </Modal>
  )
}

export default function Parametres({ parametres }) {
  const { utilisateur } = useAuth()
  const [enregistre, setEnregistre] = useState(() => versEcran(parametres))
  const [p, setP] = useState(() => versEcran(parametres))
  const [modal, setModal] = useState(null) // { type, ... }
  const [nouveauMotif, setNouveauMotif] = useState('')
  const [confirmation, setConfirmation] = useState('')
  const [erreur, setErreur] = useState('')
  const [envoi, setEnvoi] = useState(false)

  if (!p) {
    return (
      <div className="flex min-h-[50vh] items-center justify-center">
        {erreur ? <AlerteErreur>{erreur}</AlerteErreur> : <span className="size-8 animate-spin rounded-full border-4 border-brand-soft border-t-brand" aria-label="Chargement" />}
      </div>
    )
  }

  const modifie = JSON.stringify(p) !== JSON.stringify(enregistre)
  const maj = (section, patch) => {
    setP((x) => ({ ...x, [section]: { ...x[section], ...patch } }))
    setConfirmation('')
  }
  const majListe = (section, liste) => {
    setP((x) => ({ ...x, [section]: liste }))
    setConfirmation('')
  }

  const enregistrer = async () => {
    const vides = champsVides(p)
    setErreur(vides.length ? `À remplir : ${vides.join(', ')}.` : '')
    window.scrollTo({ top: 0, behavior: 'smooth' })
    if (vides.length) return
    setEnvoi(true)
    try {
      // Le serveur enregistre puis renvoie l'écran à jour (et la configuration partagée par toutes les pages)
      const api = (await soumettre('/admin/parametres', versApi(p), { methode: 'put' })).props.parametres
      setEnregistre(versEcran(api))
      setP(versEcran(api))
      setConfirmation(`Paramètres enregistrés · par ${api.modifiePar} (${utilisateur.agence})`)
    } catch (e) {
      // Le serveur indique la règle non respectée (champ par champ quand c'est possible)
      setErreur(Object.values(e.champs).join(' ') || e.message)
    } finally {
      setEnvoi(false)
    }
  }

  const ajouterMotif = (e) => {
    e.preventDefault()
    const m = nouveauMotif.trim()
    if (m && !p.paiement.motifs.includes(m)) maj('paiement', { motifs: [...p.paiement.motifs, m] })
    setNouveauMotif('')
  }

  // Agences proposées pour un nouvel admin : toutes les agences actives (Cameroun et Chine)
  const agencesActives = enregistre.agences.filter((a) => a.actif && a.id)

  return (
    <div className="pb-20 lg:pb-0">
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold text-brand">Paramètres</h1>
          <p className="mt-0.5 text-sm text-muted">Tarifs, agences, paiements et comptes. Les modifications s’appliquent à tous les admins.</p>
        </div>
        <button
          type="button"
          onClick={enregistrer}
          disabled={!modifie || envoi}
          className="hidden h-11 rounded-xl bg-brand px-5 text-sm font-semibold text-white hover:bg-brand-dark disabled:opacity-40 lg:block"
        >
          {envoi ? 'Enregistrement…' : 'Enregistrer les modifications'}
        </button>
      </div>

      {confirmation && (
        <div className="mt-4 flex items-start gap-3 rounded-xl border border-success-soft bg-success-soft/60 p-3 text-sm text-success">
          <CheckCircle2 className="mt-0.5 size-5 shrink-0" />
          <p className="flex-1">{confirmation}</p>
          <button type="button" onClick={() => setConfirmation('')} aria-label="Masquer"><X className="size-4" /></button>
        </div>
      )}
      {erreur && <div className="mt-4"><AlerteErreur>{erreur}</AlerteErreur></div>}

      <div className="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        {/* Tarifs du fret */}
        <section className={carte}>
          <Entete titre="Tarifs du fret" sousTitre="Utilisés pour le calcul automatique" />
          <Valeur icon={Plane} label="Aérien" value={p.tarifs.aerien} onChange={(v) => maj('tarifs', { aerien: v })} unite="FCFA / kg" />
          <Valeur icon={Plane} label="Poids minimum" value={p.tarifs.minimumAerien} onChange={(v) => maj('tarifs', { minimumAerien: v })} unite="kg" decimal largeur="w-20" />
          <Valeur icon={Ship} label="Maritime groupage" value={p.tarifs.maritime} onChange={(v) => maj('tarifs', { maritime: v })} unite="FCFA / m³" />
          <Valeur icon={Ship} label="Volume minimum" value={p.tarifs.minimumMaritime} onChange={(v) => maj('tarifs', { minimumMaritime: v })} unite="m³" decimal largeur="w-20" />
          <div className="flex items-center justify-between gap-3 pt-2.5">
            <span className="shrink-0 text-sm text-ink">Arrondi du total</span>
            <span className="text-sm font-semibold text-ink">Centaine supérieure</span>
          </div>
          <p className="text-xs text-muted">Ex. 58 504 FCFA → 58 600 FCFA. Un changement de tarif ne modifie pas les colis déjà créés.</p>
        </section>

        {/* Frais de stockage */}
        <section className={`${carte} border-accent/40`}>
          <Entete titre="Frais de stockage" sousTitre="Colis non retirés au guichet" />
          <Valeur label="Jours gratuits" value={p.stockage.joursGratuits} onChange={(v) => maj('stockage', { joursGratuits: v })} unite="jours" largeur="w-20" />
          <Valeur label="Ensuite, par colis" value={p.stockage.parJour} onChange={(v) => maj('stockage', { parJour: v })} unite="FCFA / jour" />
          <label className="flex items-center justify-between gap-3 border-b border-dashed border-line py-2.5">
            <span className="text-sm text-ink">
              Rappels WhatsApp (jours)
              <span className="block text-xs text-muted">Ex. « 5, 7 » : rappel au 5ᵉ et au 7ᵉ jour</span>
            </span>
            <input
              value={p.stockage.rappels}
              onChange={(e) => maj('stockage', { rappels: e.target.value.replace(/[^\d, ]/g, '') })}
              className="h-10 w-28 rounded-lg border border-line bg-page px-2.5 text-right font-semibold focus:border-brand focus:bg-white focus:outline-none md:text-sm"
            />
          </label>
          <div className="flex items-center justify-between gap-3 pt-2.5">
            <span className="text-sm text-ink">Bloquer la remise si impayé</span>
            <Interrupteur actif={p.stockage.bloquer} onChange={(v) => maj('stockage', { bloquer: v })} label="Bloquer la remise si impayé" />
          </div>
        </section>

        {/* Agences de retrait */}
        <section className={carte}>
          <Entete
            titre="Agences de retrait"
            sousTitre="Choisies par le client"
            badge={
              <button type="button" onClick={() => setModal({ type: 'agence' })} aria-label="Ajouter une agence" className="inline-flex h-11 items-center gap-1 rounded-lg bg-brand-soft px-3 text-sm font-semibold text-brand hover:bg-sky-soft">
                <Plus className="size-3.5" /> Ajouter
              </button>
            }
          />
          <ul className="space-y-2">
            {p.agences.map((a, i) => a.pays === 'CAMEROUN' && (
              <li key={a.id ?? `nouvelle-${i}`} className={`flex items-center gap-3 rounded-xl border border-line p-3 ${a.actif ? '' : 'opacity-60'}`}>
                <div className="min-w-0 flex-1">
                  <p className="truncate text-sm font-bold text-ink">{a.nom}</p>
                  <p className="truncate text-xs text-muted">{a.note ? `${a.note} · ` : ''}{a.horaires}</p>
                </div>
                <button type="button" onClick={() => setModal({ type: 'agence', index: i })} className="-m-2 flex size-11 items-center justify-center rounded-lg text-muted hover:bg-page" aria-label={`Modifier ${a.nom}`}>
                  <Pencil className="size-4" />
                </button>
                <Interrupteur
                  actif={a.actif}
                  label={`Agence ${a.nom} active`}
                  onChange={(v) => majListe('agences', p.agences.map((x, j) => (j === i ? { ...x, actif: v } : x)))}
                />
              </li>
            ))}
          </ul>
        </section>

        {/* Adresses en Chine */}
        <section className={carte}>
          <Entete titre="Adresses en Chine" sousTitre="Copiées par les clients pour leurs fournisseurs" />
          <ul className="space-y-2">
            {['AERIEN', 'MARITIME'].map((mode) => {
              const a = p.adresses[mode]
              const Icon = mode === 'AERIEN' ? Plane : Ship
              return (
                <li key={mode} className="flex items-start gap-3 rounded-xl border border-line p-3">
                  <Icon className="mt-0.5 size-4 shrink-0 text-brand" />
                  <div className="min-w-0 flex-1">
                    <p className="text-sm font-bold text-ink">{mode === 'AERIEN' ? 'Aérien' : 'Maritime'} · {a.ville}</p>
                    <p className="line-clamp-2 text-xs text-muted">{a.latin}</p>
                    <p className="text-xs text-muted">Contact : {a.contact.nom} · {a.contact.telephone}</p>
                  </div>
                  <button type="button" onClick={() => setModal({ type: 'adresse', mode })} className="-m-2 flex size-11 items-center justify-center rounded-lg text-muted hover:bg-page" aria-label={`Modifier l’adresse ${mode === 'AERIEN' ? 'aérien' : 'maritime'}`}>
                    <Pencil className="size-4" />
                  </button>
                </li>
              )
            })}
          </ul>
        </section>

        {/* Réception des paiements */}
        <section className={carte}>
          <Entete titre="Réception des paiements" sousTitre="Affichés au client pour payer" />
          {[
            ['orange', 'Orange Money', 'bg-accent-soft text-accent-dark'],
            ['momo', 'MTN MoMo', 'bg-[#fff6cc] text-[#7a5d00]'],
          ].map(([cle, nom, cls]) => (
            <label key={cle} className="flex items-center justify-between gap-3 border-b border-dashed border-line py-2.5">
              <span className={`rounded-full px-2.5 py-1 text-xs font-bold ${cls}`}>{nom}</span>
              <input
                inputMode="numeric"
                maxLength={12}
                value={formatTelephone(p.paiement[cle])}
                onChange={(e) => maj('paiement', { [cle]: e.target.value.replace(/\D/g, '').slice(0, 9) })}
                className="h-10 w-36 rounded-lg border border-line bg-page px-2.5 text-right font-mono font-semibold focus:border-brand focus:bg-white focus:outline-none md:text-sm"
              />
            </label>
          ))}
          <label className="flex items-center justify-between gap-3 py-2.5">
            <span className="text-sm text-ink">Nom du compte</span>
            <input
              value={p.paiement.nomCompte}
              onChange={(e) => maj('paiement', { nomCompte: e.target.value.toUpperCase() })}
              className="h-10 w-40 rounded-lg border border-line bg-page px-2.5 text-right font-semibold focus:border-brand focus:bg-white focus:outline-none md:text-sm"
            />
          </label>
          <p className="mt-2 text-[11px] font-bold tracking-wider text-muted uppercase">Motifs de refus</p>
          <div className="mt-2 flex flex-wrap gap-1.5">
            {p.paiement.motifs.map((m) => (
              <span key={m} className="inline-flex items-center gap-1 rounded-full bg-sky-soft py-1 pr-1 pl-2.5 text-xs font-semibold text-brand">
                {m}
                <button
                  type="button"
                  onClick={() => maj('paiement', { motifs: p.paiement.motifs.filter((x) => x !== m) })}
                  className="rounded-full p-0.5 hover:bg-white"
                  aria-label={`Retirer le motif ${m}`}
                >
                  <X className="size-3" />
                </button>
              </span>
            ))}
          </div>
          <form onSubmit={ajouterMotif} className="mt-2 flex gap-2">
            <input
              value={nouveauMotif}
              onChange={(e) => setNouveauMotif(e.target.value)}
              placeholder="Nouveau motif…"
              className="h-10 min-w-0 flex-1 rounded-lg border border-line px-2.5 focus:border-brand focus:outline-none md:text-sm"
            />
            <button type="submit" aria-label="Ajouter le motif" className="h-10 rounded-lg bg-brand-soft px-3 text-sm font-semibold text-brand hover:bg-sky-soft">Ajouter</button>
          </form>
        </section>

        {/* WhatsApp */}
        <section className={carte}>
          <Entete
            titre="WhatsApp"
            sousTitre="Messages proposés au client à chaque action"
            badge={<span className="rounded-full bg-success-soft px-2.5 py-1 text-xs font-semibold text-success">● Liens wa.me</span>}
          />
          {[
            ['reception', 'Colis reçu en Chine'],
            ['statut', 'Changement d’étape'],
            ['valide', 'Paiement validé'],
            ['refuse', 'Paiement refusé + motif'],
            ['relance', 'Relance solde impayé'],
          ].map(([cle, label]) => (
            <div key={cle} className="flex items-center justify-between gap-3 border-b border-dashed border-line py-2.5 last:border-0">
              <span className="text-sm text-ink">{label}</span>
              <Interrupteur actif={p.whatsapp[cle]} onChange={(v) => maj('whatsapp', { [cle]: v })} label={label} />
            </div>
          ))}
          <p className="mt-3 text-xs text-muted">
            Version 1 : un interrupteur activé coche d’office « Prévenir le client » ; l’admin envoie le message pré-rédigé depuis WhatsApp.
          </p>
        </section>

        {/* Comptes administrateurs */}
        <section className={`${carte} md:col-span-2 xl:col-span-3`}>
          <Entete
            titre="Comptes administrateurs"
            sousTitre="Chaque action est enregistrée au nom de l’admin et de son agence"
            badge={
              <button type="button" onClick={() => setModal({ type: 'admin' })} aria-label="Ajouter un administrateur" className="inline-flex h-11 items-center gap-1 rounded-lg bg-brand-soft px-3 text-sm font-semibold text-brand hover:bg-sky-soft">
                <Plus className="size-3.5" /> Ajouter
              </button>
            }
          />
          <ul className="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
            {p.admins.map((a, i) => (
              <li key={a.id} className={`flex items-center gap-3 rounded-xl border border-line p-3 ${a.actif ? '' : 'opacity-60'}`}>
                <div className="min-w-0 flex-1">
                  <p className="truncate text-sm font-bold text-ink">
                    {a.nom} {a.id === utilisateur.id && <span className="font-normal text-muted">(vous)</span>}
                  </p>
                  <p className="truncate text-xs text-muted">{a.email}</p>
                  <p className="text-xs font-semibold text-brand">
                    {a.agence}
                    {a.superAdmin && <span className="ml-1.5 rounded-full bg-accent-soft px-1.5 py-0.5 text-[10px] text-accent-dark">Super admin</span>}
                  </p>
                </div>
                {a.id !== utilisateur.id && (
                  <button
                    type="button"
                    onClick={() => setModal({ type: 'gerer', id: a.id })}
                    className="h-11 rounded-lg bg-brand-soft px-4 text-sm font-semibold text-brand hover:bg-sky-soft"
                  >
                    Gérer
                  </button>
                )}
                {a.id !== utilisateur.id && (
                  <Interrupteur
                    actif={a.actif}
                    label={`Compte de ${a.nom} actif`}
                    onChange={(v) => majListe('admins', p.admins.map((x, j) => (j === i ? { ...x, actif: v } : x)))}
                  />
                )}
              </li>
            ))}
          </ul>
        </section>
      </div>

      {/* Bouton d'enregistrement fixé en bas (téléphone / tablette) */}
      <BarreActionMobile>
        <button
          type="button"
          onClick={enregistrer}
          disabled={!modifie || envoi}
          className="h-12 w-full rounded-xl bg-brand text-sm font-semibold text-white disabled:opacity-40"
        >
          {envoi ? 'Enregistrement…' : modifie ? 'Enregistrer les modifications' : 'Aucune modification'}
        </button>
      </BarreActionMobile>

      {modal?.type === 'agence' && (
        <ModalAgence
          agence={modal.index != null ? p.agences[modal.index] : null}
          onFermer={() => setModal(null)}
          onEnregistrer={(a) => {
            majListe('agences', modal.index != null ? p.agences.map((x, j) => (j === modal.index ? a : x)) : [...p.agences, a])
            setModal(null)
          }}
        />
      )}
      {modal?.type === 'adresse' && (
        <ModalAdresse
          mode={modal.mode}
          adresse={p.adresses[modal.mode]}
          onFermer={() => setModal(null)}
          onEnregistrer={(a) => {
            maj('adresses', { [modal.mode]: a })
            setModal(null)
          }}
        />
      )}
      {modal?.type === 'gerer' && (
        <ModalGererAdmin
          admin={enregistre.admins.find((a) => a.id === modal.id)}
          onFermer={() => setModal(null)}
          onRole={(superAdmin) => {
            // Déjà enregistré côté serveur : mis à jour dans les deux états
            const changer = (x) => ({ ...x, admins: x.admins.map((a) => (a.id === modal.id ? { ...a, superAdmin } : a)) })
            setP(changer)
            setEnregistre(changer)
            setConfirmation(`Rôle mis à jour : ${enregistre.admins.find((a) => a.id === modal.id).nom} est ${superAdmin ? 'super admin' : 'admin'}.`)
            setModal(null)
            window.scrollTo({ top: 0, behavior: 'smooth' })
          }}
          onLien={(r) => {
            setConfirmation(r.type === 'INVITATION' ? `Nouvelle invitation envoyée à ${r.email}.` : `Lien pour choisir un nouveau mot de passe envoyé à ${r.email}.`)
            setModal(null)
            window.scrollTo({ top: 0, behavior: 'smooth' })
          }}
        />
      )}
      {modal?.type === 'admin' && (
        <ModalAdmin
          agences={agencesActives}
          onFermer={() => setModal(null)}
          onCree={(admin) => {
            // Déjà enregistré côté serveur : ajouté aussi à l'état « enregistré » pour ne pas compter comme modification en attente
            setP((x) => ({ ...x, admins: [...x.admins, admin] }))
            setEnregistre((x) => ({ ...x, admins: [...x.admins, admin] }))
            setConfirmation(`${admin.nom} a été créé. Une invitation a été envoyée à ${admin.email}.`)
            setModal(null)
            window.scrollTo({ top: 0, behavior: 'smooth' })
          }}
        />
      )}
    </div>
  )
}
