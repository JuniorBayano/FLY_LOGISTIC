import { useState } from 'react'
import { usePage } from '@inertiajs/react'
import { NavLink, useNavigate, useSearchParams } from '../../navigation'
import { BadgeCheck, Boxes, Handshake, Inbox, LogOut, Menu, OctagonAlert, PackagePlus, Search, Settings, Users, X } from 'lucide-react'
import Logo from '../Logo'
import { useAuth } from '../../auth/contexte'
import { initiales } from '../../utils/format'

/** Menu du portail ; compteurs : prop partagée calculée par le serveur (annonces, preuves, guichet, litiges) */
const menu = (compteurs) => [
  {
    titre: 'Opérations',
    liens: [
      { to: '/admin', fin: true, label: 'Colis & Expéditions', icon: Boxes },
      { to: '/admin/annonces', label: 'Annonces de colis', icon: Inbox, badge: compteurs.annonces, couleur: 'bg-sky' },
      { to: '/admin/paiements', label: 'Valider paiements', icon: BadgeCheck, badge: compteurs.preuves, couleur: 'bg-accent' },
      { to: '/admin/guichet', label: 'Remise au guichet', icon: Handshake, badge: compteurs.guichet, couleur: 'bg-success' },
      { to: '/admin/expeditions/nouvelle', label: 'Nouvelle expédition', icon: PackagePlus },
      { to: '/admin/litiges', label: 'Litiges', icon: OctagonAlert, badge: compteurs.litiges, couleur: 'bg-danger' },
    ],
  },
  {
    titre: 'Gestion',
    liens: [
      { to: '/admin/clients', label: 'Clients', icon: Users },
      { to: '/admin/parametres', label: 'Paramètres & Tarifs', icon: Settings, superAdmin: true },
    ],
  },
]

/** Barre du bas (téléphone) : les écrans du guichet à portée de pouce ; « Menu » ouvre tout le reste */
const barreDuBas = (compteurs) => [
  { to: '/admin', fin: true, label: 'Colis', icon: Boxes },
  { to: '/admin/guichet', label: 'Guichet', icon: Handshake, badge: compteurs.guichet, couleur: 'bg-success' },
  { to: '/admin/paiements', label: 'Paiements', icon: BadgeCheck, badge: compteurs.preuves, couleur: 'bg-accent' },
  { to: '/admin/litiges', label: 'Litiges', icon: OctagonAlert, badge: compteurs.litiges, couleur: 'bg-danger' },
]

function Pastille({ nombre, couleur, className = '' }) {
  if (!(nombre > 0)) return null
  return (
    <span className={`flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-bold text-white ${couleur} ${className}`}>
      {nombre > 99 ? '99+' : nombre}
    </span>
  )
}

function BarreDuBas({ onMenu }) {
  const compteurs = usePage().props.compteurs ?? {}
  return (
    <nav className="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Navigation principale">
      <div className="grid h-16 grid-cols-5">
        {barreDuBas(compteurs).map((l) => (
          <NavLink
            key={l.to}
            to={l.to}
            end={l.fin}
            className={({ isActive }) => `flex flex-col items-center justify-center gap-1 text-[11px] font-semibold ${isActive ? 'text-brand' : 'text-muted'}`}
          >
            {({ isActive }) => (
              <>
                <span className={`relative flex h-7 w-12 items-center justify-center rounded-full ${isActive ? 'bg-brand-soft' : ''}`}>
                  <l.icon className="size-5" />
                  <Pastille nombre={l.badge} couleur={l.couleur} className="absolute -top-1.5 -right-1" />
                </span>
                {l.label}
              </>
            )}
          </NavLink>
        ))}
        <button type="button" onClick={onMenu} className="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold text-muted">
          <span className="relative flex h-7 w-12 items-center justify-center rounded-full">
            <Menu className="size-5" />
            <Pastille nombre={compteurs.annonces} couleur="bg-sky" className="absolute -top-1.5 -right-1" />
          </span>
          Menu
        </button>
      </div>
    </nav>
  )
}

function BarreLaterale({ onNaviguer }) {
  const { utilisateur } = useAuth()
  const compteurs = usePage().props.compteurs ?? {}
  return (
    <div className="flex h-full flex-col">
      <div className="px-5 pt-5 pb-6">
        <Logo small subtitle="Portail opérateur" />
      </div>
      <nav className="flex-1 space-y-6 overflow-y-auto px-3">
        {menu(compteurs).map((section) => (
          <div key={section.titre}>
            <p className="mb-2 px-3 text-[11px] font-bold tracking-wider text-muted uppercase">{section.titre}</p>
            <ul className="space-y-1">
              {section.liens.filter((l) => !l.superAdmin || utilisateur.superAdmin).map((l) => (
                <li key={l.to}>
                  <NavLink
                    to={l.to}
                    end={l.fin}
                    onClick={onNaviguer}
                    className={({ isActive }) =>
                      `flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition-colors ${
                        isActive ? 'bg-brand font-semibold text-white' : 'font-medium text-ink hover:bg-brand-soft'
                      }`
                    }
                  >
                    <l.icon className="size-[18px] shrink-0" />
                    <span className="flex-1">{l.label}</span>
                    <Pastille nombre={l.badge} couleur={l.couleur} />
                  </NavLink>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </nav>
      <div className="m-3 rounded-xl bg-brand-soft p-3 text-sm">
        <p className="font-bold text-brand">Agence {utilisateur.agence}</p>
        {utilisateur.horaires && <p className="text-muted">{utilisateur.horaires}</p>}
      </div>
    </div>
  )
}

export default function AdminLayout({ children }) {
  const { utilisateur, deconnecter } = useAuth()
  const [menuOuvert, setMenuOuvert] = useState(false)
  const navigate = useNavigate()
  const [params] = useSearchParams()

  // La recherche du haut filtre la liste des colis du tableau de bord
  const rechercher = (e) => {
    e.preventDefault()
    const q = new FormData(e.currentTarget).get('q').trim()
    navigate(q ? `/admin?q=${encodeURIComponent(q)}` : '/admin')
  }

  return (
    <div className="min-h-dvh lg:flex">
      {/* Barre latérale fixe (ordinateur) */}
      <aside className="sticky top-0 hidden h-dvh w-64 shrink-0 border-r border-line bg-white lg:block">
        <BarreLaterale />
      </aside>

      {/* Menu coulissant (téléphone / tablette) */}
      {menuOuvert && (
        <div className="fixed inset-0 z-50 lg:hidden">
          <div className="absolute inset-0 bg-brand-dark/40" onClick={() => setMenuOuvert(false)} />
          <aside className="absolute inset-y-0 left-0 w-72 max-w-[85vw] bg-white shadow-xl">
            <button
              type="button"
              onClick={() => setMenuOuvert(false)}
              className="absolute top-4 right-2 flex size-11 items-center justify-center rounded-lg text-muted hover:bg-page"
              aria-label="Fermer le menu"
            >
              <X className="size-5" />
            </button>
            <BarreLaterale onNaviguer={() => setMenuOuvert(false)} />
          </aside>
        </div>
      )}

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur">
          <div className="flex h-16 items-center gap-3 px-4 md:px-6">
            <form onSubmit={rechercher} role="search" className="relative min-w-0 flex-1 md:max-w-md">
              <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" />
              <input
                key={params.get('q') ?? ''}
                name="q"
                type="search"
                defaultValue={params.get('q') ?? ''}
                placeholder="Colis, client, téléphone…"
                className="h-11 w-full rounded-xl border border-line bg-page pr-3 pl-9 placeholder:text-slate-400 focus:border-brand focus:bg-white focus:outline-none md:text-sm"
              />
            </form>
            <span className="hidden rounded-xl border border-line px-3 py-2 text-sm font-semibold xl:inline">
              Agence : {utilisateur.agence}
            </span>
            <div className="ml-auto flex items-center gap-2">
              <span className="flex size-9 items-center justify-center rounded-full bg-brand-soft text-sm font-bold text-brand md:size-10">
                {initiales(utilisateur.nom)}
              </span>
              <div className="hidden leading-tight md:block">
                <p className="text-sm font-bold">{utilisateur.nom}</p>
                <p className="text-xs text-muted">{utilisateur.superAdmin ? 'Super administrateur' : 'Administrateur'}</p>
              </div>
              <button type="button" onClick={deconnecter} className="-mr-2 flex size-11 items-center justify-center rounded-lg text-muted hover:bg-page hover:text-danger" aria-label="Se déconnecter" title="Se déconnecter">
                <LogOut className="size-[18px]" />
              </button>
            </div>
          </div>
        </header>

        {/* pb-28 : la barre du bas ne cache pas la fin de la page sur téléphone */}
        <main className="flex-1 px-4 pt-5 pb-28 md:px-6 md:pt-6 lg:pb-6">
          {children}
        </main>
      </div>

      <BarreDuBas onMenu={() => setMenuOuvert(true)} />
    </div>
  )
}
