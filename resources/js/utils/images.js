/**
 * Photos prises au téléphone : réduites et converties en JPEG dans le navigateur avant l'envoi.
 * Une photo récente pèse souvent 4 à 12 Mo : réduite à 1 920 px, elle tombe vers 300–600 Ko (envoi rapide en 3G)
 * et passe toujours la limite du serveur (JPG, PNG ou WebP, 5 Mo).
 */

const COTE_MAX = 1920
const QUALITE = 0.85
const DEJA_LEGERE = 1024 * 1024 // en dessous de 1 Mo, une image JPG / PNG / WebP de taille raisonnable est envoyée telle quelle
const TYPES_ACCEPTES = ['image/jpeg', 'image/png', 'image/webp']

export const PHOTO_ILLISIBLE =
  'Ce format de photo n’est pas reconnu (HEIC ?). Prenez une capture d’écran de la photo, ou réglez l’appareil photo sur « JPEG / le plus compatible ».'

/** Image décodée, orientation de l'appareil photo respectée ; null si le navigateur ne sait pas la lire */
async function decoder(fichier) {
  if ('createImageBitmap' in window) {
    try {
      return await createImageBitmap(fichier, { imageOrientation: 'from-image' })
    } catch {
      // On tente avec <img> (certains Safari)
    }
  }
  const url = URL.createObjectURL(fichier)
  try {
    const img = new Image()
    img.src = url
    await img.decode()
    return img
  } catch {
    return null
  } finally {
    URL.revokeObjectURL(url)
  }
}

/**
 * Renvoie un fichier prêt à envoyer (le même si déjà léger), ou lève une Error au message lisible.
 */
export async function preparerPhoto(fichier) {
  const image = await decoder(fichier)
  if (!image) throw new Error(PHOTO_ILLISIBLE)

  const largeur = image.width
  const hauteur = image.height
  const legere = TYPES_ACCEPTES.includes(fichier.type) && fichier.size <= DEJA_LEGERE && Math.max(largeur, hauteur) <= COTE_MAX
  if (legere) {
    image.close?.()
    return fichier
  }

  const echelle = Math.min(1, COTE_MAX / Math.max(largeur, hauteur))
  const canvas = document.createElement('canvas')
  canvas.width = Math.round(largeur * echelle)
  canvas.height = Math.round(hauteur * echelle)
  const ctx = canvas.getContext('2d')
  ctx.fillStyle = '#fff' // fond blanc sous les zones transparentes d'un PNG
  ctx.fillRect(0, 0, canvas.width, canvas.height)
  ctx.drawImage(image, 0, 0, canvas.width, canvas.height)
  image.close?.()

  const blob = await new Promise((resoudre) => canvas.toBlob(resoudre, 'image/jpeg', QUALITE))
  if (!blob) throw new Error(PHOTO_ILLISIBLE)
  const nom = `${fichier.name.replace(/\.[^.]*$/, '') || 'photo'}.jpg`
  return new File([blob], nom, { type: 'image/jpeg', lastModified: Date.now() })
}
