import { Check } from 'lucide-react'
import { ETAPES, indexEtape } from '../utils/statuts'

/**
 * Frise d'avancement d'un colis.
 * Sur smartphone : points seuls + nom de l'étape en cours (les 5 libellés ne tiennent pas).
 * À partir de 640 px : frise complète avec libellés, comme la maquette.
 */
export default function Stepper({ statut }) {
  const courant = indexEtape(statut)
  const termine = statut === 'RETIRE'

  return (
    <div>
      <ol className="flex items-start">
        {ETAPES.map((e, i) => {
          const passe = i < courant || termine
          const actuel = i === courant && !termine
          return (
            <li key={e.key} className="relative flex flex-1 flex-col items-center">
              {i > 0 && (
                <span className={`absolute top-2.5 right-1/2 h-0.5 w-full ${i <= courant ? 'bg-brand' : 'bg-brand-soft'}`} />
              )}
              <span
                className={`relative z-10 flex size-5 items-center justify-center rounded-full ${
                  passe
                    ? 'bg-brand text-white'
                    : actuel
                      ? 'border-[3px] border-brand bg-white ring-4 ring-sky-soft'
                      : 'border-2 border-brand-soft bg-white'
                }`}
              >
                {passe && <Check className="size-3" strokeWidth={3} />}
              </span>
              <span
                className={`mt-2 hidden text-center text-xs leading-tight sm:block ${
                  passe || actuel ? 'font-semibold text-ink' : 'text-muted'
                }`}
              >
                {e.label}
              </span>
            </li>
          )
        })}
      </ol>
      <p className="mt-2 text-xs text-muted sm:hidden">
        {termine ? 'Terminé' : `Étape ${courant + 1}/5`} ·{' '}
        <span className="font-semibold text-brand">{ETAPES[courant].label}</span>
      </p>
    </div>
  )
}
