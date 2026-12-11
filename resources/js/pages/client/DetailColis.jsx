import { Link, useParams } from '../../navigation'
import {
  AlertTriangle, ArrowLeft, Check, CheckCircle2, Clock, IdCard, MapPin, MessageCircle, PackageSearch, XCircle,
} from 'lucide-react'
import { FretBadge, PaiementBadge, SpecialBadge } from '../../components/Badges'
import { useConfiguration } from '../../configuration/contexte'
import { useColisClient } from '../../api/colis'
import BoutonsFacture from '../../components/BoutonsFacture'
import Chargement from '../../components/Chargement'
import { formatDate, formatDateHeure, formatFCFA, formatNombre, formatQuantite, libelleUnite } from '../../utils/format'
import { ETAPES, indexEtape } from '../../utils/statuts'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'
const titreCarte = 'text-[11px] font-bold tracking-wider text-muted uppercase'

/** Phrase simple qui explique au client où en est son colis */
function messageStatut(c) {
  switch (c.statut) {
    case 'RECU_CHINE':
      return 'Votre colis est arrivé à notre entrepôt en Chine. Il partira très bientôt.'
    case 'EN_TRANSIT':
      return c.fret === 'AERIEN'
        ? 'Votre colis est en vol vers le Cameroun.'
        : `Votre colis est en mer vers le Cameroun${c.arriveeEstimee ? ` · arrivée dans ${c.arriveeEstimee}` : ''}.`
    case 'DEDOUANEMENT':
      return 'Votre colis est arrivé au Cameroun et passe la douane.'
    case 'PRET_RETRAIT':
      return `Votre colis vous attend à l’agence ${c.arrivee}.`
    default:
      return `Colis retiré le ${c.retireLe}. Merci de votre confiance !`
  }
}

/* ---------- Suivi : frise verticale avec dates et lieux ---------- */
function Suivi({ colis }) {
  const courant = indexEtape(colis.statut)
  const termine = colis.statut === 'RETIRE'

  return (
    <section className={carte}>
      <h2 className={titreCarte}>Suivi du colis</h2>
      <ol className="mt-4">
        {ETAPES.map((e, i) => {
          const passe = i < courant || termine
          const actuel = i === courant && !termine
          const evenement = colis.historique.find((h) => h.statut === e.key)
          const dernier = i === ETAPES.length - 1
          return (
            <li key={e.key} className="relative flex gap-4 pb-6 last:pb-0">
              {!dernier && (
                <span className={`absolute top-6 bottom-0 left-[11px] w-0.5 ${i < courant ? 'bg-brand' : 'bg-brand-soft'}`} />
              )}
              <span
                className={`relative z-10 mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full ${
                  passe
                    ? 'bg-brand text-white'
                    : actuel
                      ? 'border-[3px] border-brand bg-white ring-4 ring-sky-soft'
                      : 'border-2 border-brand-soft bg-white'
                }`}
              >
                {passe && <Check className="size-3.5" strokeWidth={3} />}
              </span>
              <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-2">
                  <p className={`font-semibold ${passe || actuel ? 'text-ink' : 'text-muted'}`}>{e.label}</p>
                  {actuel && (
                    <span className="rounded-full bg-sky-soft px-2 py-0.5 text-[11px] font-bold text-brand">En cours</span>
                  )}
                </div>
                {evenement ? (
                  <p className="mt-0.5 text-sm text-muted">
                    {formatDateHeure(evenement.date)} · {evenement.lieu}
                  </p>
                ) : (
                  <p className="mt-0.5 text-sm text-slate-400">À venir</p>
                )}
              </div>
            </li>
          )
        })}
      </ol>
    </section>
  )
}

/* ---------- Paiement : montant, calcul, état et action ---------- */
function Paiement({ colis }) {
  const unite = libelleUnite(colis.unite)
  const brut = colis.quantiteFacturee * colis.tarifApplique
  const arrondi = Math.round(brut) !== colis.montant

  return (
    <section className={carte}>
      <div className="flex items-center justify-between gap-3">
        <h2 className={titreCarte}>Paiement</h2>
        <PaiementBadge statut={colis.paiement} />
      </div>
      <p className={`mt-2 text-3xl font-extrabold ${colis.paiement === 'PAYE' ? 'text-ink' : 'text-accent'}`}>
        {formatNombre(colis.montant)} <span className="text-base font-semibold text-muted">FCFA</span>
      </p>

      <dl className="mt-3 space-y-1.5 rounded-xl bg-page p-3 text-sm">
        <div className="flex justify-between gap-3">
          <dt className="text-muted">{colis.unite === 'PIECE' ? 'Pièces' : colis.fret === 'AERIEN' ? 'Poids' : 'Volume'}</dt>
          <dd className="font-medium">{formatQuantite(colis.quantite, colis.fret, colis.unite)}</dd>
        </div>
        {colis.quantiteFacturee > colis.quantite && (
          <div className="flex justify-between gap-3">
            <dt className="text-muted">Minimum facturé</dt>
            <dd className="font-medium">{formatQuantite(colis.quantiteFacturee, colis.fret, colis.unite)}</dd>
          </div>
        )}
        <div className="flex justify-between gap-3">
          <dt className="text-muted">{colis.special ? 'Prix spécial' : `Tarif ${colis.fret === 'AERIEN' ? 'aérien' : 'maritime'}`}</dt>
          <dd className="font-medium">× {formatNombre(colis.tarifApplique)} FCFA / {unite}</dd>
        </div>
        <div className="flex justify-between gap-3">
          <dt className="text-muted">Frais de transit</dt>
          <dd className="font-medium">Inclus</dd>
        </div>
        {arrondi && <p className="pt-1 text-xs text-muted">Montant arrondi à la centaine supérieure.</p>}
      </dl>

      {colis.paiement === 'A_PAYER' && (
        <>
          <Link
            to={`/colis/${colis.code}/payer`}
            className="mt-4 flex h-12 items-center justify-center rounded-xl bg-accent font-semibold text-white shadow-sm hover:bg-accent-dark"
          >
            Payer {formatFCFA(colis.montant)}
          </Link>
          <p className="mt-2 text-center text-xs text-muted">Orange Money ou MTN MoMo, puis envoi de la capture.</p>
        </>
      )}
      {colis.paiement === 'PREUVE_ENVOYEE' && (
        <div className="mt-4 flex gap-3 rounded-xl bg-sky-soft p-3 text-sm text-brand">
          <Clock className="mt-0.5 size-5 shrink-0" />
          <p>Votre preuve est en cours de vérification. Vous serez prévenu sur WhatsApp.</p>
        </div>
      )}
      {colis.paiement === 'REFUSE' && (
        <>
          <div className="mt-4 flex gap-3 rounded-xl bg-danger-soft p-3 text-sm text-danger">
            <XCircle className="mt-0.5 size-5 shrink-0" />
            <p><b>Preuve refusée</b> · Motif : {colis.motifRefus}</p>
          </div>
          <Link
            to={`/colis/${colis.code}/payer`}
            className="mt-3 flex h-12 items-center justify-center rounded-xl bg-accent font-semibold text-white hover:bg-accent-dark"
          >
            Renvoyer une preuve
          </Link>
        </>
      )}
      {colis.paiement === 'PAYE' && (
        <div className="mt-4 flex gap-3 rounded-xl bg-success-soft p-3 text-sm text-success">
          <CheckCircle2 className="mt-0.5 size-5 shrink-0" />
          <p>Paiement validé. Merci !</p>
        </div>
      )}
      <BoutonsFacture espace="client" code={colis.code} className="mt-3" />
    </section>
  )
}

/* ---------- Retrait : où et quand récupérer le colis ---------- */
function Retrait({ colis }) {
  const { AGENCES, TARIFS } = useConfiguration()
  const agence = AGENCES[colis.arrivee] ?? {}
  return (
    <section className={carte}>
      <h2 className={titreCarte}>Retrait à l’agence</h2>
      <p className="mt-2 text-lg font-bold text-brand">{colis.arrivee}</p>
      <ul className="mt-3 space-y-2.5 text-sm">
        <li className="flex gap-3">
          <MapPin className="mt-0.5 size-4 shrink-0 text-muted" />
          <span>{agence.adresse}</span>
        </li>
        <li className="flex gap-3">
          <Clock className="mt-0.5 size-4 shrink-0 text-muted" />
          <span>{agence.horaires}</span>
        </li>
        <li className="flex gap-3">
          <IdCard className="mt-0.5 size-4 shrink-0 text-muted" />
          <span>Présentez votre CNI. Le paiement doit être validé avant le retrait.</span>
        </li>
      </ul>
      {colis.gratuitJusquau && (
        <div className="mt-4 flex gap-3 rounded-xl bg-accent-soft p-3 text-sm text-accent-dark">
          <AlertTriangle className="mt-0.5 size-5 shrink-0" />
          <p>
            Stockage gratuit jusqu’au <b>{formatDate(colis.gratuitJusquau)}</b>, puis{' '}
            {formatNombre(TARIFS.stockageParJour)} FCFA par jour.
          </p>
        </div>
      )}
    </section>
  )
}

/* ---------- Informations du colis ---------- */
function Infos({ colis }) {
  const lignes = [
    ['Mode', colis.fret === 'AERIEN' ? 'Fret aérien' : 'Fret maritime groupage'],
    [colis.unite === 'PIECE' ? 'Pièces' : colis.fret === 'AERIEN' ? 'Poids' : 'Volume', formatQuantite(colis.quantite, colis.fret, colis.unite)],
    colis.special && ['Colis spécial', colis.contenu],
    ['Cartons', colis.cartons],
    ['Départ', `Entrepôt ${colis.depart}`],
    ['Agence de retrait', colis.arrivee],
    ['Valeur déclarée', formatFCFA(colis.valeurDeclaree)],
  ].filter(Boolean) // la ligne « Colis spécial » n'existe que pour un colis spécial
  return (
    <section className={carte}>
      <h2 className={titreCarte}>Informations</h2>
      <dl className="mt-3 grid gap-x-6 sm:grid-cols-2">
        {lignes.map(([label, valeur]) => (
          <div key={label} className="flex justify-between gap-3 border-b border-line py-2.5 text-sm last:border-0 sm:[&:nth-last-child(2)]:border-0">
            <dt className="text-muted">{label}</dt>
            <dd className="text-right font-semibold">{valeur}</dd>
          </div>
        ))}
      </dl>
    </section>
  )
}

/* ---------- Aide ---------- */
function Aide({ colis }) {
  const { AGENCES } = useConfiguration()
  const numero = AGENCES[colis.arrivee]?.whatsapp
  const message = `Bonjour Fly Logistics, j'ai une question sur mon colis ${colis.code}.`
  return (
    <section className={carte}>
      <h2 className={titreCarte}>Besoin d’aide ?</h2>
      <div className="mt-3 grid grid-cols-2 gap-2">
        <a
          href={`https://wa.me/${numero}?text=${encodeURIComponent(message)}`}
          target="_blank"
          rel="noreferrer"
          className="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-success px-3 text-sm font-semibold text-white hover:opacity-90"
        >
          <MessageCircle className="size-4" /> WhatsApp
        </a>
        <Link
          to={`/colis/${colis.code}/probleme`}
          className="inline-flex h-11 items-center justify-center rounded-xl bg-brand-soft px-3 text-center text-sm font-semibold text-brand hover:bg-sky-soft"
        >
          Signaler un problème
        </Link>
      </div>
    </section>
  )
}

function DetailColisContenu({ code, colis }) {

  if (!colis) {
    return (
      <div className="flex flex-col items-center py-16 text-center">
        <span className="flex size-14 items-center justify-center rounded-2xl bg-brand-soft text-brand">
          <PackageSearch className="size-7" />
        </span>
        <h1 className="mt-4 text-xl font-bold text-ink">Colis introuvable</h1>
        <p className="mt-1 max-w-sm text-sm text-muted">
          Le colis <span className="font-mono font-semibold">{code}</span> n’est pas lié à votre compte.
        </p>
        <Link to="/mes-colis" className="mt-6 inline-flex h-11 items-center rounded-xl bg-brand px-5 text-sm font-semibold text-white">
          Retour à mes colis
        </Link>
      </div>
    )
  }

  const pret = colis.statut === 'PRET_RETRAIT'

  return (
    <>
      <Link to="/mes-colis" className="inline-flex h-11 items-center gap-1.5 text-sm font-semibold text-brand hover:underline">
        <ArrowLeft className="size-4" /> Mes colis
      </Link>

      {/* En-tête */}
      <header className="mt-3">
        <div className="flex items-center gap-2">
          <span className="font-mono text-sm font-bold text-muted">{colis.code}</span>
          <FretBadge fret={colis.fret} />
          {colis.special && <SpecialBadge contenu={colis.contenu} />}
        </div>
        <h1 className="mt-1.5 text-2xl font-bold text-brand md:text-3xl">{colis.description}</h1>
        {colis.special && <p className="mt-1 text-sm text-violet">Contenu : <b>{colis.contenu}</b></p>}
        <p className="mt-1 text-sm text-ink md:text-base">{messageStatut(colis)}</p>
      </header>

      <div className="mt-5 grid gap-4 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start lg:gap-6">
        {/* Colonne principale */}
        <div className="space-y-4">
          {/* Sur smartphone, le paiement et le retrait passent avant le suivi */}
          <div className="space-y-4 lg:hidden">
            <Paiement colis={colis} />
            {pret && <Retrait colis={colis} />}
          </div>
          <Suivi colis={colis} />
          <Infos colis={colis} />
          <div className="lg:hidden">
            <Aide colis={colis} />
          </div>
        </div>

        {/* Colonne de droite (ordinateur) */}
        <aside className="hidden space-y-4 lg:sticky lg:top-24 lg:block">
          <Paiement colis={colis} />
          {pret && <Retrait colis={colis} />}
          <Aide colis={colis} />
        </aside>
      </div>
    </>
  )
}

export default function DetailColis() {
  const { code } = useParams()
  const { donnees, erreur, introuvable } = useColisClient(code)
  if (introuvable) return <DetailColisContenu code={code} colis={null} />
  if (!donnees) return <Chargement erreur={erreur} />
  return <DetailColisContenu code={code} colis={donnees} />
}
