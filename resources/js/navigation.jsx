import { useEffect, useMemo } from 'react'
import { Link as InertiaLink, router, usePage } from '@inertiajs/react'

/**
 * Remplace react-router-dom par Inertia en gardant les mêmes noms et les mêmes usages,
 * pour que les écrans repris de l'ancien frontend restent identiques (seul l'import change).
 */

/** Chemin et paramètres de l'adresse actuelle, lus dans la page Inertia */
export function useLocation() {
  const { url } = usePage()
  return useMemo(() => {
    const [pathname, query = ''] = url.split('?')
    return { pathname, search: query ? `?${query}` : '', state: undefined }
  }, [url])
}

/** Paramètres de la route (ex. { code } pour /colis/{code}), partagés par HandleInertiaRequests */
export function useParams() {
  return usePage().props.parametres ?? {}
}

/** [paramètres de l'adresse, fonction pour les changer] — changer les paramètres recharge la page en gardant l'état */
export function useSearchParams() {
  const { pathname, search } = useLocation()
  const params = useMemo(() => new URLSearchParams(search), [search])
  const setParams = (nouveaux) => {
    router.get(pathname, Object.fromEntries(new URLSearchParams(nouveaux)), { preserveState: true, preserveScroll: true })
  }
  return [params, setParams]
}

/** navigate('/chemin') ; navigate('/chemin', { replace: true }) */
export function useNavigate() {
  return (to, { replace = false } = {}) => router.visit(to, { replace })
}

/** Redirection immédiate à l'affichage (<Navigate to="/mes-colis" replace />) */
export function Navigate({ to, replace = false }) {
  useEffect(() => {
    router.visit(to, { replace })
  }, [to, replace])
  return null
}

/** <Link to="/chemin"> */
export function Link({ to, ...props }) {
  return <InertiaLink href={to} {...props} />
}

/**
 * <NavLink to="/chemin" end className={({ isActive }) => …}> : comme Link, avec l'état « actif ».
 * Sans `end`, le lien est aussi actif sur les sous-pages (/admin actif sur /admin/clients, sauf avec end).
 */
export function NavLink({ to, end = false, className, children, ...props }) {
  const { pathname } = useLocation()
  const isActive = pathname === to || (!end && pathname.startsWith(`${to.replace(/\/$/, '')}/`))
  return (
    <InertiaLink
      href={to}
      className={typeof className === 'function' ? className({ isActive }) : className}
      aria-current={isActive ? 'page' : undefined}
      {...props}
    >
      {typeof children === 'function' ? children({ isActive }) : children}
    </InertiaLink>
  )
}
