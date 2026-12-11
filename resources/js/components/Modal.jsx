import { useEffect } from 'react'
import { createPortal } from 'react-dom'
import { X } from 'lucide-react'

/**
 * Fenêtre de dialogue.
 * Sur smartphone elle monte du bas de l'écran (facile à atteindre au pouce), sur ordinateur elle est centrée.
 */
export default function Modal({ ouvert, onFermer, titre, children, pied }) {
  useEffect(() => {
    if (!ouvert) return
    const echap = (e) => e.key === 'Escape' && onFermer()
    document.addEventListener('keydown', echap)
    const avant = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    return () => {
      document.removeEventListener('keydown', echap)
      document.body.style.overflow = avant
    }
  }, [ouvert, onFermer])

  if (!ouvert) return null

  return createPortal(
    <div className="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6">
      <div className="absolute inset-0 bg-brand-dark/40" onClick={onFermer} />
      <div role="dialog" aria-modal="true" aria-label={titre} className="relative flex max-h-[92dvh] w-full flex-col rounded-t-3xl bg-white shadow-xl sm:max-w-md sm:rounded-2xl">
        <div className="flex items-center justify-between gap-3 px-5 pt-5 pb-2">
          <h2 className="text-lg font-bold text-brand">{titre}</h2>
          <button type="button" onClick={onFermer} className="-mr-2 rounded-lg p-2 text-muted hover:bg-page" aria-label="Fermer">
            <X className="size-5" />
          </button>
        </div>
        <div className="overflow-y-auto px-5 pb-5">{children}</div>
        {pied && <div className="border-t border-line px-5 py-4 pb-[max(1rem,env(safe-area-inset-bottom))]">{pied}</div>}
      </div>
    </div>,
    document.body,
  )
}
