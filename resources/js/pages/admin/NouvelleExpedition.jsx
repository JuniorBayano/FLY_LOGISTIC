import { useMemo, useState } from 'react'
import { usePage } from '@inertiajs/react'
import { Link, useSearchParams } from '../../navigation'
import { CheckCircle2, Info, Link2, MessageCircle, Plane, Printer, Search, Ship, Sparkles, X } from 'lucide-react'
import { PhoneField, SelectField, TextField } from '../../components/Fields'
import { useAuth } from '../../auth/contexte'
import { useConfiguration } from '../../configuration/contexte'
import { envoyer } from '../../api/client'
import BoutonsFacture from '../../components/BoutonsFacture'
import { AlerteErreur } from '../../components/Fields'
import { VILLES } from '../../utils/villes'
import { formatFCFA, formatNombre, formatTelephone, libelleUnite } from '../../utils/format'
import { calculerFret, calculerSpecial } from '../../utils/tarif'
import { lienWhatsApp } from '../../utils/whatsapp'

const carte = 'rounded-2xl border border-line bg-white p-4 shadow-card md:p-5'

const MODES = {
  AERIEN: { label: 'Fret aérien', icon: Plane, delai: '5 à 7 jours', unite: 'kg', depart: 'Départ en avion sous 48 h.' },
  MARITIME: { label: 'Fret maritime groupage', icon: Ship, delai: '35 à 45 jours', unite: 'm³', depart: 'Départ par bateau au prochain groupage.' },
}

/** Client de l'annuaire (prop « clients ») → forme utilisée par la recherche */
const versClient = (c) => ({ code: c.code, nom: c.nom, phone: c.telephone, agence: c.agence, email: c.email })

/** Annonce (prop « annonces ») → forme utilisée par l'écran */
const versAnnonce = (a) => ({ ...a, id: a.code, suivi: a.suivi ?? '' })

/** Message WhatsApp de confirmation (aperçu + envoi) */
function messageCreation({ code, client, cartons, quantite, fret, unite, total }, ADRESSES_CHINE) {
  const prenom = (client?.nom || 'client').split(' ')[0]
  return [
    `Bonjour ${prenom} 👋`,
    `Votre colis ${code} (${cartons || 1} carton${Number(cartons) > 1 ? 's' : ''}, ${String(quantite || 0).replace('.', ',')} ${unite ? libelleUnite(unite, quantite) : MODES[fret].unite}) est reçu à ${ADRESSES_CHINE[fret].ville}.`,
    MODES[fret].depart,
    `Montant : ${formatFCFA(total)}, à régler à l’arrivée.`,
    `Suivi et facture : ${window.location.origin}/colis/${code}`,
  ].join('\n')
}

/* ---------- Recherche d'un client existant ---------- */
function RechercheClient({ clients, client, onChoisir, erreur }) {
  const [q, setQ] = useState('')
  const [ouvert, setOuvert] = useState(false)

  if (client) {
    return (
      <div className="flex items-center justify-between gap-3 rounded-xl border border-brand bg-brand-soft p-3">
        <div className="min-w-0">
          <p className="truncate font-semibold text-ink">{client.nom}</p>
          <p className="text-xs text-muted">
            +237 {formatTelephone(client.phone)} · <span className="font-mono">{client.code}</span>
          </p>
        </div>
        <button type="button" onClick={() => onChoisir(null)} className="rounded-lg p-2 text-muted hover:bg-white" aria-label="Changer de client">
          <X className="size-4" />
        </button>
      </div>
    )
  }

  const t = q.trim().toLowerCase()
  const chiffres = t.replace(/\D/g, '')
  const resultats = t
    ? clients.filter(
        (c) => c.nom.toLowerCase().includes(t) || c.code.toLowerCase().includes(t) || (chiffres.length >= 3 && c.phone.includes(chiffres)),
      ).slice(0, 6)
    : []

  return (
    <div className="relative">
      <label className="mb-1.5 block text-sm font-semibold">Client</label>
      <div className="relative">
        <Search className="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-muted" />
        <input
          type="search"
          value={q}
          onChange={(e) => {
            setQ(e.target.value)
            setOuvert(true)
          }}
          onFocus={() => setOuvert(true)}
          placeholder="Nom, téléphone ou code client (CL-…)"
          className={`h-12 w-full rounded-xl border bg-white pr-4 pl-11 placeholder:text-slate-400 focus:border-brand focus:ring-3 focus:ring-brand-soft focus:outline-none ${erreur ? 'border-danger' : 'border-line'}`}
        />
      </div>
      {erreur && <p className="mt-1.5 text-sm text-danger">{erreur}</p>}
      {ouvert && t && (
        <ul className="absolute inset-x-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-xl border border-line bg-white py-1 shadow-xl">
          {resultats.length ? (
            resultats.map((c) => (
              <li key={c.code}>
                <button
                  type="button"
                  onClick={() => {
                    onChoisir(c)
                    setQ('')
                    setOuvert(false)
                  }}
                  className="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left hover:bg-page"
                >
                  <span className="min-w-0">
                    <span className="block truncate text-sm font-semibold text-ink">{c.nom}</span>
                    <span className="block text-xs text-muted">+237 {formatTelephone(c.phone)} · {c.agence}</span>
                  </span>
                  <span className="font-mono text-xs text-muted">{c.code}</span>
                </button>
              </li>
            ))
          ) : (
            <li className="px-4 py-3 text-sm text-muted">Aucun client trouvé. Utilisez « Nouveau client ».</li>
          )}
        </ul>
      )}
    </div>
  )
}

/* ---------- Écran de confirmation + étiquettes imprimables ---------- */
function Confirmation({ expedition, onNouvelle }) {
  const { utilisateur } = useAuth()
  const { ADRESSES_CHINE } = useConfiguration()
  const { code, client, cartons, fret, agence, total } = expedition
  const etiquettes = Array.from({ length: Number(cartons) }, (_, i) => i + 1)
  return (
    <div className="mx-auto max-w-3xl">
      <div className="pas-impression text-center">
        <span className="mx-auto flex size-16 items-center justify-center rounded-full bg-success-soft text-success">
          <CheckCircle2 className="size-9" />
        </span>
        <h1 className="mt-4 text-2xl font-bold text-brand">Expédition créée</h1>
        <p className="mt-1 text-muted">
          <span className="font-mono text-lg font-bold text-ink">{code}</span> · {client.nom} · {formatFCFA(total)}
        </p>
        <p className="mt-1 text-xs text-muted">Enregistrée par {utilisateur.nom} ({utilisateur.agence}) · statut « Reçu en Chine »</p>

        <div className="mt-6 grid gap-2 sm:grid-cols-2">
          <button type="button" onClick={() => window.print()} className="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-brand font-semibold text-white hover:bg-brand-dark">
            <Printer className="size-5" /> Imprimer {etiquettes.length} étiquette{etiquettes.length > 1 ? 's' : ''}
          </button>
          {expedition.whatsapp && (
            <a
              href={lienWhatsApp(client.phone, messageCreation(expedition, ADRESSES_CHINE))}
              target="_blank"
              rel="noreferrer"
              className="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-success font-semibold text-white hover:opacity-90"
            >
              <MessageCircle className="size-5" /> Envoyer le WhatsApp
            </a>
          )}
        </div>
        <BoutonsFacture
          espace="admin"
          code={code}
          texte={`Bonjour ${client.nom.split(' ')[0]}, voici la facture de votre colis ${code} (${formatFCFA(total)}). — Fly Logistics`}
          className="mt-2"
        />
        <div className="mt-3 flex justify-center gap-6 text-sm font-semibold">
          <Link to={`/admin/colis/${code}`} className="text-brand hover:underline">Voir le colis</Link>
          <button type="button" onClick={onNouvelle} className="text-brand hover:underline">Nouvelle expédition</button>
        </div>
      </div>

      {/* Étiquettes : seule cette zone sort à l'impression (une par carton) */}
      <div className="zone-impression mt-8 grid gap-4 sm:grid-cols-2">
        {etiquettes.map((n) => (
          <div key={n} className="etiquette rounded-xl border-2 border-dashed border-ink/30 bg-white p-4">
            <div className="flex items-center justify-between text-xs font-bold tracking-wider text-muted uppercase">
              <span>Fly Logistics</span>
              <span>{fret === 'AERIEN' ? '✈ Aérien' : '⛴ Maritime'}</span>
            </div>
            <p className="mt-2 font-mono text-3xl font-extrabold text-ink">{code}</p>
            <p className="mt-1 text-lg font-bold text-ink">Carton {n} / {etiquettes.length}</p>
            <div className="mt-3 border-t border-ink/20 pt-2 text-sm">
              <p className="font-semibold">{client.nom} · {client.code ?? 'Nouveau client'}</p>
              <p>+237 {formatTelephone(client.phone)}</p>
              <p className="mt-1 font-bold">{ADRESSES_CHINE[fret].ville} → {agence}</p>
            </div>
          </div>
        ))}
      </div>
    </div>
  )
}

function Formulaire({ clients, annonces, onCreee }) {
  const { utilisateur } = useAuth()
  const { ADRESSES_CHINE, AGENCES, TARIFS } = useConfiguration()
  // Agence de retrait proposée : celle de l'admin si c'est une agence de retrait, sinon la première
  const agenceParDefaut = AGENCES[utilisateur.agence] ? utilisateur.agence : Object.keys(AGENCES)[0]
  const [params] = useSearchParams()
  const annonceInitiale = annonces.find((a) => a.id === params.get('annonce') && a.statut === 'EN_ATTENTE')
  const clientInitial = annonceInitiale ? clients.find((c) => c.code === annonceInitiale.client.code) : null
  const annonceEnAttente = (codeClient) => annonces.find((a) => a.client.code === codeClient && a.statut === 'EN_ATTENTE')

  const vide = {
    typeClient: 'EXISTANT',
    client: clientInitial ?? null,
    nouveau: { nom: '', phone: '', ville: '', email: '' },
    agence: [annonceInitiale?.agence, clientInitial?.agence].find((a) => a && AGENCES[a]) ?? agenceParDefaut,
    annonce: annonceInitiale ?? null,
    description: annonceInitiale?.description ?? '',
    fret: annonceInitiale?.fret ?? 'AERIEN',
    cartons: String(annonceInitiale?.cartons ?? 1),
    quantite: '',
    valeur: '',
    whatsapp: true,
    // Colis spécial : prix par unité fixé par l'admin
    special: false,
    contenu: '',
    unite: (annonceInitiale?.fret ?? 'AERIEN') === 'AERIEN' ? 'KG' : 'M3',
    prix: '',
  }
  const [f, setF] = useState(vide)
  const [erreurs, setErreurs] = useState({})
  const [erreurServeur, setErreurServeur] = useState('')
  const [envoi, setEnvoi] = useState(false)

  const maj = (patch) => setF((x) => ({ ...x, ...patch }))
  const effacer = (...champs) => setErreurs((e) => Object.fromEntries(Object.entries(e).filter(([k]) => !champs.includes(k))))

  const client = f.typeClient === 'EXISTANT' ? f.client : f.nouveau.nom ? { ...f.nouveau, phone: f.nouveau.phone.replace(/\D/g, '') } : null
  const calcul = f.special ? calculerSpecial(f.quantite, f.prix) : calculerFret(f.fret, f.quantite, TARIFS)
  // Unité affichée : celle du colis spécial, sinon kg (aérien) ou m³ (maritime)
  const unite = f.special ? f.unite : f.fret === 'AERIEN' ? 'KG' : 'M3'
  const labelQuantite = unite === 'PIECE' ? 'Nombre de pièces' : f.fret === 'AERIEN' ? 'Poids total (kg)' : 'Volume total (m³)'
  const suggestion = f.typeClient === 'EXISTANT' && f.client && !f.annonce ? annonceEnAttente(f.client.code) : null
  const codeApercu = 'FL-XXXX-CMR'

  const choisirClient = (c) => {
    maj({ client: c, agence: c?.agence && AGENCES[c.agence] ? c.agence : f.agence, annonce: null })
    effacer('client')
  }

  const lierAnnonce = (a) => {
    maj({ annonce: a, description: a.description, cartons: String(a.cartons), fret: a.fret, unite: a.fret === 'AERIEN' ? 'KG' : 'M3', agence: AGENCES[a.agence] ? a.agence : f.agence })
    effacer('description', 'cartons')
  }

  const creer = async (e) => {
    e.preventDefault()
    setErreurServeur('')
    const next = {}
    if (f.typeClient === 'EXISTANT' && !f.client) next.client = 'Choisissez le client.'
    if (f.typeClient === 'NOUVEAU') {
      if (f.nouveau.nom.trim().length < 2) next.nom = 'Entrez le nom du client.'
      if (f.nouveau.phone.replace(/\D/g, '').length !== 9) next.phone = 'Entrez les 9 chiffres du numéro WhatsApp.'
      if (!f.nouveau.ville) next.ville = 'Choisissez la ville.'
    }
    if (f.description.trim().length < 3) next.description = 'Décrivez la marchandise.'
    if (!(Number(f.cartons) >= 1)) next.cartons = 'Au moins 1 carton.'
    if (!(calcul.quantite > 0)) next.quantite = unite === 'PIECE' ? 'Entrez le nombre de pièces.' : f.fret === 'AERIEN' ? 'Entrez le poids.' : 'Entrez le volume.'
    else if (unite === 'PIECE' && !Number.isInteger(calcul.quantite)) next.quantite = 'Entrez un nombre entier de pièces.'
    if (f.special && f.contenu.trim().length < 3) next.contenu = 'Précisez ce que contient le colis.'
    if (f.special && !(Number(f.prix) > 0)) next.prix = `Entrez le prix par ${libelleUnite(unite)}.`
    setErreurs(next)
    if (Object.keys(next).length) {
      window.scrollTo({ top: 0, behavior: 'smooth' })
      return
    }
    // Le serveur génère le code FL-XXXX-CMR, recalcule le prix (c'est lui qui fait foi), enregistre l'auteur
    // et passe l'annonce liée à « Reçue »
    setEnvoi(true)
    try {
      const nouveau = f.typeClient === 'NOUVEAU'
      const cree = await envoyer('/admin/colis', {
        clientCode: nouveau ? null : f.client.code,
        nouveauClient: nouveau ? { nom: f.nouveau.nom.trim(), telephone: client.phone, ville: f.nouveau.ville, email: f.nouveau.email.trim() || null } : null,
        annonceCode: f.annonce?.id ?? null,
        agenceId: AGENCES[f.agence]?.id,
        description: f.description.trim(),
        fret: f.fret,
        cartons: Number(f.cartons),
        quantite: calcul.quantite,
        valeurDeclaree: f.valeur ? Number(f.valeur) : null,
        whatsapp: f.whatsapp,
        special: f.special,
        contenu: f.special ? f.contenu.trim() : null,
        unite: f.special ? f.unite : null,
        prixUnitaire: f.special ? Number(f.prix) : null,
      })
      onCreee({
        code: cree.code,
        client: { ...client, code: cree.client.code, phone: cree.client.telephone },
        cartons: cree.cartons,
        quantite: Number(cree.quantite),
        fret: cree.fret,
        unite: cree.unite,
        agence: cree.agence,
        total: cree.montant,
        whatsapp: f.whatsapp,
      })
      window.scrollTo({ top: 0 })
    } catch (err) {
      // Noms des champs côté serveur → champs du formulaire
      const correspondance = {
        clientCode: 'client', 'nouveauClient.nom': 'nom', 'nouveauClient.telephone': 'phone', 'nouveauClient.ville': 'ville',
        description: 'description', cartons: 'cartons', quantite: 'quantite',
        contenu: 'contenu', unite: 'unite', prixUnitaire: 'prix',
      }
      const parChamp = Object.fromEntries(Object.entries(err.champs).filter(([k]) => correspondance[k]).map(([k, v]) => [correspondance[k], v]))
      setErreurs(parChamp)
      const autres = Object.entries(err.champs).filter(([k]) => !correspondance[k]).map(([, v]) => v)
      if (!Object.keys(parChamp).length || autres.length) setErreurServeur(autres.join(' ') || err.message)
      window.scrollTo({ top: 0, behavior: 'smooth' })
    } finally {
      setEnvoi(false)
    }
  }

  const Mode = MODES[f.fret]

  return (
    <>
      <h1 className="text-2xl font-bold text-brand">Nouvelle expédition</h1>
      <p className="mt-0.5 text-sm text-muted">Enregistrer une marchandise reçue en Chine.</p>

      <form onSubmit={creer} noValidate className="mt-5 grid gap-4 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start lg:gap-6">
        <div className="space-y-4">
          {/* 1 · Client */}
          <section className={`${carte} space-y-4`}>
            <div className="flex flex-wrap items-center justify-between gap-3">
              <h2 className="font-bold text-ink">1 · Client</h2>
              <div className="grid grid-cols-2 gap-1 rounded-xl bg-page p-1">
                {[['EXISTANT', 'Client existant'], ['NOUVEAU', 'Nouveau client']].map(([cle, label]) => (
                  <button
                    key={cle}
                    type="button"
                    onClick={() => {
                      maj({ typeClient: cle, annonce: cle === 'NOUVEAU' ? null : f.annonce })
                      effacer('client', 'nom', 'phone', 'ville')
                    }}
                    className={`rounded-lg px-3 py-2 text-sm font-semibold transition-colors ${f.typeClient === cle ? 'bg-brand text-white shadow-sm' : 'text-muted hover:text-brand'}`}
                  >
                    {label}
                  </button>
                ))}
              </div>
            </div>

            {f.typeClient === 'EXISTANT' ? (
              <RechercheClient clients={clients} client={f.client} onChoisir={choisirClient} erreur={erreurs.client} />
            ) : (
              <div className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                  <TextField label="Nom du client" value={f.nouveau.nom} onChange={(e) => { maj({ nouveau: { ...f.nouveau, nom: e.target.value } }); effacer('nom') }} error={erreurs.nom} />
                  <PhoneField label="Numéro WhatsApp" value={f.nouveau.phone} onChange={(v) => { maj({ nouveau: { ...f.nouveau, phone: v } }); effacer('phone') }} error={erreurs.phone} />
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                  <SelectField label="Ville" value={f.nouveau.ville} onChange={(e) => { maj({ nouveau: { ...f.nouveau, ville: e.target.value } }); effacer('ville') }} error={erreurs.ville}>
                    <option value="" disabled>Choisir…</option>
                    {VILLES.map((v) => <option key={v}>{v}</option>)}
                  </SelectField>
                  <TextField label="Email (facultatif)" type="email" value={f.nouveau.email} onChange={(e) => maj({ nouveau: { ...f.nouveau, email: e.target.value } })} />
                </div>
                <p className="flex gap-2 text-xs text-muted">
                  <Info className="size-4 shrink-0" />
                  Le client pourra créer son compte avec ce numéro WhatsApp : ses colis apparaîtront automatiquement.
                </p>
              </div>
            )}

            <SelectField label="Agence de retrait" value={f.agence} onChange={(e) => maj({ agence: e.target.value })}>
              {Object.keys(AGENCES).map((a) => <option key={a}>{a}</option>)}
            </SelectField>

            {/* Annonce liée, ou annonce en attente proposée pour ce client */}
            {f.annonce && (
              <div className="flex items-start gap-3 rounded-xl border border-success-soft bg-success-soft/60 p-3 text-sm text-success">
                <Link2 className="mt-0.5 size-4 shrink-0" />
                <p className="flex-1">
                  Liée à l’annonce <b>{f.annonce.id}</b> : « {f.annonce.description} »
                  {f.annonce.suivi && <> · suivi <span className="font-mono">{f.annonce.suivi}</span></>}
                </p>
                <button type="button" onClick={() => maj({ annonce: null })} className="font-semibold hover:underline">Délier</button>
              </div>
            )}
            {suggestion && (
              <div className="flex items-start gap-3 rounded-xl border border-sky-soft bg-sky-soft/60 p-3 text-sm text-brand">
                <Info className="mt-0.5 size-4 shrink-0" />
                <p className="flex-1">
                  Ce client a une <b>annonce en attente</b> : « {suggestion.description} »{suggestion.fournisseur && ` · ${suggestion.fournisseur}`}.{' '}
                  <button type="button" onClick={() => lierAnnonce(suggestion)} className="font-semibold underline">Lier à cette expédition</button>
                </p>
              </div>
            )}
          </section>

          {/* 2 · Marchandise */}
          <section className={`${carte} space-y-4`}>
            <h2 className="font-bold text-ink">2 · Marchandise reçue en Chine</h2>
            <TextField
              label="Description"
              placeholder="Ex. Téléphones portables & accessoires"
              value={f.description}
              onChange={(e) => { maj({ description: e.target.value }); effacer('description') }}
              error={erreurs.description}
            />
            <div className="grid gap-3 sm:grid-cols-2">
              {Object.entries(MODES).map(([cle, m]) => (
                <button
                  key={cle}
                  type="button"
                  aria-pressed={f.fret === cle}
                  onClick={() => { maj({ fret: cle, quantite: '', unite: cle === 'AERIEN' ? 'KG' : 'M3' }); effacer('quantite', 'unite') }}
                  className={`flex items-start gap-3 rounded-xl border-2 p-3 text-left transition-colors ${f.fret === cle ? 'border-brand bg-brand-soft' : 'border-line hover:bg-page'}`}
                >
                  <m.icon className="mt-0.5 size-5 shrink-0 text-brand" />
                  <span className="flex-1">
                    <span className="block text-sm font-bold text-ink">{m.label}</span>
                    <span className="block text-xs text-muted">{m.delai} · {formatNombre(TARIFS[cle])} FCFA / {m.unite}</span>
                  </span>
                  {f.fret === cle && <span className="text-xs font-bold text-success">Choisi</span>}
                </button>
              ))}
            </div>
            <p className="text-xs text-muted">Réception : adresse {f.fret === 'AERIEN' ? 'aérien' : 'maritime'} · {ADRESSES_CHINE[f.fret].ville}</p>

            {/* Colis spécial : l'admin précise le contenu et fixe le prix par unité */}
            <div className={`rounded-xl border-2 p-3 ${f.special ? 'border-violet bg-violet-soft/50' : 'border-line'}`}>
              <label className="flex cursor-pointer items-start gap-3 text-sm">
                <input
                  type="checkbox"
                  checked={f.special}
                  onChange={(e) => { maj({ special: e.target.checked }); effacer('contenu', 'prix', 'unite', 'quantite') }}
                  className="mt-0.5 size-5 shrink-0 accent-[var(--color-violet)]"
                />
                <span>
                  <span className="flex items-center gap-1.5 font-semibold text-ink"><Sparkles className="size-4 text-violet" /> Colis spécial</span>
                  <span className="block text-xs text-muted">Le prix n’est pas le tarif général : vous le fixez par {f.fret === 'AERIEN' ? 'kg ou par pièce' : 'm³'}, sans minimum facturé.</span>
                </span>
              </label>
              {f.special && (
                <div className="mt-3 space-y-4">
                  <TextField
                    label="Ce qu’il y a dedans"
                    placeholder="Ex. 40 téléphones Samsung A15 avec chargeurs"
                    value={f.contenu}
                    onChange={(e) => { maj({ contenu: e.target.value }); effacer('contenu') }}
                    error={erreurs.contenu}
                  />
                  <div className="grid gap-4 sm:grid-cols-2">
                    <div>
                      <span className="mb-1.5 block text-sm font-semibold">Prix fixé par</span>
                      <div className="grid grid-flow-col gap-1 rounded-xl bg-white p-1">
                        {(f.fret === 'AERIEN' ? ['KG', 'PIECE'] : ['M3']).map((u) => (
                          <button
                            key={u}
                            type="button"
                            onClick={() => { maj({ unite: u }); effacer('unite', 'quantite', 'prix') }}
                            className={`rounded-lg px-3 py-2 text-sm font-semibold ${f.unite === u ? 'bg-violet text-white' : 'text-muted hover:text-violet'}`}
                          >
                            {u === 'PIECE' ? 'pièce' : libelleUnite(u)}
                          </button>
                        ))}
                      </div>
                      {erreurs.unite && <p className="mt-1.5 text-sm text-danger">{erreurs.unite}</p>}
                    </div>
                    <TextField
                      label={`Prix par ${libelleUnite(unite)} (FCFA)`}
                      inputMode="numeric"
                      placeholder="Ex. 3 500"
                      value={f.prix}
                      onChange={(e) => { maj({ prix: e.target.value.replace(/\D/g, '') }); effacer('prix') }}
                      error={erreurs.prix}
                    />
                  </div>
                </div>
              )}
            </div>
            <div className="grid gap-4 sm:grid-cols-3">
              <TextField label="Nombre de cartons" type="number" inputMode="numeric" min="1" value={f.cartons} onChange={(e) => { maj({ cartons: e.target.value }); effacer('cartons') }} error={erreurs.cartons} />
              <TextField
                label={labelQuantite}
                inputMode={unite === 'PIECE' ? 'numeric' : 'decimal'}
                placeholder={unite === 'PIECE' ? 'Ex. 40' : f.fret === 'AERIEN' ? 'Ex. 30,0' : 'Ex. 1,2'}
                value={f.quantite}
                onChange={(e) => { maj({ quantite: e.target.value.replace(unite === 'PIECE' ? /\D/g : /[^\d.,]/g, '') }); effacer('quantite') }}
                error={erreurs.quantite}
              />
              <TextField label="Valeur déclarée (FCFA)" inputMode="numeric" placeholder="Facultatif" value={f.valeur} onChange={(e) => maj({ valeur: e.target.value.replace(/\D/g, '') })} />
            </div>
          </section>

          {/* 3 · Options */}
          <section className={`${carte} space-y-3`}>
            <h2 className="font-bold text-ink">3 · Options</h2>
            <label className="flex min-h-11 cursor-pointer items-center gap-3 text-sm">
              <input type="checkbox" checked={f.whatsapp} onChange={(e) => maj({ whatsapp: e.target.checked })} className="size-5 shrink-0 accent-[var(--color-brand)]" />
              Envoyer la confirmation WhatsApp au client
            </label>
            <p className="flex items-center gap-3 border-t border-line pt-3 text-sm">
              <input type="checkbox" checked readOnly disabled className="size-5 shrink-0 accent-[var(--color-brand)]" />
              Statut initial : <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Reçu en Chine</span>
            </p>
            <p className="flex items-center gap-3 border-t border-line pt-3 text-sm text-muted">
              <Info className="size-4 shrink-0" />
              La facture PDF (avec le logo) pourra être envoyée sur WhatsApp juste après la création.
            </p>
          </section>
        </div>

        {/* Colonne de droite : calcul, aperçu WhatsApp, étiquettes, boutons */}
        <aside className="space-y-4 lg:sticky lg:top-24">
          <section className="rounded-2xl bg-brand p-4 text-white shadow-card md:p-5">
            <h2 className="text-[11px] font-bold tracking-wider text-brand-soft uppercase">Calcul du montant</h2>
            <dl className="mt-3 space-y-2 text-sm">
              <div className="flex justify-between gap-3">
                <dt className="text-brand-soft">{unite === 'PIECE' ? 'Pièces' : f.fret === 'AERIEN' ? 'Poids' : 'Volume'}</dt>
                <dd className="font-semibold">{calcul.quantite ? `${String(calcul.quantite).replace('.', ',')} ${libelleUnite(unite, calcul.quantite)}` : '—'}</dd>
              </div>
              {calcul.minimumApplique && (
                <div className="flex justify-between gap-3 text-accent">
                  <dt>Minimum facturé</dt>
                  <dd className="font-semibold">{String(calcul.facturee).replace('.', ',')} {Mode.unite}</dd>
                </div>
              )}
              <div className="flex justify-between gap-3">
                <dt className="text-brand-soft">{f.special ? `Prix spécial / ${libelleUnite(unite)}` : `Tarif ${f.fret === 'AERIEN' ? 'aérien' : 'maritime'}`}</dt>
                <dd className="font-semibold">× {formatNombre(calcul.tarif)} FCFA</dd>
              </div>
              <div className="flex justify-between gap-3">
                <dt className="text-brand-soft">Frais de transit</dt>
                <dd className="font-semibold">Inclus</dd>
              </div>
              {calcul.brut > 0 && Math.round(calcul.brut) !== calcul.total && (
                <div className="flex justify-between gap-3 text-xs text-brand-soft">
                  <dt>Arrondi à la centaine supérieure</dt>
                  <dd>{formatNombre(Math.round(calcul.brut))} → {formatNombre(calcul.total)}</dd>
                </div>
              )}
            </dl>
            <div className="mt-4 flex items-end justify-between gap-3 border-t border-white/15 pt-4">
              <span className="font-semibold">Total à payer</span>
              <span className="text-2xl font-extrabold">{formatFCFA(calcul.total)}</span>
            </div>
          </section>

          {f.whatsapp && (
            <section className={carte}>
              <h2 className="text-[11px] font-bold tracking-wider text-muted uppercase">Aperçu du WhatsApp</h2>
              <p className="mt-3 rounded-xl bg-success-soft/70 p-3 text-sm whitespace-pre-line text-ink">
                {messageCreation({ code: codeApercu, client, cartons: f.cartons, quantite: calcul.quantite, fret: f.fret, unite, total: calcul.total }, ADRESSES_CHINE)}
              </p>
            </section>
          )}

          <section className={`${carte} flex items-center gap-3`}>
            <Printer className="size-8 shrink-0 text-brand" />
            <div className="text-sm">
              <p className="font-bold text-ink">Étiquettes</p>
              <p className="text-muted">
                {Math.max(1, Number(f.cartons) || 1)} étiquette{Number(f.cartons) > 1 ? 's' : ''} (1 par carton) · {ADRESSES_CHINE[f.fret].ville} → {f.agence}
              </p>
            </div>
          </section>

          <AlerteErreur>{erreurServeur}</AlerteErreur>
          <button type="submit" disabled={envoi} className="h-12 w-full rounded-xl bg-brand font-semibold text-white hover:bg-brand-dark disabled:opacity-60">
            {envoi ? 'Création…' : 'Créer l’expédition & imprimer'}
          </button>
          <p className="text-center text-xs text-muted">Enregistrée au nom de {utilisateur.nom} ({utilisateur.agence})</p>
        </aside>
      </form>
    </>
  )
}

/** Clients et annonces reçus en props (rechargés après chaque création), puis le formulaire (ou la confirmation) */
export default function NouvelleExpedition() {
  const { clients, annonces } = usePage().props
  const donnees = useMemo(() => ({ clients: clients.map(versClient), annonces: annonces.map(versAnnonce) }), [clients, annonces])
  const [creee, setCreee] = useState(null)
  const [formulaire, setFormulaire] = useState(0) // change à chaque « Nouvelle expédition » pour repartir de zéro

  if (creee) {
    return (
      <Confirmation
        expedition={creee}
        onNouvelle={() => {
          setCreee(null)
          setFormulaire((n) => n + 1)
        }}
      />
    )
  }
  return <Formulaire key={formulaire} clients={donnees.clients} annonces={donnees.annonces} onCreee={setCreee} />
}
