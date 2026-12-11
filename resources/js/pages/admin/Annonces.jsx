import { useMemo, useState } from 'react'
import { usePage } from '@inertiajs/react'
import { Link } from '../../navigation'
import { Inbox, MessageCircle, PackagePlus, Plane, Search, Ship } from 'lucide-react'
import { FretBadge } from '../../components/Badges'
import { ilYa, formatTelephone } from '../../utils/format'
import { lienWhatsApp } from '../../utils/whatsapp'

const ONGLETS = [
  ['EN_ATTENTE', 'En attente'],
  ['RECU', 'Reçues'],
  ['ANNULEE', 'Annulées'],
  ['TOUTES', 'Toutes'],
]

/** Annonce renvoyée par l'API → forme utilisée par l'écran */
const versEcran = (a) => ({ ...a, id: a.code, suivi: a.suivi ?? '', client: { ...a.client, phone: a.client.telephone } })

const STATUT = {
  EN_ATTENTE: { label: 'En attente', cls: 'bg-accent-soft text-accent-dark' },
  RECU: { label: 'Reçue', cls: 'bg-success-soft text-success' },
  ANNULEE: { label: 'Annulée', cls: 'bg-slate-100 text-slate-500' },
}

function CarteAnnonce({ annonce: a }) {
  const s = STATUT[a.statut]
  const message = `Bonjour ${a.client.nom.split(' ')[0]}, au sujet de votre annonce « ${a.description} » (${a.id}) : `
  return (
    <li className="rounded-2xl border border-line bg-white p-4 shadow-card md:p-5">
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-2">
            <span className="font-mono text-xs font-bold text-muted">{a.id}</span>
            <FretBadge fret={a.fret} />
            <span className={`rounded-full px-2 py-0.5 text-xs font-semibold ${s.cls}`}>{s.label}</span>
          </div>
          <h3 className="mt-1.5 font-bold text-ink">{a.description}</h3>
          <p className="text-sm text-muted">
            {a.cartons} carton{a.cartons > 1 ? 's' : ''}
            {a.fournisseur && ` · ${a.fournisseur}`} · retrait {a.agence}
          </p>
        </div>
        <span className="shrink-0 text-xs text-muted">{ilYa(a.creeLe)}</span>
      </div>

      <div className="mt-3 grid gap-3 rounded-xl bg-page p-3 text-sm sm:grid-cols-2">
        <div className="min-w-0">
          <p className="text-xs text-muted">Client</p>
          <p className="truncate font-semibold text-ink">
            {a.client.nom} · <span className="font-mono text-xs">{a.client.code}</span>
          </p>
          <p className="text-xs text-muted">+237 {formatTelephone(a.client.phone)}</p>
        </div>
        <div>
          <p className="text-xs text-muted">N° de suivi fournisseur</p>
          {a.suivi ? (
            <p className="font-mono font-bold text-ink">{a.suivi}</p>
          ) : (
            <p className="text-muted italic">Non renseigné · repérer le colis avec le code {a.client.code}</p>
          )}
        </div>
      </div>

      {a.statut === 'EN_ATTENTE' && (
        <div className="mt-3 grid grid-cols-[1fr_auto] gap-2">
          <Link
            to={`/admin/expeditions/nouvelle?annonce=${a.id}`}
            className="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-brand px-4 text-sm font-semibold text-white hover:bg-brand-dark"
          >
            <PackagePlus className="size-4" /> Colis reçu · créer l’expédition
          </Link>
          <a
            href={lienWhatsApp(a.client.phone, message)}
            target="_blank"
            rel="noreferrer"
            aria-label={`Écrire à ${a.client.nom} sur WhatsApp`}
            className="inline-flex size-11 items-center justify-center rounded-xl bg-success text-white hover:opacity-90"
          >
            <MessageCircle className="size-5" />
          </a>
        </div>
      )}
      {a.statut === 'RECU' && (
        <Link to={`/admin/colis/${a.colis}`} className="mt-3 inline-block text-sm font-semibold text-brand hover:underline">
          Expédition {a.colis} →
        </Link>
      )}
    </li>
  )
}

export default function Annonces() {
  const [onglet, setOnglet] = useState('EN_ATTENTE')
  const [fret, setFret] = useState(null)
  const [recherche, setRecherche] = useState('')
  // Annonces de tous les clients, envoyées par le contrôleur
  const liste = usePage().props.annonces
  const annonces = useMemo(() => liste.map(versEcran), [liste])

  const q = recherche.trim().toLowerCase()
  const visibles = annonces.filter(
    (a) =>
      (onglet === 'TOUTES' || a.statut === onglet) &&
      (!fret || a.fret === fret) &&
      (!q ||
        a.suivi.toLowerCase().includes(q) ||
        a.client.nom.toLowerCase().includes(q) ||
        a.client.code.toLowerCase().includes(q) ||
        a.description.toLowerCase().includes(q)),
  )

  return (
    <>
      <h1 className="text-2xl font-bold text-brand">Annonces de colis</h1>
      <p className="mt-0.5 text-sm text-muted">
        Colis annoncés par les clients. À la réception en Chine, retrouvez l’annonce et créez l’expédition.
      </p>

      {/* Recherche : l'agent tape le n° de suivi inscrit sur le carton reçu */}
      <div className="relative mt-5">
        <Search className="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-muted" />
        <input
          type="search"
          value={recherche}
          onChange={(e) => setRecherche(e.target.value)}
          placeholder="N° de suivi du carton, code client (CL-…), nom…"
          className="h-12 w-full rounded-xl border border-line bg-white pr-4 pl-12 shadow-card placeholder:text-slate-400 focus:border-brand focus:ring-3 focus:ring-brand-soft focus:outline-none"
        />
      </div>

      <div className="mt-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div className="-mx-4 flex gap-2 overflow-x-auto px-4 md:mx-0 md:px-0 [&::-webkit-scrollbar]:hidden">
          {ONGLETS.map(([cle, label]) => {
            const n = cle === 'TOUTES' ? annonces.length : annonces.filter((a) => a.statut === cle).length
            const actif = onglet === cle
            return (
              <button
                key={cle}
                type="button"
                onClick={() => setOnglet(cle)}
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

      {visibles.length ? (
        <ul className="mt-4 grid gap-3 xl:grid-cols-2">
          {visibles.map((a) => (
            <CarteAnnonce key={a.id} annonce={a} />
          ))}
        </ul>
      ) : (
        <div className="mt-4 flex flex-col items-center rounded-2xl border border-line bg-white px-6 py-14 text-center shadow-card">
          <Inbox className="size-8 text-muted" />
          <p className="mt-2 font-semibold text-ink">Aucune annonce trouvée</p>
          <p className="mt-1 max-w-sm text-sm text-muted">
            Un colis reçu sans annonce ? Créez directement l’expédition avec le code client inscrit sur le carton.
          </p>
          <Link to="/admin/expeditions/nouvelle" className="mt-5 inline-flex h-11 items-center gap-2 rounded-xl bg-brand px-4 text-sm font-semibold text-white hover:bg-brand-dark">
            <PackagePlus className="size-4" /> Nouvelle expédition
          </Link>
        </div>
      )}
    </>
  )
}
