import { useState } from 'react'
import { Download, FileText, Share2 } from 'lucide-react'
import { partageDeFichierPossible, partagerFacture, telechargerFacture } from '../api/colis'

/**
 * Facture PDF d'un colis.
 * Admin : « Envoyer sur WhatsApp » ouvre le menu de partage du téléphone avec le PDF joint
 * (sur ordinateur, le PDF est téléchargé pour être glissé dans WhatsApp Web) + « Télécharger ».
 * Client : « Télécharger ma facture ».
 */
export default function BoutonsFacture({ espace, code, texte, className = '' }) {
  const [enCours, setEnCours] = useState('')
  const [message, setMessage] = useState('')
  const [erreur, setErreur] = useState('')
  const partage = espace === 'admin' && partageDeFichierPossible()

  const lancer = async (action) => {
    setEnCours(action)
    setMessage('')
    setErreur('')
    try {
      if (action === 'partager') {
        const resultat = await partagerFacture(espace, code, texte)
        if (resultat === 'telechargement') setMessage('Facture téléchargée : joignez-la à la conversation WhatsApp du client.')
      } else {
        await telechargerFacture(espace, code)
      }
    } catch (e) {
      setErreur(e.message)
    } finally {
      setEnCours('')
    }
  }

  const bouton = 'inline-flex h-11 items-center justify-center gap-2 rounded-xl px-4 text-sm font-semibold transition-colors disabled:opacity-60'
  return (
    <div className={className}>
      <div className={`grid gap-2 ${partage ? 'grid-cols-2' : ''}`}>
        {partage && (
          <button type="button" onClick={() => lancer('partager')} disabled={Boolean(enCours)} className={`${bouton} bg-success text-white hover:opacity-90`}>
            <Share2 className="size-4" /> {enCours === 'partager' ? 'Préparation…' : 'Envoyer sur WhatsApp'}
          </button>
        )}
        <button
          type="button"
          onClick={() => lancer('telecharger')}
          disabled={Boolean(enCours)}
          className={`${bouton} ${partage ? 'bg-brand-soft text-brand hover:bg-sky-soft' : 'bg-brand text-white hover:bg-brand-dark'}`}
        >
          {espace === 'client' ? <FileText className="size-4" /> : <Download className="size-4" />}
          {enCours === 'telecharger' ? 'Préparation…' : espace === 'client' ? 'Télécharger ma facture' : 'Télécharger la facture (PDF)'}
        </button>
      </div>
      {message && <p className="mt-2 text-xs text-success">{message}</p>}
      {erreur && <p className="mt-2 text-xs text-danger">{erreur}</p>}
    </div>
  )
}
