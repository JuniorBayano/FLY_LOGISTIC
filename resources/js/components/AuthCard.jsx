import { NavLink } from '../navigation'
import Logo from './Logo'

/** Cadre commun aux pages de connexion, d'inscription et de mot de passe oublié */
export default function AuthCard({ title, subtitle, onglets = true, children }) {
  return (
    <div className="flex min-h-dvh flex-col items-center px-4 py-8 sm:justify-center sm:py-12">
      <Logo className="mb-6" />

      <div className="w-full max-w-md rounded-2xl border border-line bg-white p-5 shadow-card sm:p-8">
        {/* Bascule Connexion / Inscription, comme « Client existant / Nouveau client » sur la maquette */}
        {onglets && (
        <div className="grid grid-cols-2 gap-1 rounded-xl bg-page p-1">
          {[
            ['/connexion', 'Connexion'],
            ['/inscription', 'Créer un compte'],
          ].map(([to, label]) => (
            <NavLink
              key={to}
              to={to}
              className={({ isActive }) =>
                `rounded-lg py-2.5 text-center text-sm font-semibold transition-colors ${
                  isActive ? 'bg-brand text-white shadow-sm' : 'text-muted hover:text-brand'
                }`
              }
            >
              {label}
            </NavLink>
          ))}
        </div>
        )}

        {title && <h1 className={`${onglets ? 'mt-6' : ''} text-2xl font-bold text-brand`}>{title}</h1>}
        {subtitle && <p className={`${title ? 'mt-1' : 'mt-5'} text-sm text-muted`}>{subtitle}</p>}

        <div className="mt-5">{children}</div>
      </div>

      <p className="mt-6 text-center text-xs text-muted">Chine → Cameroun · Aérien & Maritime</p>
    </div>
  )
}
