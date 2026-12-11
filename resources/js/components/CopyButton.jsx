import { useState } from 'react'
import { Check, Copy } from 'lucide-react'

/** Copie un texte dans le presse-papiers et confirme visuellement */
const VARIANTES = {
  doux: 'bg-brand-soft text-brand hover:bg-sky-soft',
  // Sur fond bleu marine
  clair: 'bg-white/15 text-white hover:bg-white/25',
}

export default function CopyButton({ texte, label = 'Copier', variante = 'doux', className = '' }) {
  const [copie, setCopie] = useState(false)

  const copier = async () => {
    try {
      await navigator.clipboard.writeText(texte)
    } catch {
      // Repli pour les navigateurs sans API presse-papiers (page non sécurisée)
      const zone = document.createElement('textarea')
      zone.value = texte
      document.body.appendChild(zone)
      zone.select()
      document.execCommand('copy')
      zone.remove()
    }
    setCopie(true)
    setTimeout(() => setCopie(false), 1800)
  }

  return (
    <button
      type="button"
      onClick={copier}
      className={`inline-flex h-11 shrink-0 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold transition-colors ${
        copie ? 'bg-success text-white' : VARIANTES[variante]
      } ${className}`}
    >
      {copie ? <Check className="size-4" /> : <Copy className="size-4" />}
      {copie ? 'Copié' : label}
    </button>
  )
}
