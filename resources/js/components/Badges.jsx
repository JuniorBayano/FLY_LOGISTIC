import { Plane, Ship, Sparkles } from 'lucide-react'
import { formatNombre } from '../utils/format'
import { ETAPES } from '../utils/statuts'

const PAIEMENT = {
  A_PAYER: { label: 'À payer', cls: 'bg-accent-soft text-accent-dark' },
  PREUVE_ENVOYEE: { label: 'Preuve envoyée', cls: 'bg-sky-soft text-brand' },
  REFUSE: { label: 'Preuve refusée', cls: 'bg-danger-soft text-danger' },
  PAYE: { label: 'Payé', cls: 'bg-success-soft text-success' },
}

/** montant (facultatif) : affiché à côté du statut tant que ce n'est pas payé, comme sur la maquette admin */
export function PaiementBadge({ statut, montant }) {
  const p = PAIEMENT[statut]
  const avecMontant = montant != null && statut !== 'PAYE'
  return (
    <span className={`rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap ${p.cls}`}>
      {p.label}
      {avecMontant && ` · ${formatNombre(montant)}`}
    </span>
  )
}

const STATUT = {
  RECU_CHINE: 'bg-slate-100 text-slate-700',
  EN_TRANSIT: 'bg-sky-soft text-brand',
  DEDOUANEMENT: 'bg-violet-soft text-violet',
  PRET_RETRAIT: 'bg-success-soft text-success',
  RETIRE: 'bg-slate-100 text-slate-500',
}

/** Badge de l'étape d'un colis, avec une pastille de couleur */
export function StatutBadge({ statut, className = '' }) {
  const etape = ETAPES.find((e) => e.key === statut)
  return (
    <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap ${STATUT[statut]} ${className}`}>
      <span className="size-1.5 rounded-full bg-current" />
      {etape.label}
    </span>
  )
}

export function FretBadge({ fret }) {
  const aerien = fret === 'AERIEN'
  const Icon = aerien ? Plane : Ship
  return (
    <span className="inline-flex items-center gap-1 rounded-full bg-sky-soft px-2 py-0.5 text-xs font-semibold text-brand">
      <Icon className="size-3.5" aria-hidden />
      {aerien ? 'Aérien' : 'Maritime'}
    </span>
  )
}

/** Colis spécial : prix par unité fixé par l'admin ; title = ce qu'il contient */
export function SpecialBadge({ contenu, className = '' }) {
  return (
    <span title={contenu ?? undefined} className={`inline-flex items-center gap-1 rounded-full bg-violet-soft px-2 py-0.5 text-xs font-semibold whitespace-nowrap text-violet ${className}`}>
      <Sparkles className="size-3" /> Spécial
    </span>
  )
}
