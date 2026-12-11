import { useState } from 'react'
import { ImagePlus, LoaderCircle, X } from 'lucide-react'
import { preparerPhoto } from '../utils/images'

const TAILLE_MAX = 5 * 1024 * 1024 // 5 Mo par photo

/**
 * Ajout de plusieurs photos avec aperçu.
 * photos : [{ fichier, url }] — chaque photo est d'abord réduite en JPEG (utils/images), puis l'aperçu est créé.
 */
export default function PhotosField({ label, hint, photos, onChange, max = 3, error, onError }) {
  const [preparation, setPreparation] = useState(false)

  const ajouter = async (e) => {
    const choisis = [...e.target.files]
    e.target.value = '' // permet de rechoisir le même fichier
    const place = max - photos.length
    setPreparation(true)
    try {
      const prets = await Promise.all(choisis.slice(0, place).map(preparerPhoto))
      if (prets.some((f) => f.size > TAILLE_MAX)) return onError?.('Une photo dépasse 5 Mo, même réduite.')
      onError?.(choisis.length > place ? `${max} photos maximum.` : undefined)
      onChange([...photos, ...prets.map((f) => ({ fichier: f, url: URL.createObjectURL(f) }))])
    } catch (err) {
      onError?.(err.message)
    } finally {
      setPreparation(false)
    }
  }

  const retirer = (i) => {
    URL.revokeObjectURL(photos[i].url)
    onChange(photos.filter((_, j) => j !== i))
  }

  return (
    <div>
      <p className="mb-1.5 text-sm font-semibold">{label}</p>
      <div className="grid grid-cols-3 gap-2 sm:grid-cols-4">
        {photos.map((p, i) => (
          <div key={p.url} className="relative aspect-square overflow-hidden rounded-xl border border-line bg-page">
            <img src={p.url} alt={`Photo ${i + 1}`} className="size-full object-cover" />
            <button
              type="button"
              onClick={() => retirer(i)}
              className="absolute top-1 right-1 flex size-10 items-center justify-center rounded-full bg-ink/70 text-white hover:bg-ink"
              aria-label={`Retirer la photo ${i + 1}`}
            >
              <X className="size-4" />
            </button>
          </div>
        ))}
        {photos.length < max && (
          <label
            className={`flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed text-center transition-colors hover:bg-brand-soft/50 ${
              error ? 'border-danger bg-danger-soft/40' : 'border-line bg-page'
            }`}
          >
            {preparation ? <LoaderCircle className="size-6 animate-spin text-brand" /> : <ImagePlus className="size-6 text-brand" />}
            <span className="text-xs font-semibold text-brand">{preparation ? 'Préparation…' : 'Ajouter'}</span>
            <input type="file" accept="image/*" multiple disabled={preparation} className="sr-only" onChange={ajouter} />
          </label>
        )}
      </div>
      {error ? <p className="mt-1.5 text-sm text-danger">{error}</p> : hint && <p className="mt-1.5 text-sm text-muted">{hint}</p>}
    </div>
  )
}
