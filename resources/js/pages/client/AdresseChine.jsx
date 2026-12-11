import { useState } from 'react'
import { Link } from '../../navigation'
import { BellRing, Megaphone, Plane, Send, Share2, Ship, Tag } from 'lucide-react'
import CopyButton from '../../components/CopyButton'
import { useAuth } from '../../auth/contexte'
import { useConfiguration } from '../../configuration/contexte'
import { formatNombre } from '../../utils/format'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'

const MODES = {
  AERIEN: { label: 'Aérien', icon: Plane, delai: '5 à 7 jours', unite: 'kg' },
  MARITIME: { label: 'Maritime', icon: Ship, delai: '35 à 45 jours', unite: 'm³' },
}

/** Texte complet à transmettre au fournisseur (chinois + latin, avec le code client) */
function texteAdresse(mode, a, client) {
  return [
    `收件人 / Destinataire : Fly Logistics ${client.code} (${client.nom})`,
    `电话 / Téléphone : ${a.contact.telephone}`,
    `地址 / Adresse : ${a.chinois}`,
    `(${a.latin})`,
    `邮编 / Code postal : ${a.codePostal}`,
    `唛头 / Marque sur le colis : ${client.code} · ${mode === 'AERIEN' ? 'AÉRIEN' : 'MARITIME'}`,
  ].join('\n')
}

/** Partage natif sur smartphone (WhatsApp, WeChat…), sinon ouverture de WhatsApp */
async function partager(texte) {
  if (navigator.share) {
    try {
      await navigator.share({ text: texte })
      return
    } catch {
      return // partage annulé par l'utilisateur
    }
  }
  window.open(`https://wa.me/?text=${encodeURIComponent(texte)}`, '_blank', 'noopener')
}

function CarteAdresse({ mode }) {
  const { utilisateur } = useAuth()
  const { ADRESSES_CHINE } = useConfiguration()
  const a = ADRESSES_CHINE[mode]
  const { label, icon: Icon } = MODES[mode]
  const texte = texteAdresse(mode, a, utilisateur)
  const lignes = [
    ['Destinataire', `Fly Logistics ${utilisateur.code} (${utilisateur.nom})`],
    ['Téléphone', a.contact.telephone],
    ['Adresse', <><span className="block">{a.chinois}</span><span className="block text-muted">{a.latin}</span></>],
    ['Code postal', a.codePostal],
  ]

  return (
    <article className={carte}>
      <div className="flex items-center gap-3">
        <span className="flex size-10 items-center justify-center rounded-xl bg-brand-soft text-brand">
          <Icon className="size-5" />
        </span>
        <div>
          <h3 className="font-bold text-ink">Adresse fret {label.toLowerCase()}</h3>
          <p className="text-xs text-muted">{a.ville} · contact sur place : {a.contact.nom}</p>
        </div>
      </div>

      <dl className="mt-4 space-y-3 rounded-xl bg-page p-3 text-sm">
        {lignes.map(([label, valeur]) => (
          <div key={label}>
            <dt className="text-xs text-muted">{label}</dt>
            <dd className="mt-0.5 font-medium break-words text-ink">{valeur}</dd>
          </div>
        ))}
        <div>
          <dt className="text-xs text-muted">Marque à écrire sur le colis</dt>
          <dd className="mt-1">
            <span className="inline-flex items-center gap-1.5 rounded-lg bg-accent-soft px-2.5 py-1 font-mono text-sm font-bold text-accent-dark">
              <Tag className="size-3.5" /> {utilisateur.code} · {mode === 'AERIEN' ? 'AÉRIEN' : 'MARITIME'}
            </span>
          </dd>
        </div>
      </dl>

      <div className="mt-4 grid grid-cols-2 gap-2">
        <CopyButton texte={texte} label="Copier l’adresse" className="h-11 justify-center rounded-xl" />
        <button
          type="button"
          onClick={() => partager(texte)}
          className="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-brand px-3 text-sm font-semibold text-white hover:bg-brand-dark"
        >
          <Share2 className="size-4" /> Partager
        </button>
      </div>
    </article>
  )
}

function CommentCaMarche() {
  const etapes = [
    { icon: Send, titre: 'Donnez l’adresse à votre fournisseur', texte: 'Copiez-la ou partagez-la directement sur WhatsApp ou WeChat.' },
    { icon: Megaphone, titre: 'Annoncez votre colis', texte: 'Indiquez le contenu et le n° de suivi du fournisseur pour qu’on le reconnaisse.' },
    { icon: BellRing, titre: 'On vous prévient', texte: 'Vous recevez un message WhatsApp dès que le colis arrive à l’entrepôt.' },
  ]
  return (
    <section className={carte}>
      <h2 className="text-[11px] font-bold tracking-wider text-muted uppercase">Comment ça marche</h2>
      <ol className="mt-4 space-y-4">
        {etapes.map((e, i) => (
          <li key={e.titre} className="flex gap-3">
            <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand text-sm font-bold text-white">{i + 1}</span>
            <div>
              <p className="font-semibold text-ink">{e.titre}</p>
              <p className="mt-0.5 text-sm text-muted">{e.texte}</p>
            </div>
          </li>
        ))}
      </ol>
      <Link
        to="/annoncer"
        className="mt-5 flex h-11 items-center justify-center rounded-xl bg-brand-soft text-sm font-semibold text-brand hover:bg-sky-soft"
      >
        Annoncer un colis
      </Link>
    </section>
  )
}

export default function AdresseChine() {
  const { utilisateur } = useAuth()
  const { TARIFS } = useConfiguration()
  const [mode, setMode] = useState('AERIEN')
  const m = MODES[mode]

  return (
    <>
      <h1 className="text-2xl font-bold text-brand md:text-3xl">Mon adresse en Chine</h1>
      <p className="mt-1 text-sm text-muted">Donnez cette adresse à votre fournisseur pour qu’il y livre vos achats.</p>

      {/* Code client : c'est lui qui permet de reconnaître les colis à l'entrepôt */}
      <section className="mt-5 flex items-center justify-between gap-4 rounded-2xl bg-brand p-4 text-white shadow-card md:p-5">
        <div>
          <p className="text-[11px] font-bold tracking-wider text-brand-soft uppercase">Mon code client</p>
          <p className="mt-1 font-mono text-2xl font-bold">{utilisateur.code}</p>
          <p className="mt-1 text-xs text-brand-soft">À faire écrire sur chaque colis par le fournisseur.</p>
        </div>
        <CopyButton texte={utilisateur.code} variante="clair" />
      </section>

      <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start">
        <div>
          {/* Choix du mode : chaque mode a sa propre adresse */}
          <div className="grid grid-cols-2 gap-1 rounded-xl border border-line bg-white p-1">
            {Object.entries(MODES).map(([cle, { label, icon: Icon }]) => (
              <button
                key={cle}
                type="button"
                onClick={() => setMode(cle)}
                aria-pressed={mode === cle}
                className={`inline-flex h-11 items-center justify-center gap-2 rounded-lg text-sm font-semibold transition-colors ${
                  mode === cle ? 'bg-brand text-white shadow-sm' : 'text-muted hover:text-brand'
                }`}
              >
                <Icon className="size-4" /> {label}
              </button>
            ))}
          </div>
          <p className="mt-3 text-sm text-muted">
            <b className="text-ink">Fret {m.label.toLowerCase()}</b> · {m.delai} · {formatNombre(TARIFS[mode])} FCFA / {m.unite}
          </p>

          <div className="mt-4">
            <CarteAdresse mode={mode} />
          </div>
        </div>

        <CommentCaMarche />
      </div>
    </>
  )
}
