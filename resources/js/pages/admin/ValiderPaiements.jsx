import { useState } from 'react'
import { usePage } from '@inertiajs/react'
import { Link, useSearchParams } from '../../navigation'
import { AlertTriangle, ArrowLeft, Check, CheckCircle2, CircleCheckBig, ImageOff, X, XCircle } from 'lucide-react'
import { StatutBadge } from '../../components/Badges'
import { AlerteErreur, SelectField, TextField } from '../../components/Fields'
import { envoyer } from '../../api/client'
import { useAuth } from '../../auth/contexte'
import { useConfiguration } from '../../configuration/contexte'
import { formatFCFA, formatNombre, formatTelephone, ilYa } from '../../utils/format'
import { messagePaiementRefuse, messagePaiementValide, ongletWhatsAppEnAttente } from '../../utils/whatsapp'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'

const OPERATEUR = {
  ORANGE_MONEY: { nom: 'Orange Money', pastille: 'bg-accent-soft text-accent-dark', entete: 'bg-[#ff7900] text-white', fond: 'bg-[#fff6ec] border-[#ffd9b3]' },
  MTN_MOMO: { nom: 'MTN MoMo', pastille: 'bg-[#fff6cc] text-[#7a5d00]', entete: 'bg-[#ffcb05] text-[#00387b]', fond: 'bg-[#fffbea] border-[#ffeaa0]' },
}

/**
 * Points de contrôle. Montant, destinataire et date se lisent sur l'image : l'admin les coche (manuel).
 * bloquant = le bouton Valider est désactivé tant que le point n'est pas bon (ou pas coché).
 */
function controles(p, PAIEMENT, coches) {
  const c = p.capture
  const numeroFly = PAIEMENT.operateurs[c.operateur].numero
  return [
    { label: 'Opérateur', valeur: OPERATEUR[c.operateur].nom, ok: true },
    {
      cle: 'destinataire',
      label: 'Compte destinataire',
      valeur: `${PAIEMENT.nomCompte} · ${formatTelephone(numeroFly)}`,
      manuel: true,
      ok: coches.destinataire,
      alerte: 'Vérifiez sur la capture que l’argent a bien été envoyé à ce compte, puis cochez.',
      bloquant: true,
    },
    {
      cle: 'montant',
      label: 'Montant',
      valeur: formatFCFA(p.montantAttendu),
      manuel: true,
      ok: coches.montant,
      alerte: 'Vérifiez sur la capture que le montant envoyé est exactement celui-ci, puis cochez.',
      bloquant: true,
    },
    {
      label: 'Numéro du payeur',
      valeur: `+237 ${formatTelephone(c.payeur)}`,
      note: c.payeur === p.client.phone ? '= numéro du client' : null,
      ok: c.payeur === p.client.phone,
      alerte: 'Différent du numéro du client : vérifiez avec lui avant de valider.',
    },
    {
      label: 'ID de transaction',
      valeur: c.reference,
      mono: true,
      ok: !p.doublon,
      badge: p.doublon ? 'Déjà utilisé' : 'Jamais utilisé',
      alerte: p.doublon && `Cet ID a déjà validé le colis ${p.doublon.colis} le ${p.doublon.date}.`,
      bloquant: true,
    },
    {
      cle: 'date',
      label: 'Date',
      valeur: 'Moins de 3 jours',
      manuel: true,
      ok: coches.date,
      alerte: 'Vérifiez la date sur la capture : un paiement ancien a pu servir pour un autre colis.',
      bloquant: true,
    },
  ]
}

/* ---------- Capture envoyée par le client : l'image elle-même, à lire par l'admin ---------- */
function Capture({ preuve }) {
  const c = preuve.capture
  const o = OPERATEUR[c.operateur]
  const [manquante, setManquante] = useState(false)
  return (
    <section className={carte}>
      <h2 className="text-[11px] font-bold tracking-wider text-muted uppercase">Capture envoyée par le client</h2>
      <div className={`mx-auto mt-3 max-w-xs overflow-hidden rounded-2xl border ${o.fond}`}>
        <p className={`py-2 text-center text-sm font-bold ${o.entete}`}>{o.nom}</p>
        {manquante ? (
          <div className="flex flex-col items-center gap-2 px-4 py-12 text-center text-sm text-muted">
            <ImageOff className="size-8" />
            Image introuvable sur le serveur.
          </div>
        ) : (
          // Cliquer ouvre l'image en grand dans un nouvel onglet, pour lire les chiffres
          <a href={c.url} target="_blank" rel="noreferrer" title="Ouvrir en grand">
            <img src={c.url} alt={`Capture ${o.nom} envoyée par le client`} className="max-h-[480px] w-full bg-white object-contain" onError={() => setManquante(true)} />
          </a>
        )}
      </div>
      <dl className="mx-auto mt-3 max-w-xs space-y-1.5 text-sm">
        {[
          ['De', formatTelephone(c.payeur)],
          ['Réf.', c.reference],
        ].map(([k, v]) => (
          <div key={k} className="flex justify-between gap-3">
            <dt className="text-muted">{k}</dt>
            <dd className={`text-right font-semibold text-ink ${k === 'Réf.' ? 'font-mono text-xs' : ''}`}>{v}</dd>
          </div>
        ))}
      </dl>
      <p className="mt-2 text-center text-xs text-muted">{c.fichier} · {c.taille}</p>
    </section>
  )
}

/* ---------- Vérification et décision ---------- */
function Verification({ preuve, onDecider, envoi, erreur }) {
  const { PAIEMENT } = useConfiguration()
  const { utilisateur } = useAuth()
  const colis = preuve.colisInfo
  const [coches, setCoches] = useState({ montant: false, destinataire: false, date: false })
  const liste = controles(preuve, PAIEMENT, coches)
  // Le doublon bloque la validation ; les points non cochés aussi, mais sans message d'alerte
  const blocage = liste.find((c) => !c.ok && c.bloquant && !c.manuel)
  const aCocher = liste.filter((c) => c.manuel && !c.ok)
  const [motif, setMotif] = useState('')
  const [autre, setAutre] = useState('')
  const [erreurMotif, setErreurMotif] = useState('')
  const [prevenir, setPrevenir] = useState(true)

  const motifFinal = motif === 'AUTRE' ? autre.trim() : motif

  const refuser = () => {
    if (!motifFinal) return setErreurMotif('Choisissez le motif à envoyer au client.')
    onDecider({ decision: 'REFUSE', motif: motifFinal, prevenir, colis })
  }

  return (
    <section className={`${carte} space-y-4`}>
      <div className="flex flex-wrap items-start justify-between gap-2">
        <div>
          <p className="font-bold text-ink">{preuve.client.nom}</p>
          <Link to={`/admin/colis/${preuve.colis}`} className="font-mono text-sm text-muted hover:text-brand hover:underline">{preuve.colis}</Link>
        </div>
        {colis && <StatutBadge statut={colis.statut} />}
      </div>

      <div className="grid grid-cols-2 gap-3">
        <div className="rounded-xl bg-page p-3">
          <p className="text-[11px] font-bold tracking-wider text-muted uppercase">Montant attendu</p>
          <p className="mt-1 text-xl font-extrabold text-ink">{formatNombre(preuve.montantAttendu)} <span className="text-xs font-semibold text-muted">FCFA</span></p>
        </div>
        <div className={`rounded-xl p-3 ${coches.montant ? 'bg-success-soft' : 'bg-accent-soft'}`}>
          <p className="text-[11px] font-bold tracking-wider text-muted uppercase">Sur la capture</p>
          <p className={`mt-1 text-sm font-bold ${coches.montant ? 'text-success' : 'text-accent-dark'}`}>
            {coches.montant ? 'Montant vérifié' : 'À lire sur l’image'}
          </p>
        </div>
      </div>

      <div>
        <p className="text-[11px] font-bold tracking-wider text-muted uppercase">Points de contrôle</p>
        <ul className="mt-2 divide-y divide-dashed divide-line">
          {liste.map((c) => (
            <li key={c.label} className="py-2.5">
              <div className="flex items-start gap-3">
                {c.manuel ? (
                  // Zone de 44 px autour de la case, pour le pouce
                  <label className="-m-3 flex shrink-0 cursor-pointer p-3">
                    <input
                      type="checkbox"
                      aria-label={`${c.label} vérifié sur la capture`}
                      checked={c.ok}
                      onChange={(e) => setCoches((x) => ({ ...x, [c.cle]: e.target.checked }))}
                      className="mt-0.5 size-5 shrink-0 cursor-pointer rounded accent-[var(--color-brand)]"
                    />
                  </label>
                ) : (
                  <span className={`mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-md ${c.ok ? 'bg-brand text-white' : c.bloquant ? 'bg-danger text-white' : 'bg-accent text-white'}`}>
                    {c.ok ? <Check className="size-3.5" strokeWidth={3} /> : <span className="text-xs font-bold">!</span>}
                  </span>
                )}
                <div className="min-w-0 flex-1 sm:flex sm:items-center sm:justify-between sm:gap-3">
                  <span className="text-sm text-muted">{c.label}</span>
                  <span className="flex flex-wrap items-center gap-2 text-sm font-semibold text-ink sm:justify-end">
                    <span className={c.mono ? 'font-mono text-xs' : ''}>{c.valeur}</span>
                    {c.note && <span className="text-xs font-normal text-muted">({c.note})</span>}
                    {c.badge && (
                      <span className={`rounded-full px-2 py-0.5 text-[11px] font-bold ${c.ok ? 'bg-success-soft text-success' : 'bg-danger-soft text-danger'}`}>{c.badge}</span>
                    )}
                  </span>
                </div>
              </div>
              {!c.ok && c.alerte && <p className={`mt-1 ml-8 text-xs ${c.manuel ? 'text-muted' : c.bloquant ? 'text-danger' : 'text-accent-dark'}`}>{c.alerte}</p>}
            </li>
          ))}
        </ul>
      </div>

      {blocage && (
        <div className="flex gap-3 rounded-xl border border-accent/40 bg-accent-soft p-3 text-sm text-accent-dark">
          <AlertTriangle className="mt-0.5 size-5 shrink-0" />
          <p><b>Validation bloquée</b> · {blocage.alerte} Refusez la preuve avec le motif adapté.</p>
        </div>
      )}

      <div className="space-y-3 border-t border-line pt-4">
        <SelectField
          label="Motif en cas de refus (envoyé au client)"
          value={motif}
          onChange={(e) => {
            setMotif(e.target.value)
            setErreurMotif('')
          }}
          error={motif === 'AUTRE' ? undefined : erreurMotif}
        >
          <option value="">Choisir un motif…</option>
          {PAIEMENT.motifsRefus.map((m) => <option key={m}>{m}</option>)}
          <option value="AUTRE">Autre…</option>
        </SelectField>
        {motif === 'AUTRE' && (
          <TextField label="Précisez le motif" value={autre} onChange={(e) => { setAutre(e.target.value); setErreurMotif('') }} error={erreurMotif} />
        )}
        <label className="flex min-h-11 cursor-pointer items-center gap-3 text-sm">
          <input type="checkbox" checked={prevenir} onChange={(e) => setPrevenir(e.target.checked)} className="size-5 shrink-0 accent-[var(--color-success)]" />
          Prévenir le client sur WhatsApp
        </label>
        <div className="grid gap-2 sm:grid-cols-[auto_1fr]">
          <button type="button" onClick={refuser} disabled={envoi} className="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-danger-soft px-5 text-sm font-semibold text-danger hover:opacity-90 disabled:opacity-60">
            <XCircle className="size-4" /> Refuser avec motif
          </button>
          <button
            type="button"
            disabled={!!blocage || aCocher.length > 0 || envoi}
            onClick={() => onDecider({ decision: 'VALIDE', prevenir, colis })}
            className="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-success px-5 text-sm font-semibold text-white hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-40"
          >
            <Check className="size-4" /> Valider le paiement · {formatFCFA(preuve.montantAttendu)}
          </button>
        </div>
        <AlerteErreur>{erreur}</AlerteErreur>
        {!blocage && aCocher.length > 0 && (
          <p className="text-center text-xs text-muted">Cochez après lecture de la capture : {aCocher.map((c) => c.label.toLowerCase()).join(', ')}.</p>
        )}
        <p className="text-center text-xs text-muted">
          Enregistré au nom de {utilisateur.nom} ({utilisateur.agence}). Après validation, le client est prévenu qu’il peut retirer son colis.
        </p>
      </div>
    </section>
  )
}

export default function ValiderPaiements() {
  const [params, setParams] = useSearchParams()
  const { utilisateur } = useAuth()
  // Preuves en attente, envoyées par le contrôleur (rechargées après chaque décision)
  const file = usePage().props.preuves
  const [resultat, setResultat] = useState(null)
  const [envoi, setEnvoi] = useState(false)
  const [erreur, setErreur] = useState('')

  const demande = params.get('colis')
  const choisie = file.find((p) => p.colis === demande)
  // Sur ordinateur, la première preuve est ouverte d'office ; sur téléphone, on part de la liste
  const active = choisie ?? file[0]

  const choisir = (p) => setParams({ colis: p.colis })

  const decider = async ({ decision, motif, prevenir, colis }) => {
    const preuve = active
    const whatsapp = ongletWhatsAppEnAttente(prevenir)
    setEnvoi(true)
    setErreur('')
    try {
      // Le serveur enregistre la décision (admin, agence, date), met à jour le colis et bloque l'ID de transaction
      if (decision === 'VALIDE') await envoyer(`/admin/preuves/${preuve.id}/valider`)
      else await envoyer(`/admin/preuves/${preuve.id}/refuser`, { motif })
      setResultat({ decision, motif, preuve })
      whatsapp.envoyer(preuve.client.phone, decision === 'VALIDE' ? messagePaiementValide(colis) : messagePaiementRefuse(colis, motif))
      const reste = file.filter((p) => p.id !== preuve.id)
      setParams(reste[0] ? { colis: reste[0].colis } : {})
      window.scrollTo({ top: 0 })
    } catch (e) {
      whatsapp.annuler()
      setErreur(e.message)
    } finally {
      setEnvoi(false)
    }
  }

  return (
    <>
      <h1 className="text-2xl font-bold text-brand">Validation des paiements</h1>
      <p className="mt-0.5 text-sm text-muted">Vérifiez chaque capture avant de valider. Un ID de transaction ne peut servir qu’une fois.</p>

      {resultat && (
        <div className={`mt-4 flex items-start gap-3 rounded-xl border p-3 text-sm ${resultat.decision === 'VALIDE' ? 'border-success-soft bg-success-soft/60 text-success' : 'border-danger/20 bg-danger-soft text-danger'}`}>
          {resultat.decision === 'VALIDE' ? <CheckCircle2 className="mt-0.5 size-5 shrink-0" /> : <XCircle className="mt-0.5 size-5 shrink-0" />}
          <p className="flex-1">
            <b className="font-mono">{resultat.preuve.colis}</b> ·{' '}
            {resultat.decision === 'VALIDE' ? `paiement validé (${formatFCFA(resultat.preuve.montantAttendu)})` : `preuve refusée · ${resultat.motif}`} · par {utilisateur.nom}
          </p>
          <button type="button" onClick={() => setResultat(null)} aria-label="Masquer"><X className="size-4" /></button>
        </div>
      )}

      {file.length === 0 ? (
        <div className="mt-5 flex flex-col items-center rounded-2xl border border-line bg-white px-6 py-16 text-center shadow-card">
          <CircleCheckBig className="size-10 text-success" />
          <p className="mt-3 font-bold text-ink">Toutes les preuves sont traitées</p>
          <p className="mt-1 text-sm text-muted">Les nouvelles preuves envoyées par les clients apparaîtront ici.</p>
        </div>
      ) : (
        <div className="mt-5 grid gap-4 lg:grid-cols-[280px_minmax(0,1fr)] lg:items-start">
          {/* File d'attente — cachée sur téléphone quand une preuve est ouverte */}
          <section className={`${carte} ${choisie ? 'hidden lg:block' : ''}`}>
            <div className="flex items-center justify-between">
              <h2 className="font-bold text-ink">File d’attente</h2>
              <span className="rounded-full bg-accent-soft px-2.5 py-0.5 text-xs font-bold text-accent-dark">{file.length}</span>
            </div>
            <ul className="mt-3 space-y-2">
              {file.map((p) => {
                const ouverte = active?.id === p.id
                return (
                  <li key={p.id}>
                    <button
                      type="button"
                      onClick={() => choisir(p)}
                      className={`w-full rounded-xl border p-3 text-left transition-colors ${
                        p.doublon ? 'border-danger/30 bg-danger-soft/50' : 'border-line bg-white hover:bg-page'
                      } ${ouverte ? 'ring-2 ring-brand lg:ring-2' : ''}`}
                    >
                      <div className="flex items-start justify-between gap-2">
                        <span className="truncate text-sm font-bold text-ink">{p.client.nom}</span>
                        <span className="shrink-0 text-[11px] text-muted">{ilYa(p.envoyeLe)}</span>
                      </div>
                      <p className="font-mono text-xs text-muted">{p.colis}</p>
                      <div className="mt-2 flex items-center justify-between gap-2">
                        {p.doublon ? (
                          <span className="inline-flex items-center gap-1 rounded-full bg-danger-soft px-2 py-0.5 text-[11px] font-bold text-danger">
                            <AlertTriangle className="size-3" /> Doublon suspect
                          </span>
                        ) : (
                          <span className={`rounded-full px-2 py-0.5 text-[11px] font-bold ${OPERATEUR[p.capture.operateur].pastille}`}>
                            {OPERATEUR[p.capture.operateur].nom}
                          </span>
                        )}
                        <span className="text-sm font-bold text-ink">{formatNombre(p.montantAttendu)} FCFA</span>
                      </div>
                    </button>
                  </li>
                )
              })}
            </ul>
          </section>

          {/* Preuve ouverte — sur téléphone, seulement après avoir choisi dans la liste */}
          {active && (
            <div className={`min-w-0 space-y-4 ${choisie ? '' : 'hidden lg:block'}`}>
              <button type="button" onClick={() => setParams({})} className="inline-flex h-11 items-center gap-1.5 text-sm font-semibold text-brand lg:hidden">
                <ArrowLeft className="size-4" /> File d’attente ({file.length})
              </button>
              <div className="grid gap-4 xl:grid-cols-[300px_minmax(0,1fr)] xl:items-start">
                <Capture preuve={active} />
                {/* key : remet le formulaire à zéro quand on change de preuve */}
                <Verification key={active.id} preuve={active} onDecider={decider} envoi={envoi} erreur={erreur} />
              </div>
            </div>
          )}
        </div>
      )}
    </>
  )
}
