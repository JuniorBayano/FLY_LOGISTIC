import { useState } from 'react'
import { Link, useSearchParams } from '../../navigation'
import { CheckCircle2, ChevronDown, MessageCircle, PackageSearch, Plane, Plus, Ship, X } from 'lucide-react'
import { PaiementBadge, SpecialBadge, StatutBadge } from '../../components/Badges'
import Modal from '../../components/Modal'
import { envoyer } from '../../api/client'
import { useColisAdmin, versColisAdmin } from '../../api/colis'
import { useAuth } from '../../auth/contexte'
import Chargement from '../../components/Chargement'
import { AlerteErreur } from '../../components/Fields'
import { usePage } from '@inertiajs/react'
import { useConfiguration } from '../../configuration/contexte'
import { formatQuantite, formatTelephone } from '../../utils/format'
import { ETAPES } from '../../utils/statuts'
import { lienWhatsApp, messageRelance, messageStatut, ongletWhatsAppEnAttente } from '../../utils/whatsapp'

const joursDepuis = (iso) => Math.floor((Date.now() - new Date(iso).getTime()) / 86400000)

/** Jours de stockage payant (au-delà des jours gratuits), 0 sinon */
const joursStockage = (c, TARIFS) =>
  c.statut === 'PRET_RETRAIT' && c.pretDepuis ? Math.max(0, joursDepuis(c.pretDepuis) - TARIFS.joursGratuits) : 0

const dateDuJour = () => {
  const s = new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date())
  return s.charAt(0).toUpperCase() + s.slice(1)
}

/* ---------- Cartes de chiffres clés ---------- */
function Chiffre({ label, valeur, detail, ton = 'brand', to, className = '' }) {
  const tons = {
    brand: 'border-line text-brand',
    accent: 'border-accent/40 text-accent',
    danger: 'border-danger/30 text-danger',
  }
  return (
    <Link to={to} className={`block rounded-2xl border bg-white p-4 shadow-card transition-colors hover:bg-page ${tons[ton]} ${className}`}>
      <p className="text-[11px] font-bold tracking-wider text-muted uppercase">{label}</p>
      <p className="mt-1 text-2xl font-extrabold md:text-3xl">{valeur}</p>
      <p className="mt-0.5 text-xs text-muted">{detail}</p>
    </Link>
  )
}

/* ---------- Changement d'étape : badge cliquable (liste native, pratique sur téléphone) ---------- */
function ChoixStatut({ colis, onChoisir }) {
  return (
    <label className="relative inline-flex cursor-pointer items-center" title="Changer l’étape">
      <StatutBadge statut={colis.statut} className="pr-6" />
      <ChevronDown className="pointer-events-none absolute right-2 size-3.5 opacity-70" />
      <select
        aria-label={`Changer l’étape du colis ${colis.code}`}
        value={colis.statut}
        disabled={colis.statut === 'RETIRE'}
        onChange={(e) => onChoisir(colis, e.target.value)}
        className="absolute inset-0 cursor-pointer opacity-0 disabled:cursor-default"
      >
        {ETAPES.map((e) => (
          // « Retiré » se fait depuis la remise au guichet (paiement et pièce d'identité vérifiés)
          <option key={e.key} value={e.key} disabled={e.key === 'RETIRE'}>{e.label}{e.key === 'RETIRE' ? ' (au guichet)' : ''}</option>
        ))}
      </select>
    </label>
  )
}

/* ---------- Bouton d'action selon la situation du colis ---------- */
function Action({ colis, bloc = false }) {
  const base = `inline-flex h-11 items-center justify-center gap-1.5 rounded-lg px-3 text-sm font-semibold whitespace-nowrap transition-colors ${bloc ? 'w-full' : ''}`
  if (colis.paiement === 'PREUVE_ENVOYEE')
    return <Link to={`/admin/paiements?colis=${colis.code}`} className={`${base} bg-accent text-white hover:bg-accent-dark`}>Vérifier la preuve</Link>
  if (colis.paiement === 'A_PAYER' || colis.paiement === 'REFUSE')
    return (
      <a href={lienWhatsApp(colis.client.phone, messageRelance(colis))} target="_blank" rel="noreferrer" className={`${base} bg-brand-soft text-brand hover:bg-sky-soft`}>
        <MessageCircle className="size-4" /> Relancer
      </a>
    )
  return <Link to={`/admin/colis/${colis.code}`} className={`${base} bg-brand-soft text-brand hover:bg-sky-soft`}>Détails</Link>
}

function Fret({ colis }) {
  const Icon = colis.fret === 'AERIEN' ? Plane : Ship
  return (
    <span className="inline-flex items-center gap-1.5 text-sm whitespace-nowrap text-ink">
      <Icon className="size-4 text-muted" /> {colis.fret === 'AERIEN' ? 'Aérien' : 'Maritime'} · {formatQuantite(colis.quantite, colis.fret, colis.unite)}
    </span>
  )
}

function Stockage({ colis }) {
  const { TARIFS } = useConfiguration()
  const j = joursStockage(colis, TARIFS)
  if (!j) return null
  return (
    <span className="rounded-full bg-danger-soft px-2.5 py-1 text-xs font-semibold whitespace-nowrap text-danger">
      Stockage J+{joursDepuis(colis.pretDepuis)}
    </span>
  )
}

export default function TableauDeBord() {
  const { TARIFS } = useConfiguration()
  const [params, setParams] = useSearchParams()
  const recherche = (params.get('q') ?? '').trim().toLowerCase()
  const { utilisateur } = useAuth()
  // Preuves et litiges : chiffres calculés par le serveur (prop partagée « compteurs »)
  const compteurs = usePage().props.compteurs
  const { donnees: colis, erreur, setDonnees: setColis } = useColisAdmin()
  const [erreurChangement, setErreurChangement] = useState('')
  const [envoi, setEnvoi] = useState(false)
  const [filtre, setFiltre] = useState('TOUS')
  const [fret, setFret] = useState(null) // null = aérien et maritime
  const [changement, setChangement] = useState(null) // { colis, statut } en attente de confirmation
  const [prevenir, setPrevenir] = useState(true)
  const [derniereAction, setDerniereAction] = useState(null)

  if (!colis) return <Chargement erreur={erreur} />

  /* Chiffres clés */
  const enTransit = colis.filter((c) => c.statut === 'EN_TRANSIT')
  const prets = colis.filter((c) => c.statut === 'PRET_RETRAIT')
  const enStockage = colis.filter((c) => joursStockage(c, TARIFS) > 0)

  /* Filtres + recherche */
  const chiffres = recherche.replace(/\D/g, '')
  const visibles = colis.filter(
    (c) =>
      (filtre === 'TOUS' || c.statut === filtre) &&
      (!fret || c.fret === fret) &&
      (!recherche ||
        c.code.toLowerCase().includes(recherche) ||
        c.client.nom.toLowerCase().includes(recherche) ||
        (chiffres.length >= 3 && c.client.phone.includes(chiffres))),
  )

  const confirmer = async () => {
    const { colis: c, statut } = changement
    const whatsapp = ongletWhatsAppEnAttente(prevenir)
    setEnvoi(true)
    setErreurChangement('')
    try {
      // Le serveur enregistre l'étape, la position proposée et l'auteur (admin + agence) dans l'historique
      const maj = versColisAdmin(await envoyer(`/admin/colis/${c.code}/etape`, { statut, whatsapp: prevenir }, 'patch'))
      setColis(colis.map((x) => (x.code === c.code ? { ...x, statut: maj.statut, position: maj.position, pretDepuis: maj.pretDepuis } : x)))
      setDerniereAction({ code: c.code, statut })
      whatsapp.envoyer(c.client.phone, messageStatut(c, statut))
      setChangement(null)
    } catch (e) {
      whatsapp.annuler()
      setErreurChangement(e.message)
    } finally {
      setEnvoi(false)
    }
  }

  const etapeLabel = (k) => ETAPES.find((e) => e.key === k).label

  return (
    <>
      {/* En-tête */}
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold text-brand">Expéditions Chine → Cameroun</h1>
          <p className="mt-0.5 text-sm text-muted">{dateDuJour()}</p>
        </div>
        <Link
          to="/admin/expeditions/nouvelle"
          className="inline-flex h-11 items-center gap-2 rounded-xl bg-brand px-4 text-sm font-semibold text-white hover:bg-brand-dark"
        >
          <Plus className="size-4" /> Nouvelle expédition
        </Link>
      </div>

      {/* Chiffres clés */}
      <section className="mt-5 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
        <Chiffre
          label="En transit"
          valeur={enTransit.length}
          detail={`${enTransit.filter((c) => c.fret === 'AERIEN').length} aérien · ${enTransit.filter((c) => c.fret === 'MARITIME').length} maritime`}
          to="/admin"
        />
        <Chiffre label="Preuves à valider" valeur={compteurs.preuves} detail={`dont ${compteurs.doublons} doublon suspect`} ton="accent" to="/admin/paiements" />
        <Chiffre
          label="Prêts au retrait"
          valeur={prets.length}
          detail={`${prets.filter((c) => c.paiement === 'PAYE').length} payés · ${prets.filter((c) => c.paiement !== 'PAYE').length} à régler`}
          to="/admin/guichet"
        />
        <Chiffre label="Stockage payant" valeur={enStockage.length} detail={`au-delà de ${TARIFS.joursGratuits} jours gratuits`} to="/admin/guichet" />
        <Chiffre label="Litiges ouverts" valeur={compteurs.litiges} detail={compteurs.dernierLitige ?? 'Aucun'} ton="danger" to="/admin/litiges" className="col-span-2 md:col-span-1" />
      </section>

      {/* Confirmation de la dernière action */}
      {derniereAction && (
        <div className="mt-4 flex items-start gap-3 rounded-xl border border-success-soft bg-success-soft/60 p-3 text-sm text-success">
          <CheckCircle2 className="mt-0.5 size-5 shrink-0" />
          <p className="flex-1">
            <b className="font-mono">{derniereAction.code}</b> passé à « {etapeLabel(derniereAction.statut)} » · par {utilisateur.nom} ({utilisateur.agence})
          </p>
          <button type="button" onClick={() => setDerniereAction(null)} aria-label="Masquer" className="rounded p-0.5 hover:bg-success-soft">
            <X className="size-4" />
          </button>
        </div>
      )}

      {/* Filtres */}
      <div className="mt-5 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <div className="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:flex-wrap md:px-0 [&::-webkit-scrollbar]:hidden">
          {[['TOUS', 'Tous'], ...ETAPES.map((e) => [e.key, e.label])].map(([cle, label]) => {
            const n = cle === 'TOUS' ? colis.length : colis.filter((c) => c.statut === cle).length
            const actif = filtre === cle
            return (
              <button
                key={cle}
                type="button"
                onClick={() => setFiltre(cle)}
                className={`inline-flex h-11 shrink-0 items-center gap-1.5 rounded-xl border px-3 text-sm font-semibold transition-colors ${
                  actif ? 'border-brand bg-brand text-white' : 'border-line bg-white text-ink hover:bg-brand-soft'
                }`}
              >
                {label} <span className={actif ? 'text-brand-soft' : 'text-muted'}>{n}</span>
              </button>
            )
          })}
        </div>
        <div className="flex gap-2">
          {[['AERIEN', 'Aérien', Plane], ['MARITIME', 'Maritime', Ship]].map(([cle, label, Icon]) => (
            <button
              key={cle}
              type="button"
              aria-pressed={fret === cle}
              onClick={() => setFret((f) => (f === cle ? null : cle))}
              className={`inline-flex h-11 items-center gap-1.5 rounded-xl border px-3 text-sm font-semibold transition-colors ${
                fret === cle ? 'border-brand bg-brand-soft text-brand' : 'border-line bg-white text-ink hover:bg-brand-soft'
              }`}
            >
              <Icon className="size-4" /> {label}
            </button>
          ))}
        </div>
      </div>

      {recherche && (
        <p className="mt-3 flex items-center gap-2 text-sm text-muted">
          Recherche : <b className="text-ink">« {params.get('q')} »</b> · {visibles.length} résultat{visibles.length > 1 ? 's' : ''}
          <button type="button" onClick={() => setParams({})} className="font-semibold text-brand hover:underline">Effacer</button>
        </p>
      )}

      {visibles.length === 0 ? (
        <div className="mt-4 flex flex-col items-center rounded-2xl border border-line bg-white py-14 text-center shadow-card">
          <PackageSearch className="size-8 text-muted" />
          <p className="mt-2 text-sm text-muted">Aucun colis ne correspond.</p>
        </div>
      ) : (
        <>
          {/* Tableau (ordinateur) */}
          <div className="mt-4 hidden overflow-hidden rounded-2xl border border-line bg-white shadow-card lg:block">
            <table className="w-full text-left text-sm">
              <thead className="border-b border-line bg-page/60 text-[11px] font-bold tracking-wider text-muted uppercase">
                <tr>
                  <th className="px-4 py-3">Colis</th>
                  <th className="px-4 py-3">Client</th>
                  <th className="px-4 py-3">Fret</th>
                  <th className="px-4 py-3">Statut</th>
                  <th className="px-4 py-3">Paiement</th>
                  <th className="px-4 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {visibles.map((c) => (
                  <tr key={c.code} className="hover:bg-page/50">
                    <td className="px-4 py-3">
                      <Link to={`/admin/colis/${c.code}`} className="font-mono font-bold text-ink hover:text-brand hover:underline">{c.code}</Link>
                      <p className="text-xs text-muted">{c.special && <SpecialBadge contenu={c.contenu} className="mr-1" />}{c.description}</p>
                    </td>
                    <td className="px-4 py-3">
                      <p className="font-semibold whitespace-nowrap text-ink">{c.client.nom}</p>
                      <p className="text-xs text-muted">+237 {formatTelephone(c.client.phone)}</p>
                    </td>
                    <td className="px-4 py-3"><Fret colis={c} /></td>
                    <td className="px-4 py-3">
                      <div className="flex flex-wrap items-center gap-1.5">
                        <ChoixStatut colis={c} onChoisir={(cl, statut) => statut !== cl.statut && setChangement({ colis: cl, statut })} />
                        <Stockage colis={c} />
                      </div>
                    </td>
                    <td className="px-4 py-3"><PaiementBadge statut={c.paiement} montant={c.montant} /></td>
                    <td className="px-4 py-3 text-right"><Action colis={c} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Cartes (téléphone / tablette) */}
          <ul className="mt-4 grid gap-3 md:grid-cols-2 lg:hidden">
            {visibles.map((c) => (
              <li key={c.code} className="rounded-2xl border border-line bg-white p-4 shadow-card">
                <div className="flex items-start justify-between gap-3">
                  <div className="min-w-0">
                    <Link to={`/admin/colis/${c.code}`} className="font-mono text-sm font-bold text-ink">{c.code}</Link>
                    <p className="truncate text-xs text-muted">{c.special && <SpecialBadge contenu={c.contenu} className="mr-1" />}{c.description}</p>
                  </div>
                  <ChoixStatut colis={c} onChoisir={(cl, statut) => statut !== cl.statut && setChangement({ colis: cl, statut })} />
                </div>
                <div className="mt-3 flex items-center justify-between gap-3">
                  <div className="min-w-0">
                    <p className="truncate font-semibold text-ink">{c.client.nom}</p>
                    <a href={`tel:+237${c.client.phone}`} className="text-xs text-muted">+237 {formatTelephone(c.client.phone)}</a>
                  </div>
                  <Fret colis={c} />
                </div>
                <div className="mt-3 flex flex-wrap items-center gap-1.5">
                  <PaiementBadge statut={c.paiement} montant={c.montant} />
                  <Stockage colis={c} />
                </div>
                <div className="mt-3 border-t border-line pt-3">
                  <Action colis={c} bloc />
                </div>
              </li>
            ))}
          </ul>
        </>
      )}

      {/* Confirmation du changement d'étape */}
      <Modal
        ouvert={!!changement}
        onFermer={() => { setChangement(null); setErreurChangement('') }}
        titre="Changer l’étape du colis"
        pied={
          <div className="grid grid-cols-2 gap-2">
            <button type="button" onClick={() => { setChangement(null); setErreurChangement('') }} className="h-11 rounded-xl bg-brand-soft text-sm font-semibold text-brand hover:bg-sky-soft">
              Annuler
            </button>
            <button type="button" onClick={confirmer} disabled={envoi} className="h-11 rounded-xl bg-brand text-sm font-semibold text-white hover:bg-brand-dark disabled:opacity-60">
              {envoi ? 'Enregistrement…' : 'Confirmer'}
            </button>
          </div>
        }
      >
        {changement && (
          <div className="space-y-4">
            <p className="text-sm text-ink">
              <span className="font-mono font-bold">{changement.colis.code}</span> · {changement.colis.client.nom}
            </p>
            <div className="flex flex-wrap items-center gap-2">
              <StatutBadge statut={changement.colis.statut} />
              <span className="text-muted">→</span>
              <StatutBadge statut={changement.statut} />
            </div>
            <p className="text-xs text-muted">
              L’action sera enregistrée au nom de <b className="text-ink">{utilisateur.nom}</b> ({utilisateur.agence}).
            </p>
            <AlerteErreur>{erreurChangement}</AlerteErreur>
            <label className="flex cursor-pointer items-start gap-3 rounded-xl bg-success-soft/60 p-3">
              <input type="checkbox" checked={prevenir} onChange={(e) => setPrevenir(e.target.checked)} className="mt-0.5 size-5 shrink-0 accent-[var(--color-success)]" />
              <span className="text-sm">
                <span className="font-semibold text-success">Prévenir le client sur WhatsApp</span>
                <span className="mt-1 block text-xs whitespace-pre-line text-muted">{messageStatut(changement.colis, changement.statut)}</span>
              </span>
            </label>
          </div>
        )}
      </Modal>
    </>
  )
}
