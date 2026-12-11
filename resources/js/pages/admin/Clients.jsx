import { useMemo, useState } from 'react'
import { usePage } from '@inertiajs/react'
import { Link, useSearchParams } from '../../navigation'
import { ArrowLeft, CheckCircle2, ChevronRight, History, MessageCircle, Plus, Search, Users, X } from 'lucide-react'
import { PaiementBadge, SpecialBadge, StatutBadge } from '../../components/Badges'
import { envoyer } from '../../api/client'
import { useAuth } from '../../auth/contexte'
import { AlerteErreur, PhoneField, SelectField, TextField } from '../../components/Fields'
import Modal from '../../components/Modal'
import { useConfiguration } from '../../configuration/contexte'
import { VILLES } from '../../utils/villes'
import { formatFCFA, formatQuantite, formatTelephone, initiales } from '../../utils/format'
import { lienWhatsApp } from '../../utils/whatsapp'
import { estEmail } from '../../utils/validation'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'

const moisAnnee = (iso) => {
  const s = new Intl.DateTimeFormat('fr-FR', { month: 'long', year: 'numeric' }).format(new Date(iso))
  return s.charAt(0).toUpperCase() + s.slice(1)
}

/**
 * Client reçu en prop (annuaire admin) → forme utilisée par l'écran.
 * Le serveur calcule le stockage et le solde (fret à payer + stockage) à partir des vrais colis.
 */
function versEcran(c) {
  const actifs = c.colisActifs.map((x) => ({ ...x, quantite: Number(x.quantite) }))
  return {
    code: c.code,
    nom: c.nom,
    phone: c.telephone,
    email: c.email,
    ville: c.ville,
    quartier: c.quartier,
    agence: c.agence,
    pro: c.professionnel,
    compte: c.compte,
    depuis: c.depuis,
    totalColis: c.totalColis,
    s: {
      actifs,
      impayes: actifs.filter((x) => x.paiement === 'A_PAYER' || x.paiement === 'REFUSE'),
      stockage: c.stockage,
      solde: c.solde,
      preuve: c.preuveEnvoyee,
    },
  }
}

function Solde({ s }) {
  if (s.solde > 0 && s.impayes.length)
    return <span className="rounded-full bg-accent-soft px-2.5 py-1 text-xs font-semibold whitespace-nowrap text-accent-dark">{formatFCFA(s.solde)}</span>
  if (s.stockage > 0)
    return <span className="rounded-full bg-danger-soft px-2.5 py-1 text-xs font-semibold whitespace-nowrap text-danger">Stockage · {formatFCFA(s.stockage)}</span>
  if (s.preuve) return <span className="rounded-full bg-sky-soft px-2.5 py-1 text-xs font-semibold whitespace-nowrap text-brand">Preuve envoyée</span>
  return <span className="rounded-full bg-success-soft px-2.5 py-1 text-xs font-semibold whitespace-nowrap text-success">À jour</span>
}

/** Message de relance qui récapitule tout ce qui reste à payer */
function messageRelance(client, s) {
  const lignes = s.impayes.map((c) => `• ${c.code} : ${formatFCFA(c.montant)}`)
  if (s.stockage) lignes.push(`• Frais de stockage : ${formatFCFA(s.stockage)}`)
  return `Bonjour ${client.nom.split(' ')[0]}, il reste ${formatFCFA(s.solde)} à régler :\n${lignes.join('\n')}\nPayer : ${window.location.origin}/mes-colis\n— Fly Logistics`
}

/* ---------- Fiche client ---------- */
function Fiche({ client, onFermer }) {
  const s = client.s
  const infos = [
    ['WhatsApp', `+237 ${formatTelephone(client.phone)}`],
    ['Email', client.email || '—'],
    ['Ville', [client.ville, client.quartier].filter(Boolean).join(' · ')],
    ['Agence de retrait', client.agence ?? '—'],
    ['Client depuis', `${moisAnnee(client.depuis)} · ${client.totalColis} colis`],
  ]
  return (
    <section className={`${carte} space-y-5`}>
      <div className="flex items-center justify-between">
        <h2 className="text-[11px] font-bold tracking-wider text-muted uppercase">Fiche client</h2>
        <button type="button" onClick={onFermer} className="-m-2 hidden size-11 items-center justify-center rounded-lg text-muted hover:bg-page lg:flex" aria-label="Fermer la fiche">
          <X className="size-4" />
        </button>
      </div>

      <div className="flex items-center gap-3">
        <span className="flex size-14 shrink-0 items-center justify-center rounded-full bg-sky-soft text-lg font-bold text-brand">{initiales(client.nom)}</span>
        <div className="min-w-0">
          <p className="truncate text-lg font-bold text-ink">{client.nom}</p>
          <p className="font-mono text-xs text-muted">{client.code} · {client.pro ? 'Professionnel' : 'Particulier'}</p>
          {!client.compte && (
            <span className="mt-1 inline-block rounded-full bg-accent-soft px-2 py-0.5 text-[11px] font-semibold text-accent-dark">Pas encore inscrit</span>
          )}
        </div>
      </div>

      <dl className="space-y-2.5 text-sm">
        {infos.map(([k, v]) => (
          <div key={k} className="flex justify-between gap-3">
            <dt className="text-muted">{k}</dt>
            <dd className="truncate text-right font-semibold text-ink">{v}</dd>
          </div>
        ))}
      </dl>

      {s.solde > 0 && (
        <div className="flex items-center justify-between rounded-xl bg-accent-soft p-3 text-sm">
          <span className="font-semibold text-accent-dark">Reste à encaisser</span>
          <span className="font-extrabold text-accent-dark">{formatFCFA(s.solde)}</span>
        </div>
      )}

      <div>
        <p className="text-[11px] font-bold tracking-wider text-muted uppercase">Colis actifs · {s.actifs.length}</p>
        {s.actifs.length ? (
          <ul className="mt-2 space-y-2">
            {s.actifs.map((c) => (
              <li key={c.code}>
                <Link to={`/admin/colis/${c.code}`} className="block rounded-xl border border-line p-3 hover:bg-page">
                  <div className="flex items-center justify-between gap-2">
                    <span className="font-mono text-sm font-bold text-ink">{c.code}</span>
                    <StatutBadge statut={c.statut} />
                  </div>
                  <div className="mt-2 flex items-center justify-between gap-2">
                    <span className="text-xs text-muted">{c.fret === 'AERIEN' ? '✈' : '⛴'} {formatQuantite(c.quantite, c.fret, c.unite)} · {c.special && <SpecialBadge contenu={c.contenu} className="mr-1" />}{c.description}</span>
                    <PaiementBadge statut={c.paiement} />
                  </div>
                </Link>
              </li>
            ))}
          </ul>
        ) : (
          <p className="mt-2 text-sm text-muted">Aucun colis en cours.</p>
        )}
      </div>

      <div className="grid grid-cols-2 gap-2">
        <Link
          to={`/admin?q=${encodeURIComponent(client.nom)}`}
          className="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-brand-soft text-sm font-semibold text-brand hover:bg-sky-soft"
        >
          <History className="size-4" /> Historique
        </Link>
        <a
          href={lienWhatsApp(client.phone, s.solde > 0 ? messageRelance(client, s) : `Bonjour ${client.nom.split(' ')[0]}, `)}
          target="_blank"
          rel="noreferrer"
          className="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-success text-sm font-semibold text-white hover:opacity-90"
        >
          <MessageCircle className="size-4" /> {s.solde > 0 ? 'Relancer' : 'WhatsApp'}
        </a>
      </div>
    </section>
  )
}

/* ---------- Nouveau client ---------- */
function ModalNouveau({ ouvert, onFermer, onCree }) {
  const { utilisateur } = useAuth()
  const { AGENCES } = useConfiguration()
  // Agence proposée : celle de l'admin si c'est une agence de retrait, sinon la première
  const agenceParDefaut = AGENCES[utilisateur.agence] ? utilisateur.agence : Object.keys(AGENCES)[0]
  const vide = { nom: '', phone: '', email: '', ville: '', agence: agenceParDefaut, pro: false }
  const [f, setF] = useState(vide)
  const [erreurs, setErreurs] = useState({})
  const [erreurServeur, setErreurServeur] = useState('')
  const [envoi, setEnvoi] = useState(false)
  const maj = (champ, valeur) => {
    setF((x) => ({ ...x, [champ]: valeur }))
    setErreurs((e) => ({ ...e, [champ]: undefined }))
  }

  const creer = async () => {
    const next = {}
    if (f.nom.trim().length < 2) next.nom = 'Entrez le nom.'
    const tel = f.phone.replace(/\D/g, '')
    if (tel.length !== 9) next.phone = 'Entrez les 9 chiffres du numéro.'
    if (f.email && !estEmail(f.email)) next.email = 'Adresse email invalide.'
    if (!f.ville) next.ville = 'Choisissez la ville.'
    setErreurs(next)
    setErreurServeur('')
    if (Object.keys(next).length) return

    setEnvoi(true)
    try {
      const cree = await envoyer('/admin/clients', {
        nom: f.nom.trim(), telephone: tel, email: f.email.trim() || null, ville: f.ville, agenceId: AGENCES[f.agence]?.id, professionnel: f.pro,
      })
      setF(vide)
      onCree(versEcran(cree))
    } catch (err) {
      // Le serveur vérifie les doublons (numéro, email) : noms de ses champs → champs du formulaire
      const { telephone, agenceId, ...autres } = err.champs
      const parChamp = { ...autres, ...(telephone && { phone: telephone }), ...(agenceId && { agence: agenceId }) }
      setErreurs(parChamp)
      if (!Object.keys(parChamp).length) setErreurServeur(err.message)
    } finally {
      setEnvoi(false)
    }
  }

  return (
    <Modal
      ouvert={ouvert}
      onFermer={onFermer}
      titre="Nouveau client"
      pied={
        <div className="grid grid-cols-2 gap-2">
          <button type="button" onClick={onFermer} className="h-11 rounded-xl bg-brand-soft text-sm font-semibold text-brand">Annuler</button>
          <button type="button" onClick={creer} disabled={envoi} className="h-11 rounded-xl bg-brand text-sm font-semibold text-white hover:bg-brand-dark disabled:opacity-60">
            {envoi ? 'Création…' : 'Créer le client'}
          </button>
        </div>
      }
    >
      <div className="space-y-4">
        <div className="grid grid-cols-2 gap-1 rounded-xl bg-page p-1">
          {[[false, 'Particulier'], [true, 'Professionnel']].map(([v, label]) => (
            <button key={label} type="button" onClick={() => maj('pro', v)} className={`rounded-lg py-2 text-sm font-semibold ${f.pro === v ? 'bg-brand text-white' : 'text-muted'}`}>
              {label}
            </button>
          ))}
        </div>
        <TextField label={f.pro ? 'Nom de l’entreprise' : 'Nom complet'} value={f.nom} onChange={(e) => maj('nom', e.target.value)} error={erreurs.nom} />
        <PhoneField label="Numéro WhatsApp" value={f.phone} onChange={(v) => maj('phone', v)} error={erreurs.phone} />
        <TextField label="Email (facultatif)" type="email" value={f.email} onChange={(e) => maj('email', e.target.value)} error={erreurs.email} />
        <div className="grid grid-cols-2 gap-3">
          <SelectField label="Ville" value={f.ville} onChange={(e) => maj('ville', e.target.value)} error={erreurs.ville}>
            <option value="" disabled>Choisir…</option>
            {VILLES.map((v) => <option key={v}>{v}</option>)}
          </SelectField>
          <SelectField label="Agence" value={f.agence} onChange={(e) => maj('agence', e.target.value)} error={erreurs.agence}>
            {Object.keys(AGENCES).map((a) => <option key={a}>{a}</option>)}
          </SelectField>
        </div>
        <p className="text-xs text-muted">
          Le client pourra ensuite créer son compte avec ce numéro WhatsApp. Une fois créée, la fiche ne peut plus être modifiée par un admin.
        </p>
        <AlerteErreur>{erreurServeur}</AlerteErreur>
      </div>
    </Modal>
  )
}

export default function Clients() {
  const { utilisateur } = useAuth()
  const [params, setParams] = useSearchParams()
  // Annuaire envoyé par le contrôleur (rechargé après la création d'une fiche)
  const liste = usePage().props.clients
  const clients = useMemo(() => liste.map(versEcran), [liste])
  const [filtre, setFiltre] = useState('TOUS')
  const [ville, setVille] = useState('')
  const [recherche, setRecherche] = useState('')
  const [modal, setModal] = useState(false)
  const [cree, setCree] = useState(null)

  const avecSituation = clients
  const FILTRES = [
    ['TOUS', 'Tous', () => true],
    ['ACTIFS', 'Avec colis actifs', (c) => c.s.actifs.length > 0],
    ['SOLDE', 'Solde à régler', (c) => c.s.solde > 0],
    ['SANS_COMPTE', 'Pas inscrits', (c) => !c.compte],
  ]
  const test = FILTRES.find((f) => f[0] === filtre)[2]
  const q = recherche.trim().toLowerCase()
  const chiffres = q.replace(/\D/g, '')
  const visibles = avecSituation.filter(
    (c) =>
      test(c) &&
      (!ville || c.ville === ville) &&
      (!q || c.nom.toLowerCase().includes(q) || c.code.toLowerCase().includes(q) || (chiffres.length >= 3 && c.phone.includes(chiffres))),
  )
  const aEncaisser = avecSituation.reduce((s, c) => s + c.s.solde, 0)

  const ouvert = clients.find((c) => c.code === params.get('client'))
  const ouvrir = (c) => setParams({ client: c.code })

  const surCree = (nouveau) => {
    setModal(false)
    setCree(nouveau)
    setParams({ client: nouveau.code })
  }

  return (
    <>
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold text-brand">Clients</h1>
          <p className="mt-0.5 text-sm text-muted">{clients.length} clients · {formatFCFA(aEncaisser)} à encaisser</p>
        </div>
        <button type="button" onClick={() => setModal(true)} className="inline-flex h-11 items-center gap-2 rounded-xl bg-brand px-4 text-sm font-semibold text-white hover:bg-brand-dark">
          <Plus className="size-4" /> Nouveau client
        </button>
      </div>

      {cree && (
        <div className="mt-4 flex items-start gap-3 rounded-xl border border-success-soft bg-success-soft/60 p-3 text-sm text-success">
          <CheckCircle2 className="mt-0.5 size-5 shrink-0" />
          <p className="flex-1">Client <b>{cree.nom}</b> créé ({cree.code}) · par {utilisateur.nom}</p>
          <button type="button" onClick={() => setCree(null)} aria-label="Masquer"><X className="size-4" /></button>
        </div>
      )}

      <div className={`mt-5 grid gap-4 ${ouvert ? 'lg:grid-cols-[minmax(0,1fr)_340px]' : ''} lg:items-start`}>
        {/* Liste — cachée sur téléphone quand une fiche est ouverte */}
        <div className={`min-w-0 space-y-4 ${ouvert ? 'hidden lg:block' : ''}`}>
          <div className="flex flex-col gap-3 md:flex-row md:items-center">
            <div className="relative flex-1">
              <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" />
              <input
                type="search"
                value={recherche}
                onChange={(e) => setRecherche(e.target.value)}
                placeholder="Nom, téléphone ou code client…"
                className="h-11 w-full rounded-xl border border-line bg-white pr-3 pl-9 placeholder:text-slate-400 focus:border-brand focus:outline-none md:text-sm"
              />
            </div>
            <select
              aria-label="Filtrer par ville"
              value={ville}
              onChange={(e) => setVille(e.target.value)}
              className="h-11 rounded-xl border border-line bg-white px-3 text-sm font-semibold focus:border-brand focus:outline-none"
            >
              <option value="">Toutes les villes</option>
              {[...new Set(clients.map((c) => c.ville))].map((v) => <option key={v}>{v}</option>)}
            </select>
          </div>

          <div className="-mx-4 flex gap-2 overflow-x-auto px-4 md:mx-0 md:flex-wrap md:px-0 [&::-webkit-scrollbar]:hidden">
            {FILTRES.map(([cle, label, f]) => (
              <button
                key={cle}
                type="button"
                onClick={() => setFiltre(cle)}
                className={`inline-flex h-11 shrink-0 items-center gap-1.5 rounded-xl border px-3 text-sm font-semibold ${
                  filtre === cle ? 'border-brand bg-brand text-white' : 'border-line bg-white text-ink hover:bg-brand-soft'
                }`}
              >
                {label} <span className={filtre === cle ? 'text-brand-soft' : 'text-muted'}>{avecSituation.filter(f).length}</span>
              </button>
            ))}
          </div>

          {visibles.length === 0 ? (
            <div className={`${carte} flex flex-col items-center py-12 text-center`}>
              <Users className="size-8 text-muted" />
              <p className="mt-2 text-sm text-muted">Aucun client ne correspond.</p>
            </div>
          ) : (
            <>
              {/* Tableau (grand écran) */}
              <div className="hidden overflow-hidden rounded-2xl border border-line bg-white shadow-card md:block">
                <table className="w-full text-left text-sm">
                  <thead className="border-b border-line bg-page/60 text-[11px] font-bold tracking-wider text-muted uppercase">
                    <tr>
                      <th className="px-4 py-3">Client</th>
                      <th className="px-4 py-3">Téléphone</th>
                      <th className="px-4 py-3 text-center">Colis actifs</th>
                      <th className="px-4 py-3">Solde</th>
                      <th className="px-4 py-3 text-right">Actions</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-line">
                    {visibles.map((c) => (
                      <tr key={c.code} onClick={() => ouvrir(c)} className={`cursor-pointer hover:bg-page/60 ${ouvert?.code === c.code ? 'bg-sky-soft/60' : ''}`}>
                        <td className="px-4 py-3">
                          <p className="font-semibold whitespace-nowrap text-ink">{c.nom}</p>
                          <p className="text-xs text-muted">
                            {[c.ville, c.quartier].filter(Boolean).join(' · ')}
                            {c.pro && ' · Pro'}
                            {!c.compte && <span className="text-accent-dark"> · pas inscrit</span>}
                          </p>
                        </td>
                        <td className="px-4 py-3 whitespace-nowrap">+237 {formatTelephone(c.phone)}</td>
                        <td className="px-4 py-3 text-center font-semibold">{c.s.actifs.length}</td>
                        <td className="px-4 py-3"><Solde s={c.s} /></td>
                        <td className="px-4 py-3 text-right">
                          {c.s.solde > 0 ? (
                            <a
                              href={lienWhatsApp(c.phone, messageRelance(c, c.s))}
                              target="_blank"
                              rel="noreferrer"
                              onClick={(e) => e.stopPropagation()}
                              className="inline-flex h-11 items-center rounded-lg bg-brand-soft px-3 text-sm font-semibold text-brand hover:bg-sky-soft"
                            >
                              Relancer
                            </a>
                          ) : (
                            <span className="inline-flex h-11 items-center rounded-lg bg-brand-soft px-3 text-sm font-semibold text-brand">Voir</span>
                          )}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
                <p className="border-t border-line px-4 py-3 text-xs text-muted">{visibles.length} sur {clients.length} clients</p>
              </div>

              {/* Liste (téléphone) */}
              <ul className="space-y-2 md:hidden">
                {visibles.map((c) => (
                  <li key={c.code}>
                    <button type="button" onClick={() => ouvrir(c)} className="flex w-full items-center gap-3 rounded-2xl border border-line bg-white p-3 text-left shadow-card">
                      <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-sky-soft text-sm font-bold text-brand">{initiales(c.nom)}</span>
                      <span className="min-w-0 flex-1">
                        <span className="block truncate font-semibold text-ink">{c.nom}</span>
                        <span className="block text-xs text-muted">
                          {c.s.actifs.length} colis actif{c.s.actifs.length > 1 ? 's' : ''} · {c.ville}
                        </span>
                        <span className="mt-1.5 block"><Solde s={c.s} /></span>
                      </span>
                      <ChevronRight className="size-4 shrink-0 text-muted" />
                    </button>
                  </li>
                ))}
              </ul>
            </>
          )}
        </div>

        {ouvert && (
          <div className="min-w-0 lg:sticky lg:top-24">
            <button type="button" onClick={() => setParams({})} className="mb-3 inline-flex h-11 items-center gap-1.5 text-sm font-semibold text-brand lg:hidden">
              <ArrowLeft className="size-4" /> Clients
            </button>
            <Fiche client={ouvert} onFermer={() => setParams({})} />
          </div>
        )}
      </div>

      <ModalNouveau ouvert={modal} onFermer={() => setModal(false)} onCree={surCree} />
    </>
  )
}
