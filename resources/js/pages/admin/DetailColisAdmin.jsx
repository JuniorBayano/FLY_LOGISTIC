import { useState } from 'react'
import { Link, useParams } from '../../navigation'
import {
  ArrowLeft, BadgeCheck, Bell, CheckCircle2, CircleDollarSign, MapPin, MessageCircle, PackageCheck, PackagePlus,
  PackageSearch, PencilLine, Phone, Truck, UserRound, XCircle,
} from 'lucide-react'
import { FretBadge, PaiementBadge, SpecialBadge, StatutBadge } from '../../components/Badges'
import { AlerteErreur, SelectField, TextField, TextareaField } from '../../components/Fields'
import Modal from '../../components/Modal'
import { envoyer } from '../../api/client'
import { useDetailColisAdmin, versColisAdmin } from '../../api/colis'
import { useAuth } from '../../auth/contexte'
import BoutonsFacture from '../../components/BoutonsFacture'
import Chargement from '../../components/Chargement'
import { useConfiguration } from '../../configuration/contexte'
import { formatDateHeure, formatFCFA, formatNombre, formatQuantite, formatTelephone, libelleUnite } from '../../utils/format'
import { ETAPES, indexEtape } from '../../utils/statuts'
import { calculerFret, calculerSpecial } from '../../utils/tarif'
import { lienWhatsApp, messageRelance, messageStatut, ongletWhatsAppEnAttente } from '../../utils/whatsapp'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'
const titreCarte = 'text-[11px] font-bold tracking-wider text-muted uppercase'

const joursDepuis = (iso) => Math.floor((Date.now() - new Date(iso).getTime()) / 86400000)

/* ---------- Historique : chaque action avec son auteur, son agence et sa date ---------- */
const ACTIONS = {
  CREATION: { icon: PackagePlus, cls: 'bg-brand text-white', texte: () => 'Expédition créée' },
  ETAPE: { icon: Truck, cls: 'bg-brand text-white', texte: (h) => `Étape : ${ETAPES[indexEtape(h.statut)].label}` },
  PREUVE: { icon: CircleDollarSign, cls: 'bg-accent text-white', texte: () => 'Preuve de paiement envoyée' },
  PAIEMENT_VALIDE: { icon: BadgeCheck, cls: 'bg-success text-white', texte: () => 'Paiement validé' },
  PAIEMENT_REFUSE: { icon: XCircle, cls: 'bg-danger text-white', texte: () => 'Preuve refusée' },
  RELANCE: { icon: Bell, cls: 'bg-sky text-white', texte: () => 'Relance de paiement' },
  RETRAIT: { icon: PackageCheck, cls: 'bg-success text-white', texte: () => 'Colis remis au client' },
  CORRECTION: { icon: PencilLine, cls: 'bg-violet text-white', texte: () => 'Colis corrigé' },
}

function Historique({ historique }) {
  // Le plus récent en haut
  const entrees = [...historique].sort((a, b) => new Date(b.date) - new Date(a.date))
  return (
    <section className={carte}>
      <h2 className={titreCarte}>Historique des actions</h2>
      <ol className="mt-4">
        {entrees.map((h, i) => {
          const a = ACTIONS[h.type]
          return (
            <li key={`${h.date}-${i}`} className="relative flex gap-3 pb-5 last:pb-0">
              {i < entrees.length - 1 && <span className="absolute top-8 bottom-0 left-[15px] w-0.5 bg-line" />}
              <span className={`relative z-10 flex size-8 shrink-0 items-center justify-center rounded-full ${a.cls}`}>
                <a.icon className="size-4" />
              </span>
              <div className="min-w-0 flex-1 pt-0.5">
                <p className="font-semibold text-ink">{a.texte(h)}</p>
                {(h.lieu || h.note) && <p className="text-sm text-ink/80">{h.lieu ?? h.note}</p>}
                {h.motif && (
                  <p className={`text-sm ${h.type === 'CORRECTION' ? 'text-violet' : 'text-danger'}`}>
                    {h.type === 'CORRECTION' ? 'Motif' : 'Retour en arrière · motif'} : {h.motif}
                  </p>
                )}
                <p className="mt-0.5 text-xs text-muted">
                  {formatDateHeure(h.date)} ·{' '}
                  {h.par === 'CLIENT' ? (
                    <span className="font-semibold">par le client</span>
                  ) : (
                    <>par <span className="font-semibold text-ink">{h.par.nom}</span> ({h.par.agence})</>
                  )}
                  {h.whatsapp && <span className="ml-1.5 inline-flex items-center gap-0.5 text-success"><MessageCircle className="size-3" /> client prévenu</span>}
                </p>
              </div>
            </li>
          )
        })}
      </ol>
    </section>
  )
}

/* ---------- Mise à jour : étape + position, avec message WhatsApp ---------- */
function MiseAJour({ colis, onEnregistrer, envoi, erreur }) {
  const { utilisateur } = useAuth()
  const [statut, setStatut] = useState(colis.statut)
  const [lieu, setLieu] = useState(colis.position ?? '')
  const [arrivee, setArrivee] = useState(colis.arriveeEstimee?.slice(0, 10) ?? '')
  const [prevenir, setPrevenir] = useState(true)
  const [motif, setMotif] = useState('')

  const retire = colis.statut === 'RETIRE'
  const change = !retire && (statut !== colis.statut || lieu !== (colis.position ?? '') || arrivee !== (colis.arriveeEstimee?.slice(0, 10) ?? ''))
  // Revenir à une étape précédente remet le stockage à zéro : super admin seulement, avec un motif
  const recul = indexEtape(statut) < indexEtape(colis.statut)
  const motifOk = !recul || motif.trim().length >= 5

  const enregistrer = (e) => {
    e.preventDefault()
    onEnregistrer({ statut, lieu, arrivee, prevenir, motif: recul ? motif.trim() : null })
  }

  return (
    <form onSubmit={enregistrer} className={`${carte} space-y-4`}>
      <h2 className={titreCarte}>Mettre à jour le colis</h2>

      <div>
        <p className="mb-1.5 text-sm font-semibold">Étape</p>
        <div className="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-5">
          {ETAPES.map((e) => (
            <button
              key={e.key}
              type="button"
              aria-pressed={statut === e.key}
              // « Retiré » se fait depuis la remise au guichet (paiement et pièce d'identité vérifiés)
              disabled={retire || e.key === 'RETIRE' || (!utilisateur.superAdmin && indexEtape(e.key) < indexEtape(colis.statut))}
              title={
                e.key === 'RETIRE'
                  ? 'Se fait depuis « Remise au guichet »'
                  : indexEtape(e.key) < indexEtape(colis.statut)
                    ? 'Retour en arrière : réservé au super admin'
                    : undefined
              }
              onClick={() => {
                setStatut(e.key)
                if (e.key !== colis.statut) setLieu('') // le serveur proposera la position de cette étape
                if (indexEtape(e.key) < indexEtape(colis.statut)) setPrevenir(false) // une correction n'est pas une nouvelle à annoncer
              }}
              className={`rounded-xl border-2 px-2 py-2.5 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50 ${
                statut === e.key ? 'border-brand bg-brand-soft text-brand' : 'border-line text-ink hover:bg-page'
              }`}
            >
              {e.label}
            </button>
          ))}
        </div>
        {retire && <p className="mt-2 text-xs text-muted">Ce colis a été remis au client : il ne peut plus changer d’étape.</p>}
        {!retire && !utilisateur.superAdmin && indexEtape(colis.statut) > 0 && (
          <p className="mt-2 text-xs text-muted">Revenir à une étape précédente est réservé au super admin.</p>
        )}
      </div>

      {recul && (
        <div className="space-y-3 rounded-xl border border-danger/20 bg-danger-soft p-3">
          <p className="text-sm text-danger">
            <b>Retour en arrière.</b>{colis.statut === 'PRET_RETRAIT' && ' Le compte des jours de stockage repartira de zéro.'} Le motif sera visible dans l’historique et le journal.
          </p>
          <TextField label="Motif (obligatoire)" placeholder="Ex. colis marqué prêt par erreur" value={motif} onChange={(e) => setMotif(e.target.value)} />
        </div>
      )}

      <div className="grid gap-4 sm:grid-cols-2">
        <TextField
          label="Position actuelle"
          placeholder="Vide = position proposée automatiquement"
          value={lieu}
          onChange={(e) => setLieu(e.target.value)}
        />
        <TextField label="Arrivée estimée (facultatif)" type="date" value={arrivee} onChange={(e) => setArrivee(e.target.value)} />
      </div>

      <label className="flex cursor-pointer items-start gap-3 rounded-xl bg-success-soft/60 p-3">
        <input type="checkbox" checked={prevenir} onChange={(e) => setPrevenir(e.target.checked)} className="mt-0.5 size-5 shrink-0 accent-[var(--color-success)]" />
        <span className="text-sm">
          <span className="font-semibold text-success">Prévenir le client sur WhatsApp</span>
          <span className="block text-xs text-muted">WhatsApp s’ouvrira avec le message déjà rédigé.</span>
        </span>
      </label>

      <div className="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p className="text-xs text-muted">
          Enregistré au nom de <b className="text-ink">{utilisateur.nom}</b> ({utilisateur.agence})
        </p>
        <button
          type="submit"
          disabled={!change || !motifOk || envoi}
          className="h-11 rounded-xl bg-brand px-5 text-sm font-semibold text-white hover:bg-brand-dark disabled:cursor-not-allowed disabled:opacity-50"
        >
          {envoi ? 'Enregistrement…' : 'Enregistrer'}
        </button>
      </div>
      <AlerteErreur>{erreur}</AlerteErreur>
    </form>
  )
}

/* ---------- Correction d'une erreur de saisie (super admin) ---------- */
const UNITES = { AERIEN: ['KG', 'PIECE'], MARITIME: ['M3'] }

function ModalCorrection({ colis, onFermer, onCorrige }) {
  const { AGENCES, TARIFS } = useConfiguration()
  const [f, setF] = useState({
    description: colis.description,
    contenu: colis.contenu ?? '',
    cartons: String(colis.cartons),
    quantite: String(colis.quantite),
    unite: colis.unite,
    prixUnitaire: String(colis.tarifApplique),
    valeurDeclaree: colis.valeurDeclaree ? String(colis.valeurDeclaree) : '',
    agence: colis.agence,
    motif: '',
  })
  const [erreurs, setErreurs] = useState({})
  const [erreur, setErreur] = useState('')
  const [envoi, setEnvoi] = useState(false)
  const maj = (champ) => (e) => setF((x) => ({ ...x, [champ]: e.target.value }))

  // Estimation : le serveur recalcule (tarif appliqué à la création pour un colis ordinaire)
  const quantiteChange = Number(f.quantite.replace(',', '.')) !== colis.quantite
  const calcul = colis.special
    ? calculerSpecial(f.quantite, f.prixUnitaire)
    : quantiteChange ? calculerFret(colis.fret, f.quantite, { ...TARIFS, [colis.fret]: colis.tarifApplique }) : null
  const nouveauMontant = calcul && calcul.total !== colis.montant ? calcul.total : null
  const montantBloque = nouveauMontant !== null && (colis.paiement === 'PAYE' || colis.paiement === 'PREUVE_ENVOYEE')

  const enregistrer = async (e) => {
    e.preventDefault()
    setEnvoi(true)
    setErreur('')
    setErreurs({})
    try {
      const maj = versColisAdmin(
        await envoyer(
          `/admin/colis/${colis.code}`,
          {
            description: f.description.trim(),
            cartons: Number(f.cartons),
            quantite: f.quantite.replace(',', '.'),
            valeurDeclaree: f.valeurDeclaree === '' ? null : Number(f.valeurDeclaree),
            agenceId: AGENCES[f.agence]?.id,
            ...(colis.special && { contenu: f.contenu.trim(), unite: f.unite, prixUnitaire: Number(f.prixUnitaire) }),
            motif: f.motif.trim(),
          },
          'patch',
        ),
      )
      onCorrige(maj)
    } catch (err) {
      setErreurs(err.champs)
      setErreur(err.message)
    } finally {
      setEnvoi(false)
    }
  }

  const libelleQuantite = f.unite === 'PIECE' ? 'Nombre de pièces' : colis.fret === 'AERIEN' ? 'Poids (kg)' : 'Volume (m³)'

  return (
    <Modal
      ouvert
      onFermer={onFermer}
      titre={`Corriger ${colis.code}`}
      pied={
        <button
          type="submit"
          form="correction-colis"
          disabled={envoi || f.motif.trim().length < 5 || montantBloque}
          className="h-12 w-full rounded-xl bg-brand text-sm font-semibold text-white hover:bg-brand-dark disabled:cursor-not-allowed disabled:opacity-50"
        >
          {envoi ? 'Enregistrement…' : 'Enregistrer la correction'}
        </button>
      }
    >
      <form id="correction-colis" onSubmit={enregistrer} className="space-y-4">
        <p className="text-sm text-muted">
          Pour une erreur de saisie. Le client, le mode d’envoi et le type de colis ne changent pas. La correction et son motif sont gardés dans l’historique.
        </p>
        <TextField label="Description" value={f.description} onChange={maj('description')} error={erreurs.description} />
        {colis.special && <TextField label="Contenu (colis spécial)" value={f.contenu} onChange={maj('contenu')} error={erreurs.contenu} />}
        {colis.special && UNITES[colis.fret].length > 1 && (
          <div>
            <p className="mb-1.5 text-sm font-semibold">Prix fixé</p>
            <div className="grid grid-cols-2 gap-2">
              {UNITES[colis.fret].map((u) => (
                <button
                  key={u}
                  type="button"
                  aria-pressed={f.unite === u}
                  onClick={() => setF((x) => ({ ...x, unite: u }))}
                  className={`h-12 rounded-xl border-2 text-sm font-semibold ${f.unite === u ? 'border-brand bg-brand-soft text-brand' : 'border-line text-ink'}`}
                >
                  par {libelleUnite(u)}
                </button>
              ))}
            </div>
          </div>
        )}
        <div className="grid grid-cols-2 gap-3">
          <TextField label={libelleQuantite} inputMode="decimal" value={f.quantite} onChange={maj('quantite')} error={erreurs.quantite} />
          <TextField label="Cartons" inputMode="numeric" value={f.cartons} onChange={maj('cartons')} error={erreurs.cartons} />
        </div>
        {colis.special && (
          <TextField label={`Prix par ${libelleUnite(f.unite)} (FCFA)`} inputMode="numeric" value={f.prixUnitaire} onChange={maj('prixUnitaire')} error={erreurs.prixUnitaire} />
        )}
        <TextField label="Valeur déclarée (facultatif)" inputMode="numeric" value={f.valeurDeclaree} onChange={maj('valeurDeclaree')} error={erreurs.valeurDeclaree} />
        <SelectField label="Agence de retrait" value={f.agence} onChange={maj('agence')} error={erreurs.agenceId} disabled={colis.statut === 'PRET_RETRAIT'}>
          {Object.keys(AGENCES).map((a) => <option key={a}>{a}</option>)}
        </SelectField>

        {nouveauMontant !== null && (
          <p className={`rounded-xl p-3 text-sm ${montantBloque ? 'bg-danger-soft text-danger' : 'bg-sky-soft/60 text-brand'}`}>
            {montantBloque
              ? colis.paiement === 'PAYE'
                ? 'Ce colis est déjà payé : son montant ne peut plus changer.'
                : 'Une preuve de paiement attend d’être vérifiée : traitez-la avant de changer le montant.'
              : <>Nouveau montant : <b>{formatFCFA(nouveauMontant)}</b> (au lieu de {formatFCFA(colis.montant)})</>}
          </p>
        )}

        <TextareaField label="Motif de la correction (obligatoire)" rows={2} placeholder="Ex. poids mal saisi à la réception" value={f.motif} onChange={maj('motif')} error={erreurs.motif} />
        <AlerteErreur>{erreur}</AlerteErreur>
      </form>
    </Modal>
  )
}

/* ---------- Colonne de droite ---------- */
function Client({ colis }) {
  return (
    <section className={carte}>
      <h2 className={titreCarte}>Client</h2>
      <div className="mt-3 flex items-center gap-3">
        <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-soft text-brand">
          <UserRound className="size-5" />
        </span>
        <div className="min-w-0">
          <p className="truncate font-bold text-ink">{colis.client.nom}</p>
          <p className="text-sm text-muted">
            +237 {formatTelephone(colis.client.phone)}
            {colis.codeClient && <> · <span className="font-mono">{colis.codeClient}</span></>}
          </p>
        </div>
      </div>
      <div className="mt-4 grid grid-cols-2 gap-2">
        <a href={`tel:+237${colis.client.phone}`} className="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-brand-soft text-sm font-semibold text-brand hover:bg-sky-soft">
          <Phone className="size-4" /> Appeler
        </a>
        <a
          href={lienWhatsApp(colis.client.phone, `Bonjour ${colis.client.nom.split(' ')[0]}, au sujet de votre colis ${colis.code} : `)}
          target="_blank"
          rel="noreferrer"
          className="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-success text-sm font-semibold text-white hover:opacity-90"
        >
          <MessageCircle className="size-4" /> WhatsApp
        </a>
      </div>
    </section>
  )
}

function Paiement({ colis }) {
  const brut = colis.quantiteFacturee * colis.tarifApplique
  return (
    <section className={carte}>
      <div className="flex items-center justify-between gap-3">
        <h2 className={titreCarte}>Paiement</h2>
        <PaiementBadge statut={colis.paiement} />
      </div>
      <p className="mt-2 text-2xl font-extrabold text-ink">{formatFCFA(colis.montant)}</p>
      <p className="mt-0.5 text-xs text-muted">
        {formatQuantite(colis.quantiteFacturee, colis.fret, colis.unite)}{colis.quantiteFacturee > colis.quantite ? ' (minimum)' : ''} × {formatNombre(colis.tarifApplique)} FCFA{colis.special ? ` / ${libelleUnite(colis.unite)} (prix spécial)` : ''} = {formatNombre(Math.round(brut))} · arrondi à la centaine supérieure
      </p>
      {colis.paiement === 'PREUVE_ENVOYEE' && (
        <Link to={`/admin/paiements?colis=${colis.code}`} className="mt-4 flex h-11 items-center justify-center rounded-xl bg-accent text-sm font-semibold text-white hover:bg-accent-dark">
          Vérifier la preuve
        </Link>
      )}
      {(colis.paiement === 'A_PAYER' || colis.paiement === 'REFUSE') && (
        <a
          href={lienWhatsApp(colis.client.phone, messageRelance(colis))}
          target="_blank"
          rel="noreferrer"
          className="mt-4 flex h-11 items-center justify-center gap-1.5 rounded-xl bg-brand-soft text-sm font-semibold text-brand hover:bg-sky-soft"
        >
          <MessageCircle className="size-4" /> Relancer sur WhatsApp
        </a>
      )}
      <BoutonsFacture
        espace="admin"
        code={colis.code}
        texte={`Bonjour ${colis.client.nom.split(' ')[0]}, voici la facture de votre colis ${colis.code} (${formatFCFA(colis.montant)}). — Fly Logistics`}
        className="mt-3"
      />
    </section>
  )
}

function Marchandise({ colis, onCorriger }) {
  const { ADRESSES_CHINE, TARIFS } = useConfiguration()
  const jours = colis.statut === 'PRET_RETRAIT' && colis.pretDepuis ? joursDepuis(colis.pretDepuis) : null
  const payants = jours != null ? Math.max(0, jours - TARIFS.joursGratuits) : 0
  const lignes = [
    ['Mode', colis.fret === 'AERIEN' ? 'Fret aérien' : 'Fret maritime'],
    [colis.unite === 'PIECE' ? 'Pièces' : colis.fret === 'AERIEN' ? 'Poids' : 'Volume', formatQuantite(colis.quantite, colis.fret, colis.unite)],
    colis.special && ['Colis spécial', colis.contenu],
    ['Cartons', colis.cartons],
    ['Valeur déclarée', colis.valeurDeclaree ? formatFCFA(colis.valeurDeclaree) : '—'],
    ['Réception en Chine', colis.depart ?? ADRESSES_CHINE[colis.fret].ville],
    ['Agence de retrait', colis.agence],
    colis.emplacement && ['Emplacement', colis.emplacement],
    jours != null && ['À l’agence depuis', `${jours} jour${jours > 1 ? 's' : ''}`],
    payants > 0 && ['Frais de stockage', <span key="s" className="text-danger">{formatFCFA(payants * TARIFS.stockageParJour)}</span>],
    colis.annonce && ['Annonce liée', colis.annonce],
  ].filter(Boolean)
  return (
    <section className={carte}>
      <div className="flex items-center justify-between gap-3">
        <h2 className={titreCarte}>Marchandise & retrait</h2>
        {onCorriger && (
          <button type="button" onClick={onCorriger} className="-my-2 inline-flex h-11 items-center gap-1.5 rounded-xl px-3 text-sm font-semibold text-brand hover:bg-brand-soft">
            <PencilLine className="size-4" /> Corriger
          </button>
        )}
      </div>
      <dl className="mt-2">
        {lignes.map(([label, valeur]) => (
          <div key={label} className="flex justify-between gap-3 border-b border-line py-2 text-sm last:border-0">
            <dt className="text-muted">{label}</dt>
            <dd className="text-right font-semibold">{valeur}</dd>
          </div>
        ))}
      </dl>
    </section>
  )
}

export default function DetailColisAdmin() {
  const { code } = useParams()
  const { utilisateur } = useAuth()
  const { donnees: colis, erreur, introuvable, setDonnees: setColis } = useDetailColisAdmin(code)
  const [confirmation, setConfirmation] = useState(null)
  const [envoi, setEnvoi] = useState(false)
  const [erreurMaj, setErreurMaj] = useState('')
  const [correction, setCorrection] = useState(false)

  if (!colis && !introuvable) return <Chargement erreur={erreur} />
  if (!colis) {
    return (
      <div className="flex flex-col items-center py-16 text-center">
        <PackageSearch className="size-10 text-muted" />
        <h1 className="mt-3 text-xl font-bold text-ink">Colis introuvable</h1>
        <p className="mt-1 text-sm text-muted">Aucun colis ne porte le numéro <span className="font-mono font-semibold">{code}</span>.</p>
        <Link to="/admin" className="mt-6 inline-flex h-11 items-center rounded-xl bg-brand px-5 text-sm font-semibold text-white">Retour aux expéditions</Link>
      </div>
    )
  }

  const enregistrer = async ({ statut, lieu, arrivee, prevenir, motif }) => {
    const whatsapp = ongletWhatsAppEnAttente(prevenir)
    setEnvoi(true)
    setErreurMaj('')
    try {
      // Le serveur enregistre l'étape (auteur, agence, date) et renvoie le colis avec son historique à jour
      const maj = versColisAdmin(
        await envoyer(
          `/admin/colis/${colis.code}/etape`,
          { statut, lieu: lieu.trim() || null, arriveeEstimee: arrivee || null, whatsapp: prevenir, motif },
          'patch',
        ),
      )
      setColis(maj)
      setConfirmation(`${ETAPES[indexEtape(maj.statut)].label}${maj.position ? ` · ${maj.position}` : ''}`)
      const message = messageStatut(maj, maj.statut).replace('\nSuivi', `${maj.position ? `\nPosition : ${maj.position}` : ''}\nSuivi`)
      whatsapp.envoyer(maj.client.phone, message)
    } catch (e) {
      whatsapp.annuler()
      setErreurMaj(e.message)
    } finally {
      setEnvoi(false)
    }
  }

  return (
    <>
      <Link to="/admin" className="inline-flex h-11 items-center gap-1.5 text-sm font-semibold text-brand hover:underline">
        <ArrowLeft className="size-4" /> Colis & Expéditions
      </Link>

      {/* En-tête */}
      <header className="mt-3 flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
          <div className="flex flex-wrap items-center gap-2">
            <h1 className="font-mono text-xl font-bold text-brand md:text-2xl">{colis.code}</h1>
            <FretBadge fret={colis.fret} />
            {colis.special && <SpecialBadge contenu={colis.contenu} />}
          </div>
          <p className="mt-1 text-ink">{colis.description}</p>
          {colis.special && <p className="mt-0.5 text-sm text-violet">Contenu : <b>{colis.contenu}</b></p>}
          <div className="mt-2 flex flex-wrap items-center gap-2">
            <StatutBadge statut={colis.statut} />
            <PaiementBadge statut={colis.paiement} montant={colis.montant} />
            {colis.position && (
              <span className="inline-flex items-center gap-1 text-xs text-muted">
                <MapPin className="size-3.5" /> {colis.position}
              </span>
            )}
          </div>
        </div>
        <a
          href={lienWhatsApp(colis.client.phone, messageStatut(colis, colis.statut))}
          target="_blank"
          rel="noreferrer"
          className="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-success px-4 text-sm font-semibold text-white hover:opacity-90"
        >
          <MessageCircle className="size-4" /> Prévenir sur WhatsApp
        </a>
      </header>

      {confirmation && (
        <div className="mt-4 flex items-start gap-3 rounded-xl border border-success-soft bg-success-soft/60 p-3 text-sm text-success">
          <CheckCircle2 className="mt-0.5 size-5 shrink-0" />
          <p>Colis mis à jour : <b>{confirmation}</b> · par {utilisateur.nom} ({utilisateur.agence})</p>
        </div>
      )}

      <div className="mt-5 grid gap-4 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start lg:gap-6">
        <div className="space-y-4">
          {/* key : réinitialise le formulaire après chaque enregistrement */}
          <MiseAJour key={colis.historique.length} colis={colis} onEnregistrer={enregistrer} envoi={envoi} erreur={erreurMaj} />
          <Historique historique={colis.historique} />
        </div>
        <aside className="space-y-4">
          <Client colis={colis} />
          <Paiement colis={colis} />
          <Marchandise colis={colis} onCorriger={utilisateur.superAdmin && colis.statut !== 'RETIRE' ? () => setCorrection(true) : null} />
        </aside>
      </div>

      {correction && (
        <ModalCorrection
          colis={colis}
          onFermer={() => setCorrection(false)}
          onCorrige={(maj) => {
            setColis(maj)
            setCorrection(false)
            setConfirmation(`corrigé${maj.montant !== colis.montant ? ` · nouveau montant ${formatFCFA(maj.montant)}` : ''}`)
          }}
        />
      )}
    </>
  )
}
