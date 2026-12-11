import { useState } from 'react'
import { usePage } from '@inertiajs/react'
import { ArrowLeft, History } from 'lucide-react'
import { Link } from '../../navigation'
import { formatDateHeure, formatFCFA } from '../../utils/format'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'

/** Libellés des actions enregistrées par le serveur (table journal_action) */
const ACTIONS = {
  COLIS_CREE: 'Expédition créée',
  COLIS_ETAPE: 'Étape du colis changée',
  COLIS_CORRIGE: 'Colis corrigé',
  COLIS_REMIS: 'Colis remis au guichet',
  RAPPEL_STOCKAGE: 'Rappel de stockage',
  PAIEMENT_VALIDE: 'Paiement validé',
  PAIEMENT_REFUSE: 'Paiement refusé',
  LITIGE_OUVERT: 'Litige ouvert au guichet',
  LITIGE_PRIS_EN_CHARGE: 'Litige pris en charge',
  LITIGE_RESOLU: 'Litige résolu',
  CLIENT_CREE: 'Fiche client créée',
  PARAMETRES_MODIFIES: 'Paramètres modifiés',
  ADMIN_CREE: 'Admin créé',
  ADMIN_PROMU: 'Rôle super admin donné',
  ADMIN_RETROGRADE: 'Rôle super admin retiré',
  ADMIN_LIEN_ENVOYE: 'Lien de mot de passe envoyé',
}

/** Détails (JSON) → texte court : « client : CL-0482 · montant : 58 600 FCFA » */
function resumeDetails(details) {
  if (!details) return null
  return Object.entries(details)
    .map(([cle, valeur]) => {
      if (valeur === null || valeur === undefined) return null
      if (typeof valeur === 'boolean') return `${cle} : ${valeur ? 'oui' : 'non'}`
      if (typeof valeur === 'number' && /montant|frais/i.test(cle)) return `${cle} : ${formatFCFA(valeur)}`
      if (Array.isArray(valeur)) return `${cle} : ${valeur.join(', ')}`
      if (typeof valeur === 'object') return `${cle} : ${JSON.stringify(valeur)}`
      return `${cle} : ${valeur}`
    })
    .filter(Boolean)
    .join(' · ')
}

function Cible({ type, code }) {
  if (!code) return null
  if (type === 'COLIS') return <Link to={`/admin/colis/${code}`} className="font-mono font-semibold text-brand hover:underline">{code}</Link>
  return <span className="font-mono font-semibold text-ink">{code}</span>
}

export default function JournalAdmin() {
  const { admin, actions } = usePage().props
  const [filtre, setFiltre] = useState('TOUTES')
  const types = [...new Set(actions.map((a) => a.action))]
  const visibles = filtre === 'TOUTES' ? actions : actions.filter((a) => a.action === filtre)

  return (
    <>
      <Link to="/admin/parametres" className="inline-flex h-11 items-center gap-1.5 text-sm font-semibold text-brand">
        <ArrowLeft className="size-4" /> Paramètres
      </Link>
      <h1 className="mt-2 text-2xl font-bold text-brand">Journal de {admin.nom}</h1>
      <p className="mt-0.5 text-sm text-muted">
        {admin.email} · {admin.agence} · {admin.superAdmin ? 'Super admin' : 'Admin'}
        {!admin.actif && ' · compte désactivé'}
        {' · '}
        {admin.derniereConnexion ? `dernière connexion le ${formatDateHeure(admin.derniereConnexion)}` : 'jamais connecté'}
      </p>

      <section className={`${carte} mt-5`}>
        <div className="flex flex-wrap items-center justify-between gap-3">
          <h2 className="font-bold text-ink">
            Actions <span className="font-normal text-muted">· {visibles.length}{actions.length >= 500 && ' (500 plus récentes)'}</span>
          </h2>
          {types.length > 1 && (
            <select
              value={filtre}
              onChange={(e) => setFiltre(e.target.value)}
              className="h-10 rounded-xl border border-line bg-white px-3 text-sm focus:border-brand focus:outline-none"
            >
              <option value="TOUTES">Toutes les actions</option>
              {types.map((t) => <option key={t} value={t}>{ACTIONS[t] ?? t}</option>)}
            </select>
          )}
        </div>

        {visibles.length ? (
          <ul className="-mx-4 mt-3 divide-y divide-line border-t border-line md:-mx-5">
            {visibles.map((a) => (
              <li key={a.id} className="px-4 py-3 md:px-5 sm:flex sm:items-start sm:gap-4">
                <span className="block text-xs text-muted sm:w-40 sm:shrink-0">{formatDateHeure(a.date)}</span>
                <div className="min-w-0 flex-1">
                  <p className="text-sm text-ink">
                    <b>{ACTIONS[a.action] ?? a.action}</b>
                    {a.cibleCode && <> · <Cible type={a.cibleType} code={a.cibleCode} /></>}
                  </p>
                  {a.details && <p className="mt-0.5 text-xs break-words text-muted">{resumeDetails(a.details)}</p>}
                </div>
                {a.agence && <span className="mt-1 block text-xs font-semibold text-brand sm:mt-0">{a.agence}</span>}
              </li>
            ))}
          </ul>
        ) : (
          <div className="flex flex-col items-center py-12 text-center">
            <History className="size-10 text-muted" />
            <p className="mt-3 font-semibold text-ink">Aucune action enregistrée</p>
          </div>
        )}
      </section>
    </>
  )
}
