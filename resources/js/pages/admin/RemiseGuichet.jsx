import { useMemo, useState } from 'react'
import { usePage } from '@inertiajs/react'
import { Link, useSearchParams } from '../../navigation'
import { ArrowLeft, BellRing, Check, CheckCircle2, Info, MessageCircle, OctagonAlert, PackageCheck, Search, X } from 'lucide-react'
import { FretBadge, SpecialBadge } from '../../components/Badges'
import { AlerteErreur, PhoneField, SelectField, TextareaField, TextField } from '../../components/Fields'
import Modal from '../../components/Modal'
import PhotosField from '../../components/PhotosField'
import { envoyer } from '../../api/client'
import { useAuth } from '../../auth/contexte'
import BarreActionMobile from '../../components/admin/BarreActionMobile'
import { useConfiguration } from '../../configuration/contexte'
import { formatDate, formatDateHeure, formatFCFA, formatNombre, formatQuantite, formatTelephone } from '../../utils/format'
import { lienWhatsApp, messageRappelStockage, messageRelance, messageStatut, ongletWhatsAppEnAttente } from '../../utils/whatsapp'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'
const titre = 'text-[11px] font-bold tracking-wider text-muted uppercase'

const joursDepuis = (iso) => Math.floor((Date.now() - new Date(iso).getTime()) / 86400000)

/** Frais de stockage dus au guichet (jours au-delà de la période gratuite) */
function stockage(c, TARIFS) {
  if (!c.pretDepuis) return { jours: 0, montant: 0, gratuitJusquau: null }
  const jours = Math.max(0, joursDepuis(c.pretDepuis) - TARIFS.joursGratuits)
  const fin = new Date(new Date(c.pretDepuis).getTime() + TARIFS.joursGratuits * 86400000)
  return { jours, montant: jours * TARIFS.stockageParJour, gratuitJusquau: fin.toISOString() }
}

/** Rappels arrivés à échéance et pas encore faits */
const rappelsAFaire = (colis) => (colis.rappels ?? []).filter((r) => !r.fait)

function BadgeListe({ colis }) {
  const { TARIFS } = useConfiguration()
  const s = stockage(colis, TARIFS)
  const aFaire = rappelsAFaire(colis)
  if (aFaire.length)
    return (
      <span className="inline-flex items-center gap-1 rounded-full bg-accent-soft px-2.5 py-1 text-xs font-semibold whitespace-nowrap text-accent-dark">
        <BellRing className="size-3" /> Rappel J{aFaire.at(-1).jour}
      </span>
    )
  if (colis.paiement !== 'PAYE') return <span className="rounded-full bg-accent-soft px-2.5 py-1 text-xs font-semibold text-accent-dark">À régler</span>
  if (s.montant) return <span className="rounded-full bg-danger-soft px-2.5 py-1 text-xs font-semibold text-danger">Stockage {formatNombre(s.montant)}</span>
  return <span className="rounded-full bg-success-soft px-2.5 py-1 text-xs font-semibold text-success">Payé</span>
}

/* ---------- Une ligne de vérification ---------- */
function Ligne({ etat, label, children }) {
  // etat : 'ok' (vérifié automatiquement) | 'bloque' | une case à cocher (élément React)
  return (
    <li className="flex items-start gap-3 border-b border-dashed border-line py-3 last:border-0">
      <span className="mt-0.5 shrink-0">
        {etat === 'ok' && <span className="flex size-5 items-center justify-center rounded-md bg-brand text-white"><Check className="size-3.5" strokeWidth={3} /></span>}
        {etat === 'bloque' && <span className="flex size-5 items-center justify-center rounded-md bg-danger text-xs font-bold text-white">!</span>}
        {typeof etat === 'object' && etat}
      </span>
      <div className="min-w-0 flex-1 sm:flex sm:items-start sm:justify-between sm:gap-4">
        <span className="block text-sm text-muted sm:w-40 sm:shrink-0">{label}</span>
        <div className="mt-0.5 text-sm sm:mt-0 sm:flex-1">{children}</div>
      </div>
    </li>
  )
}

function Case({ coche, onChange, label }) {
  // La case fait 22 px, mais toute la zone de 46 px autour répond au doigt
  return (
    <label className="-m-3 flex cursor-pointer p-3">
      <input
        type="checkbox"
        aria-label={label}
        checked={coche}
        onChange={(e) => onChange(e.target.checked)}
        className="size-[22px] cursor-pointer rounded accent-[var(--color-brand)]"
      />
    </label>
  )
}

/* ---------- Ouverture d'un litige au guichet (photo obligatoire) ---------- */
const TYPES_GUICHET = [
  ['ENDOMMAGE', 'Colis endommagé'],
  ['MANQUANT', 'Article manquant'],
  ['MAUVAIS', 'Mauvais article'],
  ['CARTONS', 'Nombre de cartons incorrect'],
  ['AUTRE', 'Autre'],
]

function ModalLitige({ ouvert, colis, onFermer, onOuvrir }) {
  const [type, setType] = useState('ENDOMMAGE')
  const [description, setDescription] = useState('')
  const [photos, setPhotos] = useState([])
  const [erreurs, setErreurs] = useState({})
  const [envoi, setEnvoi] = useState(false)

  const valider = async () => {
    const next = {}
    if (description.trim().length < 5) next.description = 'Décrivez le problème constaté.'
    if (!photos.length) next.photos = 'Une photo est obligatoire.'
    setErreurs(next)
    if (Object.keys(next).length) return
    // Le serveur crée le litige (photos, auteur, agence) : il apparaît dans l'écran « Litiges »
    setEnvoi(true)
    try {
      const litige = await envoyer(`/admin/colis/${encodeURIComponent(colis.code)}/litiges`, {
        type,
        description: description.trim(),
        photos: photos.map((p) => p.fichier),
      })
      onOuvrir({ type: litige.motif, description: litige.description, code: litige.id })
    } catch (err) {
      const parChamp = {}
      for (const [champ, message] of Object.entries(err.champs)) parChamp[champ.startsWith('photos') ? 'photos' : champ] ??= message
      setErreurs(Object.keys(parChamp).length ? parChamp : { description: err.message })
    } finally {
      setEnvoi(false)
    }
  }

  return (
    <Modal
      ouvert={ouvert}
      onFermer={onFermer}
      titre={`Ouvrir un litige · ${colis.code}`}
      pied={
        <div className="grid grid-cols-2 gap-2">
          <button type="button" onClick={onFermer} className="h-11 rounded-xl bg-brand-soft text-sm font-semibold text-brand">Annuler</button>
          <button type="button" onClick={valider} disabled={envoi} className="h-11 rounded-xl bg-danger text-sm font-semibold text-white hover:opacity-90 disabled:opacity-60">
            {envoi ? 'Envoi…' : 'Ouvrir le litige'}
          </button>
        </div>
      }
    >
      <div className="space-y-4">
        <SelectField label="Problème constaté" value={type} onChange={(e) => setType(e.target.value)}>
          {TYPES_GUICHET.map(([cle, label]) => <option key={cle} value={cle}>{label}</option>)}
        </SelectField>
        <TextareaField
          label="Description"
          rows={3}
          placeholder="Ex. Carton 2 ouvert, coin écrasé, le client signale un article manquant."
          value={description}
          onChange={(e) => { setDescription(e.target.value); setErreurs((x) => ({ ...x, description: undefined })) }}
          error={erreurs.description}
        />
        <PhotosField
          label="Photos (obligatoire)"
          photos={photos}
          onChange={(p) => { setPhotos(p); if (p.length) setErreurs((x) => ({ ...x, photos: undefined })) }}
          error={erreurs.photos}
          onError={(m) => setErreurs((x) => ({ ...x, photos: m }))}
        />
      </div>
    </Modal>
  )
}

/* ---------- Rappels de stockage (jours réglés dans les Paramètres) ---------- */
function Rappels({ colis }) {
  const { TARIFS } = useConfiguration()
  const [envoi, setEnvoi] = useState(null)
  const [erreur, setErreur] = useState('')
  if (!colis.rappels?.length) return null

  const faire = async (jour) => {
    const s = stockage(colis, TARIFS)
    const whatsapp = ongletWhatsAppEnAttente(true)
    setEnvoi(jour)
    setErreur('')
    try {
      // Enregistré d'abord : un autre admin le verra comme fait
      await envoyer(`/admin/colis/${encodeURIComponent(colis.code)}/rappels`, { jour })
      whatsapp.envoyer(
        colis.client.phone,
        messageRappelStockage(colis, {
          jours: joursDepuis(colis.pretDepuis),
          frais: s.montant,
          gratuitJusquau: s.gratuitJusquau,
          joursGratuits: TARIFS.joursGratuits,
          parJour: TARIFS.stockageParJour,
        }),
      )
    } catch (e) {
      whatsapp.annuler()
      setErreur(Object.values(e.champs)[0] ?? e.message)
    } finally {
      setEnvoi(null)
    }
  }

  return (
    <div>
      <p className={titre}>Rappels de stockage</p>
      <ul className="mt-1">
        {colis.rappels.map((r) => (
          <li key={r.jour} className="flex flex-wrap items-center justify-between gap-2 border-b border-dashed border-line py-3 last:border-0">
            <span className="flex items-center gap-2 text-sm">
              {r.fait ? (
                <span className="flex size-5 items-center justify-center rounded-md bg-brand text-white"><Check className="size-3.5" strokeWidth={3} /></span>
              ) : (
                <BellRing className="size-5 text-accent-dark" />
              )}
              <b className="text-ink">Rappel du {r.jour}ᵉ jour</b>
            </span>
            {r.fait ? (
              <span className="text-xs text-muted">Fait par {r.fait.par} · {formatDateHeure(r.fait.le)}</span>
            ) : (
              <button
                type="button"
                onClick={() => faire(r.jour)}
                disabled={envoi !== null}
                className="inline-flex h-11 items-center gap-1.5 rounded-xl bg-success px-3 text-xs font-semibold text-white hover:opacity-90 disabled:opacity-60"
              >
                <MessageCircle className="size-4" /> {envoi === r.jour ? 'Envoi…' : 'Faire le rappel sur WhatsApp'}
              </button>
            )}
          </li>
        ))}
      </ul>
      <AlerteErreur>{erreur}</AlerteErreur>
    </div>
  )
}

/* ---------- Panneau de remise ---------- */
function Remise({ colis, onRemettre, envoi, erreur }) {
  const { TARIFS } = useConfiguration()
  const { utilisateur } = useAuth()
  const client = colis.client
  const s = stockage(colis, TARIFS)
  const paye = colis.paiement === 'PAYE'
  const bloque = !paye && TARIFS.bloquerRemiseSiImpaye
  // Le serveur refuse aussi : un colis se remet dans son agence de retrait (sauf super admin)
  const autreAgence = colis.agence !== utilisateur.agence && !utilisateur.superAdmin

  const [stockageEncaisse, setStockageEncaisse] = useState(false)
  const [cartons, setCartons] = useState(false)
  const [cni, setCni] = useState(false)
  const [tiers, setTiers] = useState(false)
  const [tiersNom, setTiersNom] = useState('')
  const [tiersPhone, setTiersPhone] = useState('')
  const [prevenir, setPrevenir] = useState(true)
  const [litige, setLitige] = useState(null)
  const [modalLitige, setModalLitige] = useState(false)

  const tiersOk = !tiers || (tiersNom.trim().length >= 2 && tiersPhone.replace(/\D/g, '').length === 9)
  const pret = !autreAgence && !bloque && (!s.montant || stockageEncaisse) && cartons && cni && tiersOk

  const manque = [
    autreAgence && `un admin de l’agence ${colis.agence}`,
    bloque && 'paiement validé',
    s.montant > 0 && !stockageEncaisse && 'frais de stockage encaissés',
    !cartons && 'cartons remis',
    !cni && 'pièce d’identité',
    !tiersOk && 'nom et téléphone du tiers',
  ].filter(Boolean)

  const etatRemise = pret ? `Enregistré au nom de ${utilisateur.nom} (${utilisateur.agence}).` : `Il manque : ${manque.join(', ')}.`
  const boutonConfirmer = (
    <button
      type="button"
      disabled={!pret || envoi}
      onClick={() =>
        onRemettre({
          colis,
          prevenir,
          tiers: tiers ? { nom: tiersNom.trim(), phone: tiersPhone.replace(/\D/g, '') } : null,
          stockage: s.montant,
          verifications: { cartons, pieceIdentite: cni, stockageEncaisse },
        })
      }
      className="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-success px-5 text-sm font-semibold text-white hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-40 lg:w-auto"
    >
      <Check className="size-4" /> {envoi ? 'Enregistrement…' : 'Confirmer la remise · statut « Retiré »'}
    </button>
  )

  return (
    <section className={`${carte} space-y-5`}>
      <div className="flex items-center justify-between gap-3">
        <h2 className="text-lg font-bold text-brand">Remettre le colis</h2>
        <span className="rounded-full bg-success-soft px-2.5 py-1 text-xs font-semibold text-success">Prêt au retrait</span>
      </div>

      <div className="grid gap-4 sm:grid-cols-2">
        <div>
          <p className={titre}>Colis</p>
          <p className="mt-1 font-mono text-xl font-bold text-ink">{colis.code}</p>
          <p className="mt-0.5 flex flex-wrap items-center gap-1.5 text-sm text-ink">
            {colis.description} · <FretBadge fret={colis.fret} />{colis.special && <SpecialBadge contenu={colis.contenu} />} · {formatQuantite(colis.quantite, colis.fret, colis.unite)} · {colis.cartons} carton{colis.cartons > 1 ? 's' : ''}
          </p>
          {colis.special && <p className="mt-1 text-sm text-violet">Contenu : <b>{colis.contenu}</b></p>}
          <p className="mt-1 text-sm text-muted">
            Emplacement : <b className="text-ink">{colis.emplacement ?? 'non renseigné'}</b>
          </p>
        </div>
        <div>
          <p className={titre}>Client</p>
          <p className="mt-1 text-xl font-bold text-ink">{colis.client.nom}</p>
          <a href={`tel:+237${colis.client.phone}`} className="text-sm text-ink">+237 {formatTelephone(colis.client.phone)}</a>
          {client && <p className="text-sm text-muted">{client.code} · {client.ville}</p>}
        </div>
      </div>

      {autreAgence && (
        <div className="flex gap-3 rounded-xl border border-danger/20 bg-danger-soft p-3 text-sm text-danger">
          <OctagonAlert className="mt-0.5 size-5 shrink-0" />
          <p>Ce colis se retire à l’agence <b>{colis.agence}</b> : seul un admin de cette agence (ou un super admin) peut le remettre.</p>
        </div>
      )}

      <Rappels colis={colis} />

      <div>
        <p className={titre}>Vérifications avant remise</p>
        <ul className="mt-1">
          <Ligne etat={paye ? 'ok' : 'bloque'} label="Paiement">
            {paye ? (
              <span className="rounded-full bg-success-soft px-2.5 py-1 text-xs font-semibold text-success">Payé · {formatFCFA(colis.montant)}</span>
            ) : (
              <div className="space-y-2">
                <span className="rounded-full bg-danger-soft px-2.5 py-1 text-xs font-semibold text-danger">
                  {colis.paiement === 'PREUVE_ENVOYEE' ? 'Preuve à vérifier' : 'Non payé'} · {formatFCFA(colis.montant)}
                </span>
                <div>
                  {colis.paiement === 'PREUVE_ENVOYEE' ? (
                    <Link to={`/admin/paiements?colis=${colis.code}`} className="text-sm font-semibold text-brand hover:underline">Vérifier la preuve →</Link>
                  ) : (
                    <a href={lienWhatsApp(colis.client.phone, messageRelance(colis))} target="_blank" rel="noreferrer" className="text-sm font-semibold text-brand hover:underline">
                      Envoyer le lien de paiement sur WhatsApp →
                    </a>
                  )}
                </div>
              </div>
            )}
          </Ligne>

          <Ligne etat={s.montant ? <Case coche={stockageEncaisse} onChange={setStockageEncaisse} label="Frais de stockage encaissés" /> : 'ok'} label="Frais de stockage">
            {s.montant ? (
              <span>
                <span className="rounded-full bg-danger-soft px-2.5 py-1 text-xs font-semibold text-danger">
                  {formatFCFA(s.montant)} · {s.jours} jour{s.jours > 1 ? 's' : ''} × {formatNombre(TARIFS.stockageParJour)}
                </span>
                <span className="mt-1 block text-xs text-muted">Cochez une fois les frais encaissés.</span>
              </span>
            ) : (
              <span className="rounded-full bg-success-soft px-2.5 py-1 text-xs font-semibold text-success">
                Aucun{s.gratuitJusquau && ` · gratuit jusqu’au ${formatDate(s.gratuitJusquau)}`}
              </span>
            )}
          </Ligne>

          <Ligne etat={<Case coche={cartons} onChange={setCartons} label="Cartons remis" />} label="Nombre de cartons">
            <span className="font-semibold text-ink">{cartons ? colis.cartons : 0} / {colis.cartons} remis</span>
          </Ligne>

          <Ligne etat={<Case coche={cni} onChange={setCni} label="Pièce d’identité vérifiée" />} label="Pièce d’identité">
            <span className={cni ? 'font-semibold text-ink' : 'text-muted'}>CNI {tiers ? 'du tiers' : 'du client'} vérifiée</span>
          </Ligne>

          <Ligne etat={<Case coche={tiers} onChange={setTiers} label="Retrait par un tiers" />} label="Retrait par un tiers ?">
            {tiers ? (
              <div className="grid gap-3 sm:grid-cols-2">
                <TextField label="Nom du tiers" value={tiersNom} onChange={(e) => setTiersNom(e.target.value)} />
                <PhoneField label="Téléphone du tiers" value={tiersPhone} onChange={setTiersPhone} />
              </div>
            ) : (
              <span className="text-muted">Si oui : nom + téléphone de la personne</span>
            )}
          </Ligne>
        </ul>
      </div>

      {litige ? (
        <div className="flex gap-3 rounded-xl border border-danger/20 bg-danger-soft p-3 text-sm text-danger">
          <OctagonAlert className="mt-0.5 size-5 shrink-0" />
          <p><b>Litige {litige.code} ouvert</b> · {litige.type} · {litige.description}</p>
        </div>
      ) : (
        <div className="flex gap-3 rounded-xl border border-sky-soft bg-sky-soft/60 p-3 text-sm text-brand">
          <Info className="mt-0.5 size-5 shrink-0" />
          <p>Si le colis est abîmé à la remise, cliquez sur <b>« Ouvrir un litige »</b> avant de valider : une photo sera demandée.</p>
        </div>
      )}

      <label className="-my-2 flex min-h-11 cursor-pointer items-center gap-3 py-2 text-sm">
        <input type="checkbox" checked={prevenir} onChange={(e) => setPrevenir(e.target.checked)} className="size-5 shrink-0 accent-[var(--color-success)]" />
        Envoyer la confirmation de retrait sur WhatsApp
      </label>

      <div className="grid gap-2 sm:grid-cols-[auto_1fr]">
        <button
          type="button"
          disabled={!!litige}
          onClick={() => setModalLitige(true)}
          className="h-12 rounded-xl bg-brand-soft px-5 text-sm font-semibold text-brand hover:bg-sky-soft disabled:opacity-50"
        >
          Ouvrir un litige
        </button>
        <span className="hidden lg:contents">{boutonConfirmer}</span>
      </div>
      <AlerteErreur>{erreur}</AlerteErreur>
      <p className="hidden text-center text-xs text-muted lg:block">{etatRemise}</p>

      {/* Téléphone : ce qui manque et le bouton restent visibles pendant qu'on coche la liste */}
      <BarreActionMobile>
        <p className={`mb-2 text-center text-xs ${pret ? 'text-muted' : 'font-semibold text-danger'}`}>{etatRemise}</p>
        {boutonConfirmer}
      </BarreActionMobile>

      <ModalLitige
        ouvert={modalLitige}
        colis={colis}
        onFermer={() => setModalLitige(false)}
        onOuvrir={(l) => {
          setLitige(l)
          setModalLitige(false)
        }}
      />
    </section>
  )
}

export default function RemiseGuichet() {
  const [params, setParams] = useSearchParams()
  const { utilisateur } = useAuth()
  // Colis prêts (toutes agences) et remis aujourd'hui dans l'agence, envoyés par le contrôleur
  const { prets: liste, remis } = usePage().props
  const prets = useMemo(() => liste.map((c) => ({ ...c, quantite: Number(c.quantite) })), [liste])
  const [envoi, setEnvoi] = useState(false)
  const [erreur, setErreur] = useState('')
  const [agence, setAgence] = useState('MIENNE')
  const [recherche, setRecherche] = useState('')
  const [confirmation, setConfirmation] = useState(null)

  const q = recherche.trim().toLowerCase()
  const chiffres = q.replace(/\D/g, '')
  const visibles = prets.filter(
    (c) =>
      (agence === 'TOUTES' || c.agence === utilisateur.agence) &&
      (!q || c.code.toLowerCase().includes(q) || c.client.nom.toLowerCase().includes(q) || (chiffres.length >= 3 && c.client.phone.includes(chiffres))),
  )

  const choisi = prets.find((c) => c.code === params.get('colis'))
  const actif = choisi ?? visibles[0]

  const remettre = async ({ colis, prevenir, tiers, stockage: frais, verifications }) => {
    const whatsapp = ongletWhatsAppEnAttente(prevenir)
    setEnvoi(true)
    setErreur('')
    try {
      // Le serveur passe le colis à « Retiré » et enregistre : admin, agence, heure, tiers éventuel, frais encaissés
      await envoyer(`/admin/colis/${encodeURIComponent(colis.code)}/remise`, {
        ...verifications,
        tiers: tiers ? { nom: tiers.nom, telephone: tiers.phone } : null,
        whatsapp: prevenir,
      })
      setConfirmation({ code: colis.code, frais })
      whatsapp.envoyer(colis.client.phone, messageStatut(colis, 'RETIRE'))
      setParams({})
      window.scrollTo({ top: 0 })
    } catch (e) {
      whatsapp.annuler()
      setErreur(Object.values(e.champs)[0] ?? e.message)
    } finally {
      setEnvoi(false)
    }
  }

  return (
    <>
      <h1 className="text-2xl font-bold text-brand">Remise au guichet</h1>
      <p className="mt-0.5 text-sm text-muted">Vérifiez le paiement, les frais et l’identité avant de remettre un colis.</p>

      {confirmation && (
        <div className="mt-4 flex items-start gap-3 rounded-xl border border-success-soft bg-success-soft/60 p-3 text-sm text-success">
          <CheckCircle2 className="mt-0.5 size-5 shrink-0" />
          <p className="flex-1">
            <b className="font-mono">{confirmation.code}</b> remis · statut « Retiré »
            {confirmation.frais > 0 && ` · ${formatFCFA(confirmation.frais)} de stockage encaissés`} · par {utilisateur.nom}
          </p>
          <button type="button" onClick={() => setConfirmation(null)} aria-label="Masquer"><X className="size-4" /></button>
        </div>
      )}

      <div className="mt-5 grid gap-4 lg:grid-cols-[320px_minmax(0,1fr)] lg:items-start">
        {/* Colonne gauche : colis prêts + remis aujourd'hui (cachée sur téléphone quand un colis est ouvert) */}
        <div className={`space-y-4 ${choisi ? 'hidden lg:block' : ''}`}>
          <section className={carte}>
            <div className="flex items-center justify-between">
              <h2 className="font-bold text-ink">Colis prêts au retrait</h2>
              <span className="rounded-full bg-success-soft px-2.5 py-0.5 text-xs font-bold text-success">{visibles.length}</span>
            </div>
            <div className="mt-3 grid grid-cols-2 gap-1 rounded-xl bg-page p-1">
              {[['MIENNE', utilisateur.agence], ['TOUTES', 'Toutes']].map(([cle, label]) => (
                <button
                  key={cle}
                  type="button"
                  onClick={() => setAgence(cle)}
                  className={`h-10 truncate rounded-lg px-2 text-sm font-semibold ${agence === cle ? 'bg-brand text-white' : 'text-muted hover:text-brand'}`}
                >
                  {label}
                </button>
              ))}
            </div>
            <div className="relative mt-3">
              <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" />
              <input
                type="search"
                value={recherche}
                onChange={(e) => setRecherche(e.target.value)}
                placeholder="Nom, téléphone ou n° de colis…"
                className="h-11 w-full rounded-xl border border-line bg-page pr-3 pl-9 placeholder:text-slate-400 focus:border-brand focus:bg-white focus:outline-none md:text-sm"
              />
            </div>
            {visibles.length ? (
              <ul className="-mx-4 mt-3 divide-y divide-line border-t border-line md:-mx-5">
                {visibles.map((c) => (
                  <li key={c.code}>
                    <button
                      type="button"
                      onClick={() => setParams({ colis: c.code })}
                      className={`flex w-full items-center justify-between gap-3 px-4 py-3 text-left hover:bg-page md:px-5 ${actif?.code === c.code ? 'lg:bg-sky-soft/70' : ''}`}
                    >
                      <span className="min-w-0">
                        <span className="block font-mono text-sm font-bold text-ink">{c.code}</span>
                        <span className="block truncate text-xs text-muted">
                          {c.client.nom}
                          {agence === 'TOUTES' && ` · ${c.agence}`}
                        </span>
                      </span>
                      <BadgeListe colis={c} />
                    </button>
                  </li>
                ))}
              </ul>
            ) : (
              <p className="mt-4 text-center text-sm text-muted">Aucun colis prêt {q ? 'pour cette recherche' : 'dans cette agence'}.</p>
            )}
          </section>

          <section className={carte}>
            <h2 className="font-bold text-ink">
              Remis aujourd’hui <span className="font-normal text-muted">· {remis.length}</span>
            </h2>
            <ul className="mt-2 divide-y divide-line text-sm">
              {remis.map((r) => (
                <li key={r.code} className="flex items-center justify-between gap-3 py-2.5">
                  <span className="font-mono text-xs font-semibold text-ink">{r.code}</span>
                  <span className="min-w-0 flex-1 truncate text-ink">{r.client}</span>
                  <span className="text-muted">{r.heure}</span>
                </li>
              ))}
            </ul>
          </section>
        </div>

        {/* Panneau de remise */}
        <div className={`min-w-0 pb-24 lg:pb-0 ${choisi ? '' : 'hidden lg:block'}`}>
          <button type="button" onClick={() => setParams({})} className="mb-2 inline-flex h-11 items-center gap-1.5 text-sm font-semibold text-brand lg:hidden">
            <ArrowLeft className="size-4" /> Colis prêts
          </button>
          {actif ? (
            // key : chaque colis repart avec des vérifications vierges
            <Remise key={actif.code} colis={actif} onRemettre={remettre} envoi={envoi} erreur={erreur} />
          ) : (
            <div className={`${carte} flex flex-col items-center py-16 text-center`}>
              <PackageCheck className="size-10 text-success" />
              <p className="mt-3 font-bold text-ink">Aucun colis en attente de retrait</p>
            </div>
          )}
        </div>
      </div>
    </>
  )
}
