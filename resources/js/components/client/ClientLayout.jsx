import { Link, NavLink, useLocation } from '../../navigation'
import { MapPin, MessageCircle, Package, PlusCircle, UserRound } from 'lucide-react'
import Logo from '../Logo'
import { useAuth } from '../../auth/contexte'
import { initiales } from '../../utils/format'

const MENU = [
  { to: '/mes-colis', label: 'Mes colis', icon: Package, aussi: '/colis/' },
  { to: '/adresse-chine', label: 'Adresse Chine', icon: MapPin },
  { to: '/annoncer', label: 'Annoncer un colis', court: 'Annoncer', icon: PlusCircle },
  { to: '/aide', label: 'Aide WhatsApp', icon: MessageCircle, ordinateur: true },
  { to: '/profil', label: 'Profil', icon: UserRound, mobile: true },
]

function Avatar({ nom, className = '' }) {
  return (
    <span className={`flex items-center justify-center rounded-full bg-brand-soft font-bold text-brand ${className}`}>
      {initiales(nom)}
    </span>
  )
}

export default function ClientLayout({ children }) {
  const { pathname } = useLocation()
  const { utilisateur } = useAuth()
  // « Mes colis » reste sélectionné quand on regarde le détail d'un colis
  const actif = (m, isActive) => isActive || (m.aussi && pathname.startsWith(m.aussi))

  return (
    <div className="min-h-dvh">
      <header className="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur">
        <div className="mx-auto flex h-16 max-w-6xl items-center gap-6 px-4 md:px-6">
          <Link to="/mes-colis" aria-label="Accueil">
            <Logo small />
          </Link>

          {/* Menu ordinateur */}
          <nav className="hidden gap-1.5 lg:flex">
            {MENU.filter((m) => !m.mobile).map((m) => (
              <NavLink
                key={m.to}
                to={m.to}
                className={({ isActive }) =>
                  `rounded-xl border px-3.5 py-2 text-sm font-semibold transition-colors ${
                    actif(m, isActive) ? 'border-brand bg-brand text-white' : 'border-line text-ink hover:bg-brand-soft'
                  }`
                }
              >
                {m.label}
              </NavLink>
            ))}
          </nav>

          <div className="ml-auto flex items-center gap-3">
            {utilisateur.agence && (
              <span className="hidden rounded-full bg-sky-soft px-3 py-1 text-xs font-semibold text-brand lg:inline">
                {utilisateur.agence}
              </span>
            )}
            <Link to="/profil" className="flex items-center gap-2.5 rounded-xl lg:px-2 lg:py-1 lg:hover:bg-brand-soft">
              <Avatar nom={utilisateur.nom} className="size-9 text-sm lg:size-10" />
              <span className="hidden leading-tight lg:block">
                <span className="block text-sm font-bold">{utilisateur.nom}</span>
                <span className="block font-mono text-xs text-muted">{utilisateur.code}</span>
              </span>
            </Link>
          </div>
        </div>
      </header>

      <main className="mx-auto max-w-6xl px-4 pt-5 pb-28 md:px-6 md:pt-8 lg:pb-12">
        {children}
      </main>

      {/* Barre du bas (smartphone) */}
      <nav className="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white pb-[env(safe-area-inset-bottom)] lg:hidden">
        <div className="grid h-16 grid-cols-4">
          {MENU.filter((m) => !m.ordinateur).map((m) => (
            <NavLink
              key={m.to}
              to={m.to}
              className={({ isActive }) =>
                `flex flex-col items-center justify-center gap-1 text-[11px] font-semibold ${actif(m, isActive) ? 'text-brand' : 'text-muted'}`
              }
            >
              {({ isActive }) => (
                <>
                  <span className={`flex h-7 w-12 items-center justify-center rounded-full ${actif(m, isActive) ? 'bg-brand-soft' : ''}`}>
                    <m.icon className="size-5" />
                  </span>
                  {m.court ?? m.label}
                </>
              )}
            </NavLink>
          ))}
        </div>
      </nav>
    </div>
  )
}
