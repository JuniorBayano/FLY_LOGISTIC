import { useId, useState } from 'react'
import { ChevronDown, Eye, EyeOff } from 'lucide-react'

const base =
  'h-12 w-full rounded-xl border bg-white px-4 text-ink placeholder:text-slate-400 transition ' +
  'focus:border-brand focus:ring-3 focus:ring-brand-soft focus:outline-none'

function Field({ id, label, error, hint, children }) {
  return (
    <div>
      <label htmlFor={id} className="mb-1.5 block text-sm font-semibold">{label}</label>
      {children}
      {error ? <p className="mt-1.5 text-sm text-danger">{error}</p> : hint && <p className="mt-1.5 text-sm text-muted">{hint}</p>}
    </div>
  )
}

export function TextField({ label, error, hint, ...props }) {
  const id = useId()
  return (
    <Field id={id} label={label} error={error} hint={hint}>
      <input id={id} className={`${base} ${error ? 'border-danger' : 'border-line'}`} {...props} />
    </Field>
  )
}

export function TextareaField({ label, error, hint, rows = 4, ...props }) {
  const id = useId()
  return (
    <Field id={id} label={label} error={error} hint={hint}>
      <textarea
        id={id}
        rows={rows}
        className={`${base} h-auto resize-y py-3 ${error ? 'border-danger' : 'border-line'}`}
        {...props}
      />
    </Field>
  )
}

/** Numéro camerounais : indicatif +237 fixe, 9 chiffres à saisir */
export function PhoneField({ label, error, hint, value, onChange, ...props }) {
  const id = useId()
  return (
    <Field id={id} label={label} error={error} hint={hint}>
      <div className={`flex h-12 overflow-hidden rounded-xl border bg-white transition has-disabled:bg-page has-disabled:text-muted focus-within:border-brand focus-within:ring-3 focus-within:ring-brand-soft ${error ? 'border-danger' : 'border-line'}`}>
        <span className="flex items-center border-r border-line bg-page px-3 font-semibold text-brand">+237</span>
        <input
          id={id}
          type="tel"
          inputMode="numeric"
          autoComplete="tel-national"
          placeholder="6XX XX XX XX"
          maxLength={12}
          value={value}
          onChange={(e) => onChange(e.target.value.replace(/[^\d ]/g, ''))}
          className="min-w-0 flex-1 px-3 placeholder:text-slate-400 focus:outline-none"
          {...props}
        />
      </div>
    </Field>
  )
}

export function PasswordField({ label, error, hint, ...props }) {
  const id = useId()
  const [visible, setVisible] = useState(false)
  return (
    <Field id={id} label={label} error={error} hint={hint}>
      <div className="relative">
        <input id={id} type={visible ? 'text' : 'password'} className={`${base} pr-12 ${error ? 'border-danger' : 'border-line'}`} {...props} />
        <button
          type="button"
          onClick={() => setVisible((v) => !v)}
          className="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-muted hover:text-brand"
          aria-label={visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}
        >
          {visible ? <EyeOff className="size-5" /> : <Eye className="size-5" />}
        </button>
      </div>
    </Field>
  )
}

export function SelectField({ label, error, hint, children, ...props }) {
  const id = useId()
  return (
    <Field id={id} label={label} error={error} hint={hint}>
      <div className="relative">
        <select id={id} className={`${base} appearance-none pr-10 ${error ? 'border-danger' : 'border-line'}`} {...props}>
          {children}
        </select>
        <ChevronDown className="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-muted" />
      </div>
    </Field>
  )
}

export function SubmitButton({ children, ...props }) {
  return (
    <button
      type="submit"
      className="h-12 w-full rounded-xl bg-brand font-semibold text-white transition-colors hover:bg-brand-dark disabled:opacity-60"
      {...props}
    >
      {children}
    </button>
  )
}

/** Message d'erreur général d'un formulaire (ex. réponse du serveur) */
export function AlerteErreur({ children }) {
  if (!children) return null
  return (
    <p role="alert" className="rounded-xl border border-danger/30 bg-danger-soft px-3 py-2.5 text-sm font-medium text-danger">
      {children}
    </p>
  )
}
