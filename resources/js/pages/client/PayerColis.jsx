import { useState } from 'react'
import { Link, Navigate, useParams } from '../../navigation'
import { ArrowLeft, CheckCircle2, ImagePlus, MessageCircle, RefreshCw, Trash2, XCircle } from 'lucide-react'
import CopyButton from '../../components/CopyButton'
import { FretBadge } from '../../components/Badges'
import { AlerteErreur, PhoneField, SubmitButton, TextField } from '../../components/Fields'
import { envoyer as envoyerAuServeur } from '../../api/client'
import { useAuth } from '../../auth/contexte'
import { useConfiguration } from '../../configuration/contexte'
import { useColisClient } from '../../api/colis'
import Chargement from '../../components/Chargement'
import { formatFCFA, formatNombre, formatTelephone } from '../../utils/format'
import { preparerPhoto } from '../../utils/images'
import { resteAPayer } from '../../utils/statuts'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'
const TAILLE_MAX = 5 * 1024 * 1024 // 5 Mo

// Couleurs des opérateurs, pour que le client reconnaisse tout de suite le sien
const STYLE_OPERATEUR = {
  ORANGE_MONEY: { pastille: 'bg-[#ff7900] text-white', initiales: 'OM' },
  MTN_MOMO: { pastille: 'bg-[#ffcb05] text-[#00387b]', initiales: 'MoMo' },
}

const taille = (octets) =>
  octets < 1024 * 1024
    ? `${Math.max(1, Math.round(octets / 1024))} Ko`
    : `${(octets / 1024 / 1024).toFixed(1).replace('.', ',')} Mo`

function Etape({ numero, titre, children }) {
  return (
    <section className={carte}>
      <div className="flex items-center gap-3">
        <span className="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand text-sm font-bold text-white">
          {numero}
        </span>
        <h2 className="font-bold text-ink">{titre}</h2>
      </div>
      <div className="mt-4">{children}</div>
    </section>
  )
}

/** Zone d'envoi de la capture d'écran, avec aperçu */
function Capture({ capture, onChange, erreur }) {
  // Réinitialise le champ pour pouvoir choisir à nouveau le même fichier
  const choisir = (e) => {
    onChange(e.target.files[0])
    e.target.value = ''
  }

  if (capture) {
    const fichier = capture.fichier
    return (
      <div>
        <p className="mb-1.5 text-sm font-semibold">Capture du paiement</p>
        <div className="flex items-center gap-3 rounded-xl border border-line bg-page p-3">
          <img src={capture.url} alt="Aperçu de la capture" className="h-20 w-16 shrink-0 rounded-lg object-cover" />
          <div className="min-w-0 flex-1">
            <p className="truncate text-sm font-semibold">{fichier.name}</p>
            <p className="text-xs text-muted">{taille(fichier.size)}</p>
            <div className="mt-2 flex gap-2">
              <label className="inline-flex h-11 cursor-pointer items-center gap-1.5 rounded-lg bg-brand-soft px-3 text-sm font-semibold text-brand hover:bg-sky-soft">
                <RefreshCw className="size-3.5" /> Changer
                <input type="file" accept="image/*" className="sr-only" onChange={choisir} />
              </label>
              <button
                type="button"
                onClick={() => onChange(null)}
                className="inline-flex h-11 items-center gap-1.5 rounded-lg bg-danger-soft px-3 text-sm font-semibold text-danger"
              >
                <Trash2 className="size-3.5" /> Retirer
              </button>
            </div>
          </div>
        </div>
      </div>
    )
  }

  return (
    <div>
      <p className="mb-1.5 text-sm font-semibold">Capture du paiement</p>
      <label
        className={`flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-4 py-7 text-center transition-colors hover:bg-brand-soft/50 ${
          erreur ? 'border-danger bg-danger-soft/40' : 'border-line bg-page'
        }`}
      >
        <span className="flex size-12 items-center justify-center rounded-full bg-white text-brand shadow-card">
          <ImagePlus className="size-6" />
        </span>
        <span className="mt-3 text-sm font-semibold text-brand">Ajouter la capture d’écran</span>
        <span className="mt-0.5 text-xs text-muted">Photo ou capture du message de confirmation.</span>
        <input type="file" accept="image/*" className="sr-only" onChange={choisir} />
      </label>
      {erreur && <p className="mt-1.5 text-sm text-danger">{erreur}</p>}
    </div>
  )
}

function PayerColisContenu({ code, colis }) {
  const { utilisateur } = useAuth()
  const { PAIEMENT } = useConfiguration()
  const [operateur, setOperateur] = useState('ORANGE_MONEY')
  const [transaction, setTransaction] = useState('')
  const [payeur, setPayeur] = useState(formatTelephone(utilisateur.telephone))
  const [capture, setCapture] = useState(null) // { fichier, url d'aperçu }
  const [erreurs, setErreurs] = useState({})
  const [envoye, setEnvoye] = useState(false)
  const [envoi, setEnvoi] = useState(false)
  const [erreurServeur, setErreurServeur] = useState('')

  // Rien à payer (ou colis inconnu) : retour au détail, qui explique la situation.
  // Après l'envoi, le colis passe à « preuve envoyée » : on garde alors la confirmation affichée.
  if (!envoye && (!colis || !resteAPayer(colis))) return <Navigate to={`/colis/${code}`} replace />

  const op = PAIEMENT.operateurs[operateur]

  // Le message d'erreur d'un champ disparaît dès que le client le corrige
  const effacerErreur = (champ) => setErreurs((e) => ({ ...e, [champ]: undefined }))

  // La photo est réduite en JPEG dans le téléphone avant l'envoi (utils/images)
  const choisirFichier = async (choisi) => {
    let f = choisi
    if (f) {
      try {
        f = await preparerPhoto(f)
      } catch (err) {
        setErreurs((e) => ({ ...e, fichier: err.message }))
        return
      }
      if (f.size > TAILLE_MAX) {
        setErreurs((e) => ({ ...e, fichier: 'Image trop lourde (5 Mo maximum).' }))
        return
      }
    }
    effacerErreur('fichier')
    if (capture) URL.revokeObjectURL(capture.url)
    setCapture(f ? { fichier: f, url: URL.createObjectURL(f) } : null)
  }

  const envoyer = async (e) => {
    e.preventDefault()
    const next = {}
    if (transaction.trim().length < 6) next.transaction = 'Recopiez le code de transaction reçu par SMS.'
    if (payeur.replace(/\D/g, '').length !== 9) next.payeur = 'Entrez les 9 chiffres du numéro.'
    if (!capture) next.fichier = 'Ajoutez la capture de votre paiement.'
    setErreurs(next)
    setErreurServeur('')
    if (Object.keys(next).length) return
    // Le serveur range la capture, crée la preuve (PP-…) et passe le colis à « preuve envoyée »
    setEnvoi(true)
    try {
      await envoyerAuServeur(`/colis/${encodeURIComponent(colis.code)}/preuves`, {
        operateur,
        transaction: transaction.trim(),
        payeur: payeur.replace(/\D/g, ''),
        fichier: capture.fichier,
      })
      setEnvoye(true)
      window.scrollTo({ top: 0 })
    } catch (err) {
      setErreurs(err.champs)
      if (!Object.keys(err.champs).length) setErreurServeur(err.message)
    } finally {
      setEnvoi(false)
    }
  }

  /* ---------- Confirmation après envoi ---------- */
  if (envoye) {
    return (
      <div className="mx-auto max-w-lg py-6 text-center md:py-12">
        <span className="mx-auto flex size-16 items-center justify-center rounded-full bg-success-soft text-success">
          <CheckCircle2 className="size-9" />
        </span>
        <h1 className="mt-5 text-2xl font-bold text-brand">Preuve envoyée</h1>
        <p className="mt-2 text-muted">
          Nous vérifions votre paiement de <b className="text-ink">{formatFCFA(colis.montant)}</b> pour le colis{' '}
          <span className="font-mono font-semibold text-ink">{colis.code}</span>.
        </p>
        <div className="mt-6 flex items-start gap-3 rounded-2xl bg-sky-soft p-4 text-left text-sm text-brand">
          <MessageCircle className="mt-0.5 size-5 shrink-0" />
          <p>Vous serez prévenu sur WhatsApp dès que le paiement est validé. Vous pourrez alors retirer votre colis.</p>
        </div>
        <div className="mt-8 grid gap-2 sm:grid-cols-2">
          <Link to={`/colis/${colis.code}`} className="inline-flex h-12 items-center justify-center rounded-xl bg-brand font-semibold text-white hover:bg-brand-dark">
            Voir mon colis
          </Link>
          <Link to="/mes-colis" className="inline-flex h-12 items-center justify-center rounded-xl bg-brand-soft font-semibold text-brand hover:bg-sky-soft">
            Mes colis
          </Link>
        </div>
      </div>
    )
  }

  /* ---------- Formulaire de paiement ---------- */
  return (
    <div className="mx-auto max-w-5xl">
      <Link to={`/colis/${colis.code}`} className="inline-flex h-11 items-center gap-1.5 text-sm font-semibold text-brand hover:underline">
        <ArrowLeft className="size-4" /> Retour au colis
      </Link>
      <h1 className="mt-3 text-2xl font-bold text-brand md:text-3xl">Payer mon colis</h1>

      <div className="mt-5 grid gap-4 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start lg:gap-6">
        {/* Récapitulatif : en haut sur smartphone, à droite sur ordinateur */}
        <aside className="rounded-2xl bg-brand p-4 text-white shadow-card md:p-5 lg:sticky lg:top-24 lg:order-2">
          <div className="flex items-center justify-between gap-3">
            <span className="font-mono text-sm font-bold text-brand-soft">{colis.code}</span>
            <span className="[&>span]:bg-white/15 [&>span]:text-white"><FretBadge fret={colis.fret} /></span>
          </div>
          <p className="mt-1 font-semibold">{colis.description}</p>
          <div className="mt-4 flex items-end justify-between gap-3 border-t border-white/15 pt-4">
            <span className="text-sm text-brand-soft">Montant à payer</span>
            <span className="text-2xl font-extrabold md:text-3xl">
              {formatNombre(colis.montant)} <span className="text-sm font-semibold text-brand-soft">FCFA</span>
            </span>
          </div>
        </aside>

        <form onSubmit={envoyer} noValidate className="space-y-4 lg:order-1">
          {colis.paiement === 'REFUSE' && (
            <div className="flex gap-3 rounded-2xl bg-danger-soft p-4 text-sm text-danger">
              <XCircle className="mt-0.5 size-5 shrink-0" />
              <p><b>Votre précédente preuve a été refusée</b> · Motif : {colis.motifRefus}. Merci d’en envoyer une nouvelle.</p>
            </div>
          )}

          <Etape numero="1" titre="Choisissez votre moyen de paiement">
            <div className="grid grid-cols-2 gap-3">
              {Object.entries(PAIEMENT.operateurs).map(([cle, o]) => {
                const choisi = operateur === cle
                return (
                  <button
                    key={cle}
                    type="button"
                    onClick={() => setOperateur(cle)}
                    aria-pressed={choisi}
                    className={`flex flex-col items-center gap-2 rounded-xl border-2 p-3 transition-colors sm:flex-row sm:gap-3 ${
                      choisi ? 'border-brand bg-brand-soft' : 'border-line bg-white hover:bg-page'
                    }`}
                  >
                    <span className={`flex h-10 min-w-10 items-center justify-center rounded-lg px-1.5 text-xs font-extrabold ${STYLE_OPERATEUR[cle].pastille}`}>
                      {STYLE_OPERATEUR[cle].initiales}
                    </span>
                    <span className="text-sm font-semibold text-ink">{o.nom}</span>
                  </button>
                )
              })}
            </div>
          </Etape>

          <Etape numero="2" titre={`Envoyez ${formatFCFA(colis.montant)} par ${op.nom}`}>
            <dl className="divide-y divide-line rounded-xl border border-line">
              <div className="flex items-center justify-between gap-3 p-3">
                <div>
                  <dt className="text-xs text-muted">Numéro {op.nom}</dt>
                  <dd className="font-mono text-lg font-bold text-ink">{formatTelephone(op.numero)}</dd>
                </div>
                <CopyButton texte={op.numero} />
              </div>
              <div className="flex items-center justify-between gap-3 p-3">
                <div>
                  <dt className="text-xs text-muted">Montant exact</dt>
                  <dd className="text-lg font-bold text-ink">{formatFCFA(colis.montant)}</dd>
                </div>
                <CopyButton texte={String(colis.montant)} />
              </div>
              <div className="p-3">
                <dt className="text-xs text-muted">Nom du compte</dt>
                <dd className="font-bold text-ink">{PAIEMENT.nomCompte}</dd>
              </div>
            </dl>
            <p className="mt-3 text-sm text-muted">
              Vérifiez que le nom <b className="text-ink">{PAIEMENT.nomCompte}</b> s’affiche avant de confirmer le transfert.
            </p>
          </Etape>

          <Etape numero="3" titre="Envoyez la preuve du paiement">
            <div className="space-y-4">
              <TextField
                label="Code de transaction"
                placeholder="Ex. PP261004.0941.A7731"
                autoCapitalize="characters"
                autoComplete="off"
                hint={`Il figure dans le SMS de confirmation ${op.nom}.`}
                value={transaction}
                onChange={(e) => { setTransaction(e.target.value.toUpperCase()); effacerErreur('transaction') }}
                error={erreurs.transaction}
              />
              <PhoneField
                label="Numéro qui a payé"
                hint="Modifiez-le si le paiement a été fait depuis un autre numéro."
                value={payeur}
                onChange={(v) => { setPayeur(v); effacerErreur('payeur') }}
                error={erreurs.payeur}
              />
              <Capture capture={capture} onChange={choisirFichier} erreur={erreurs.fichier} />
            </div>
          </Etape>

          <AlerteErreur>{erreurServeur}</AlerteErreur>
          <SubmitButton disabled={envoi}>{envoi ? 'Envoi…' : 'Envoyer ma preuve de paiement'}</SubmitButton>
          <p className="text-center text-xs text-muted">Votre paiement sera vérifié par notre équipe. Vous serez prévenu sur WhatsApp.</p>
        </form>
      </div>
    </div>
  )
}

export default function PayerColis() {
  const { code } = useParams()
  const { donnees, erreur, introuvable } = useColisClient(code)
  if (introuvable) return <Navigate to="/mes-colis" replace />
  if (!donnees) return <Chargement erreur={erreur} />
  return <PayerColisContenu code={code} colis={donnees} />
}
