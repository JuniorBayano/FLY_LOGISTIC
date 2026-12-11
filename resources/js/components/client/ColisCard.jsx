import { Link } from '../../navigation'
import { FretBadge, PaiementBadge, SpecialBadge } from '../Badges'
import Stepper from '../Stepper'
import { formatFCFA, formatQuantite } from '../../utils/format'
import { resteAPayer } from '../../utils/statuts'

/** Bouton d'action selon la situation du colis */
function Action({ colis }) {
  const base = 'inline-flex h-10 items-center justify-center rounded-xl px-4 text-sm font-semibold transition-colors'
  if (resteAPayer(colis))
    return <Link to={`/colis/${colis.code}`} className={`${base} bg-accent text-white hover:bg-accent-dark`}>Voir & payer</Link>
  if (colis.statut === 'RETIRE')
    return <Link to={`/colis/${colis.code}/probleme`} className={`${base} bg-brand-soft text-brand hover:bg-sky-soft`}>Signaler un problème</Link>
  return <Link to={`/colis/${colis.code}`} className={`${base} bg-brand-soft text-brand hover:bg-sky-soft`}>Détails</Link>
}

export default function ColisCard({ colis }) {
  const retire = colis.statut === 'RETIRE'
  const trajet = retire
    ? `${formatQuantite(colis.quantite, colis.fret, colis.unite)} · retiré le ${colis.retireLe}`
    : `${formatQuantite(colis.quantite, colis.fret, colis.unite)} · ${colis.depart} → ${colis.arrivee}`

  return (
    <article
      className={`rounded-2xl border p-4 shadow-card lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)_auto] lg:items-center lg:gap-8 lg:p-5 ${
        retire ? 'border-success-soft bg-[#f6fcf8]' : 'border-line bg-white'
      }`}
    >
      {/* Identité du colis */}
      <div className="min-w-0">
        <div className="flex items-center justify-between gap-2 lg:justify-start">
          <div className="flex items-center gap-2">
            <span className="font-mono text-sm font-bold text-ink">{colis.code}</span>
            <FretBadge fret={colis.fret} />
            {colis.special && <SpecialBadge contenu={colis.contenu} />}
          </div>
          <span className="lg:hidden"><PaiementBadge statut={colis.paiement} /></span>
        </div>
        <h3 className="mt-2 font-bold text-ink lg:text-lg">{colis.description}</h3>
        <p className="mt-0.5 text-sm text-muted">{trajet}</p>
      </div>

      {/* Avancement */}
      <div className="mt-4 lg:mt-0">
        <Stepper statut={colis.statut} />
      </div>

      {/* Montant et action */}
      <div className="mt-4 flex items-center justify-between gap-3 border-t border-line pt-4 lg:mt-0 lg:flex-col lg:items-end lg:border-0 lg:pt-0">
        <div className="lg:text-right">
          <span className="hidden lg:inline-block"><PaiementBadge statut={colis.paiement} /></span>
          <p className="text-lg font-bold text-ink lg:mt-1.5 lg:text-xl">{formatFCFA(colis.montant)}</p>
        </div>
        <Action colis={colis} />
      </div>
    </article>
  )
}
