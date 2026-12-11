import { AlerteErreur } from './Fields'

/** Pendant le chargement : un indicateur ; en cas d'échec : le message du serveur. */
export default function Chargement({ erreur }) {
  return (
    <div className="flex min-h-[50vh] items-center justify-center px-4">
      {erreur ? (
        <AlerteErreur>{erreur}</AlerteErreur>
      ) : (
        <span className="size-8 animate-spin rounded-full border-4 border-brand-soft border-t-brand" aria-label="Chargement" />
      )}
    </div>
  )
}
