import { Link } from '../../navigation'
import { ChevronDown, Clock, MapPin, MessageCircle } from 'lucide-react'
import { useAuth } from '../../auth/contexte'
import { useConfiguration } from '../../configuration/contexte'
import { formatNombre } from '../../utils/format'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'

/** Questions fréquentes : les montants viennent des réglages de l'entreprise */
const faq = (TARIFS) => [
  {
    q: 'Comment payer mon colis ?',
    r: <>Ouvrez votre colis puis « Payer ». Envoyez le montant par Orange Money ou MTN MoMo au numéro indiqué, puis envoyez la capture et le code de transaction. Vous êtes prévenu sur WhatsApp dès que le paiement est validé.</>,
  },
  {
    q: 'Comment est calculé le prix ?',
    r: <>En aérien : poids × {formatNombre(TARIFS.AERIEN)} FCFA par kg. En maritime : volume × {formatNombre(TARIFS.MARITIME)} FCFA par m³. Les frais de transit sont inclus et le total est arrondi à la centaine supérieure.</>,
  },
  {
    q: 'Combien de temps prend un envoi ?',
    r: <>Environ 5 à 7 jours en aérien et 35 à 45 jours en maritime, à partir du départ de Chine. Vous suivez chaque étape dans « Mes colis ».</>,
  },
  {
    q: 'Y a-t-il des frais si je tarde à retirer mon colis ?',
    r: <>Le stockage est gratuit pendant {TARIFS.joursGratuits} jours après l’arrivée à l’agence. Ensuite, {formatNombre(TARIFS.stockageParJour)} FCFA par jour et par colis.</>,
  },
  {
    q: 'Que dois-je apporter pour retirer mon colis ?',
    r: <>Votre CNI. Le paiement doit être validé avant le retrait. Une autre personne peut retirer le colis à votre place : prévenez l’agence sur WhatsApp avec son nom et son numéro.</>,
  },
  {
    q: 'Mon colis est abîmé ou incomplet, que faire ?',
    r: <>Ouvrez le colis puis « Signaler un problème », avec des photos. Gardez le colis et son emballage : notre équipe vous contacte sur WhatsApp.</>,
  },
  {
    q: 'J’ai oublié mon mot de passe',
    r: <>Sur la page de connexion, touchez « Mot de passe oublié ? » et entrez l’email de votre compte. Vous recevrez un lien pour choisir un nouveau mot de passe.</>,
  },
]

export default function Aide() {
  const { utilisateur } = useAuth()
  const { AGENCES, TARIFS } = useConfiguration()
  const FAQ = faq(TARIFS)
  const message = `Bonjour Fly Logistics, je suis ${utilisateur.nom} (${utilisateur.code}). J'ai une question :`

  return (
    <div className="mx-auto max-w-4xl">
      <h1 className="text-2xl font-bold text-brand md:text-3xl">Aide</h1>
      <p className="mt-1 text-sm text-muted">Une question ? Écrivez-nous sur WhatsApp ou consultez les réponses ci-dessous.</p>

      {/* Contacts WhatsApp par agence — celle du client en premier */}
      <section className="mt-5">
        <h2 className="text-[11px] font-bold tracking-wider text-muted uppercase">Nous écrire sur WhatsApp</h2>
        <div className="mt-3 grid gap-3 md:grid-cols-3">
          {Object.entries(AGENCES)
            .sort(([a], [b]) => (a === utilisateur.agence ? -1 : b === utilisateur.agence ? 1 : 0))
            .map(([nom, agence]) => (
              <article key={nom} className={`${carte} flex flex-col`}>
                <div className="flex items-center justify-between gap-2">
                  <h3 className="font-bold text-ink">{nom}</h3>
                  {nom === utilisateur.agence && (
                    <span className="rounded-full bg-sky-soft px-2 py-0.5 text-[11px] font-bold text-brand">Mon agence</span>
                  )}
                </div>
                <p className="mt-2 flex items-start gap-2 text-sm text-muted">
                  <MapPin className="mt-0.5 size-4 shrink-0" /> {agence.adresse}
                </p>
                <p className="mt-1 flex items-start gap-2 text-sm text-muted">
                  <Clock className="mt-0.5 size-4 shrink-0" /> {agence.horaires}
                </p>
                {agence.whatsapp && <a
                  href={`https://wa.me/${agence.whatsapp}?text=${encodeURIComponent(message)}`}
                  target="_blank"
                  rel="noreferrer"
                  className="mt-4 inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-success text-sm font-semibold text-white hover:opacity-90 md:mt-auto"
                >
                  <MessageCircle className="size-4" /> Écrire sur WhatsApp
                </a>}
              </article>
            ))}
        </div>
      </section>

      {/* Questions fréquentes */}
      <section className="mt-8">
        <h2 className="text-[11px] font-bold tracking-wider text-muted uppercase">Questions fréquentes</h2>
        <div className="mt-3 divide-y divide-line overflow-hidden rounded-2xl border border-line bg-white shadow-card">
          {FAQ.map(({ q, r }) => (
            <details key={q} className="group">
              <summary className="flex cursor-pointer list-none items-center justify-between gap-3 p-4 font-semibold text-ink hover:bg-page md:px-5 [&::-webkit-details-marker]:hidden">
                {q}
                <ChevronDown className="size-5 shrink-0 text-muted transition-transform group-open:rotate-180" />
              </summary>
              <p className="px-4 pb-4 text-sm leading-relaxed text-muted md:px-5">{r}</p>
            </details>
          ))}
        </div>
      </section>

      <p className="mt-6 text-center text-sm text-muted">
        Vous avez un souci avec un colis précis ?{' '}
        <Link to="/mes-colis" className="font-semibold text-brand hover:underline">Ouvrez-le depuis Mes colis</Link>{' '}
        puis « Signaler un problème ».
      </p>
    </div>
  )
}
