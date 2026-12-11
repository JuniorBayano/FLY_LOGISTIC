import { Link } from '../../navigation'
import { MapPin, Plus } from 'lucide-react'
import ColisCard from '../../components/client/ColisCard'
import { useAuth } from '../../auth/contexte'
import { useMesColis } from '../../api/colis'
import Chargement from '../../components/Chargement'
import { formatNombre } from '../../utils/format'
import { resteAPayer } from '../../utils/statuts'

export default function MesColis() {
  const { utilisateur } = useAuth()
  const { donnees: COLIS, erreur } = useMesColis()
  if (!COLIS) return <Chargement erreur={erreur} />
  const actifs = COLIS.filter((c) => c.statut !== 'RETIRE')
  const prets = actifs.filter((c) => c.statut === 'PRET_RETRAIT')
  const aPayer = COLIS.filter(resteAPayer)
  const totalAPayer = aPayer.reduce((s, c) => s + c.montant, 0)
  const prochain = actifs.find((c) => c.arriveeEstimee)
  const prenom = utilisateur.nom.split(' ')[0]

  return (
    <>
      {/* En-tête */}
      <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
          <h1 className="text-2xl font-bold text-brand md:text-3xl">Salut {prenom} </h1>
          <p className="mt-1 text-sm text-muted">Suivez vos colis entre la Chine et le Cameroun.</p>
        </div>
        <div className="grid grid-cols-2 gap-2 md:flex">
          <Link
            to="/adresse-chine"
            className="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-brand-soft px-4 text-sm font-semibold text-brand hover:bg-sky-soft"
          >
            <MapPin className="size-4" /> <span className="sm:hidden">Adresse Chine</span><span className="hidden sm:inline">Mon adresse Chine</span>
          </Link>
          <Link
            to="/annoncer"
            className="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-brand px-4 text-sm font-semibold text-white hover:bg-brand-dark"
          >
            <Plus className="size-4" /> <span className="sm:hidden">Annoncer</span><span className="hidden sm:inline">Annoncer un colis</span>
          </Link>
        </div>
      </div>

      {/* Résumé — « Reste à payer » en premier sur smartphone */}
      <section className="mt-6 grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-3">
        <div className="col-span-2 flex items-center justify-between gap-4 rounded-2xl border border-sky-soft bg-sky-soft/60 p-4 shadow-card md:p-5 lg:order-3 lg:col-span-1">
          <div>
            <p className="text-[11px] font-bold tracking-wider text-muted uppercase">Reste à payer</p>
            <p className="mt-1 text-2xl font-extrabold text-accent md:text-3xl">
              {formatNombre(totalAPayer)} <span className="text-sm font-semibold text-muted">FCFA</span>
            </p>
          </div>
          {totalAPayer > 0 ? (
            <Link
              to={`/colis/${aPayer[0].code}`}
              className="inline-flex h-11 shrink-0 items-center rounded-xl bg-accent px-4 text-sm font-semibold text-white shadow-sm hover:bg-accent-dark"
            >
              Payer maintenant
            </Link>
          ) : (
            <span className="rounded-full bg-success-soft px-3 py-1 text-xs font-semibold text-success">Tout est réglé</span>
          )}
        </div>

        <div className="rounded-2xl border border-line bg-white p-4 shadow-card md:p-5 lg:order-1">
          <p className="text-[11px] font-bold tracking-wider text-muted uppercase">Colis actifs</p>
          <p className="mt-1 text-2xl font-extrabold text-brand md:text-3xl">{actifs.length}</p>
          <p className="mt-0.5 text-xs text-muted md:text-sm">
            {prets.length > 0 ? `${prets.length} prêt au retrait` : 'Aucun prêt au retrait'}
          </p>
        </div>

        <div className="rounded-2xl border border-line bg-white p-4 shadow-card md:p-5 lg:order-2">
          <p className="text-[11px] font-bold tracking-wider text-muted uppercase">Prochaine arrivée</p>
          {prochain ? (
            <>
              <p className="mt-1.5 font-mono text-sm font-bold text-brand md:text-lg">{prochain.code}</p>
              <p className="mt-0.5 text-xs text-muted md:text-sm">
                {prochain.fret === 'MARITIME' ? 'En mer' : 'En vol'} · {prochain.arriveeEstimee}
              </p>
            </>
          ) : (
            <p className="mt-1.5 text-sm text-muted">Aucun colis en route</p>
          )}
        </div>
      </section>

      {/* Liste des colis */}
      <section className="mt-8">
        <h2 className="text-lg font-bold text-ink">Mes colis</h2>
        <div className="mt-3 space-y-3 md:space-y-4">
          {COLIS.map((c) => (
            <ColisCard key={c.code} colis={c} />
          ))}
        </div>
      </section>
    </>
  )
}
