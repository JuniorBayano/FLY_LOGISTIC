# Suivi du portage

Origine : `/home/junior/Documents/Projets/fly_logistics/frontend`. Statuts : **copié** (identique, pas encore adapté) → **porté** (adapté à Inertia) → **validé** (vérifié dans le navigateur).

## Frontend

| Origine | Destination | Statut |
|---|---|---|
| `src/api/client.js` | `resources/js/api/client.js` | porté (`soumettre`, `envoyer` → flash « resultat », factures par la session ; ancien client JSON et jeton retirés) |
| `src/api/colis.js` | `resources/js/api/colis.js` | porté (hooks lisant la prop « colis », factures `/colis/…/facture` et `/admin/colis/…/facture`) |
| `src/assets/logo.png` | `resources/js/assets/logo.png` | copié |
| `src/auth/AuthProvider.jsx` | `resources/js/auth/AuthProvider.jsx` | supprimé (props partagées + middlewares) |
| `src/auth/contexte.js` | `resources/js/auth/contexte.js` | porté (`useAuth` : auth.utilisateur, connecter/inscrire par soumettre) |
| `src/auth/RouteProtegee.jsx` | `resources/js/auth/RouteProtegee.jsx` | supprimé (props partagées + middlewares) |
| `src/components/admin/AdminLayout.jsx` | `resources/js/components/admin/AdminLayout.jsx` | porté (navigation Inertia, `children`, pastilles depuis la prop partagée « compteurs ») |
| `src/components/AuthCard.jsx` | `resources/js/components/AuthCard.jsx` | porté (navigation Inertia, `children`) |
| `src/components/Badges.jsx` | `resources/js/components/Badges.jsx` | copié |
| `src/components/BoutonsFacture.jsx` | `resources/js/components/BoutonsFacture.jsx` | copié (inchangé : les factures passent par `api/colis.js`) |
| `src/components/Chargement.jsx` | `resources/js/components/Chargement.jsx` | copié |
| `src/components/client/ClientLayout.jsx` | `resources/js/components/client/ClientLayout.jsx` | porté (navigation Inertia, `children`) |
| `src/components/client/ColisCard.jsx` | `resources/js/components/client/ColisCard.jsx` | copié |
| `src/components/CopyButton.jsx` | `resources/js/components/CopyButton.jsx` | copié |
| `src/components/Fields.jsx` | `resources/js/components/Fields.jsx` | copié |
| `src/components/Logo.jsx` | `resources/js/components/Logo.jsx` | copié |
| `src/components/Modal.jsx` | `resources/js/components/Modal.jsx` | copié |
| `src/components/PhotosField.jsx` | `resources/js/components/PhotosField.jsx` | copié |
| `src/components/Stepper.jsx` | `resources/js/components/Stepper.jsx` | copié |
| `src/configuration/ConfigurationProvider.jsx` | `resources/js/configuration/ConfigurationProvider.jsx` | supprimé (props partagées + middlewares) |
| `src/configuration/ConfigurationRequise.jsx` | `resources/js/configuration/ConfigurationRequise.jsx` | supprimé (props partagées + middlewares) |
| `src/configuration/contexte.js` | `resources/js/configuration/contexte.js` | porté (`useConfiguration` lit la prop partagée `configuration`) |
| `src/data/admin.js` | — | supprimé (remplacé par les props Inertia) |
| `src/data/mock.js` | `resources/js/data/mock.js` | supprimé (`VILLES` → `utils/villes.js`) |
| `src/pages/admin/Annonces.jsx` | `resources/js/pages/admin/Annonces.jsx` | porté (prop « annonces ») |
| `src/pages/admin/Clients.jsx` | `resources/js/pages/admin/Clients.jsx` | porté (prop « clients », création par `envoyer`) |
| `src/pages/admin/DetailColisAdmin.jsx` | `resources/js/pages/admin/DetailColisAdmin.jsx` | porté (étape par `envoyer`) |
| `src/pages/admin/Litiges.jsx` | `resources/js/pages/admin/Litiges.jsx` | porté (6c : prop « litiges », vraies photos, notes, prise en charge, résolution) |
| `src/pages/admin/NouvelleExpedition.jsx` | `resources/js/pages/admin/NouvelleExpedition.jsx` | porté (props « clients » et « annonces », création par `envoyer`) |
| `src/pages/admin/Parametres.jsx` | `resources/js/pages/admin/Parametres.jsx` | porté (prop `parametres`, envoi par soumettre) |
| `src/pages/admin/RemiseGuichet.jsx` | `resources/js/pages/admin/RemiseGuichet.jsx` | porté (6b : colis prêts, remis du jour, remise ; 6c : litige au guichet) |
| `src/pages/admin/TableauDeBord.jsx` | `resources/js/pages/admin/TableauDeBord.jsx` | porté (prop « colis », étape par `envoyer`, chiffres preuves et litiges depuis « compteurs ») |
| `src/pages/admin/ValiderPaiements.jsx` | `resources/js/pages/admin/ValiderPaiements.jsx` | porté (6a : vraie capture ; montant, destinataire, date cochés par l'admin) |
| `src/pages/client/AdresseChine.jsx` | `resources/js/pages/client/AdresseChine.jsx` | porté (configuration partagée) |
| `src/pages/client/Aide.jsx` | `resources/js/pages/client/Aide.jsx` | porté (configuration partagée) |
| `src/pages/client/AnnoncerColis.jsx` | `resources/js/pages/client/AnnoncerColis.jsx` | porté (prop « annonces », `envoyer`) |
| `src/pages/client/DetailColis.jsx` | `resources/js/pages/client/DetailColis.jsx` | porté (via `useColisClient`) |
| `src/pages/client/MesColis.jsx` | `resources/js/pages/client/MesColis.jsx` | porté (via `useMesColis`) |
| `src/pages/client/PayerColis.jsx` | `resources/js/pages/client/PayerColis.jsx` | porté (6a : envoi de la preuve, motif de refus affiché) |
| `src/pages/client/Profil.jsx` | `resources/js/pages/client/Profil.jsx` | porté (envoi par soumettre) |
| `src/pages/client/SignalerProbleme.jsx` | `resources/js/pages/client/SignalerProbleme.jsx` | porté (6c : envoi du signalement et des photos) |
| `src/pages/Connexion.jsx` | `resources/js/pages/Connexion.jsx` | porté (envoi au serveur : soumettre) |
| `src/pages/Inscription.jsx` | `resources/js/pages/Inscription.jsx` | porté (envoi au serveur : soumettre) |
| `src/pages/MotDePasseOublie.jsx` | `resources/js/pages/MotDePasseOublie.jsx` | porté (envoi au serveur : soumettre) |
| `src/pages/ReinitialiserMotDePasse.jsx` | `resources/js/pages/ReinitialiserMotDePasse.jsx` | porté (envoi au serveur : soumettre) |
| `src/utils/format.js` | `resources/js/utils/format.js` | copié |
| `src/utils/statuts.js` | `resources/js/utils/statuts.js` | copié |
| `src/utils/tarif.js` | `resources/js/utils/tarif.js` | copié |
| `src/utils/validation.js` | `resources/js/utils/validation.js` | copié |
| `src/utils/whatsapp.js` | `resources/js/utils/whatsapp.js` | copié |
| `src/index.css` | `resources/css/app.css` | copié |
| `public/favicon.png` | `public/favicon.png` | copié |
| `index.html` | `resources/views/app.blade.php` | copié (meta, polices, favicon, titre) |
| `src/App.jsx` | `routes/web.php` | en cours (authentification, profil, adresse Chine, aide, paramètres, clients, annonces, colis, factures ; paiements, guichet, litiges à l'étape 6) |
| `src/main.jsx` | `resources/js/app.jsx` | porté |
| `react-router-dom` | `resources/js/navigation.jsx` | porté (mêmes noms : Link, NavLink, Navigate, useNavigate, useLocation, useParams, useSearchParams) |
| `src/data/mock.js` → `VILLES` | `resources/js/utils/villes.js` | porté |

Toutes les pages : import `react-router-dom` remplacé par `navigation.jsx` (seul changement). Les pages avec données attendent leurs contrôleurs (étapes 2 à 5).

## Backend

| Origine (`backend/src/main/…`) | Destination | Statut |
|---|---|---|
| `db/migration/V1__schema.sql` (+ V2 rappels, V3 `cible_code` 150) | `database/migrations/2026_12_07_2234*_create_*_tables.php` (5 fichiers par section) | porté |
| séquences `seq_code_*` | table `compteur` (CLIENT 745, ANNONCE 121, PREUVE 501, LITIGE 16) | porté |
| `JSONB` / `INTEGER[]` | colonnes `json` (`journal_action.details`, `parametres.rappels_stockage`) | porté |
| CHECK sur listes de valeurs | `enum()` (CHECK généré par SQLite) | porté |
| CHECK numériques et multi-colonnes | validation PHP (étapes 3 à 6) | à faire |
| index partiel `ux_preuve_reference_validee` | même index (SQL direct) | porté |
| `db/demo/V1_1__donnees_demo.sql` + `V2_1__demo_arrondi_superieur.sql` | `database/seeders/DemoSeeder.php` | porté |
| `colis/CalculFret.java` | `app/Services/CalculFret.php` (entiers + bcmath) | porté |
| `colis/Stockage.java` | `app/Services/Stockage.php` | porté |

Tables gardées avec leurs noms d'origine (`agence`, `admin`, `client`, `colis`…) et leurs colonnes (`cree_le`, `mot_de_passe_hash`…).
| `auth/AuthController.java` + `AuthService.java` + `AuthDtos.java` | `app/Http/Controllers/Auth/*`, `app/Services/AuthService.php`, `app/Http/Requests/Auth/*` | porté |
| `auth/Telephones.java` | `app/Services/Telephones.php` | porté |
| `auth/MotDePasseService.java` + `JetonReinitialisation*.java` | `app/Services/MotDePasseService.php`, `app/Models/JetonReinitialisation.php` | porté |
| `securite/*` (JWT, rôles) | sessions, guards `client` / `admin` (`config/auth.php`), middlewares `admin.actif` / `super.admin` | porté |
| `notification/ModelesEmail.java` + `EmailService.java` | `app/Mail/*`, `resources/views/emails/*` (logo joint : `resources/images/logo-email.png`) | porté |
| `client/Client.java`, `admin/Admin.java`, `agence/Agence.java` | `app/Models/*` (+ factories) | porté |
| `client/ClientRepository.prochainNumeroCode` | `app/Services/Compteurs.php` | porté |
| `admin/AdminService.java` (création + invitation) | `app/Services/AdminService.php`, `Admin/AdminController` | porté |
| `parametres/*` (service, DTO, contrôleur, entités) | `app/Services/ParametresService.php`, `app/Models/{Parametres,AdresseChine,MotifRefus}.php`, `Admin/ParametresController`, `Admin/ParametresRequest` | porté |
| `GET /api/public/configuration` | prop partagée `configuration` (`HandleInertiaRequests`) | porté |
| `journal/*` | `app/Services/JournalService.php`, `app/Models/JournalAction.php` | porté |
| `agence/AgenceService.agenceDeRetrait` | `ProfilService::agenceDeRetrait` | porté |
| `client/ClientAdminService.java` + `ClientController` (annuaire) | `app/Services/ClientAdminService.php`, `Admin/ClientController`, `Admin/NouveauClientRequest` | porté |
| `annonce/*` | `app/Models/Annonce.php`, `app/Services/AnnonceService.php`, `Client/AnnonceController`, `Admin/AnnonceController`, `Client/NouvelleAnnonceRequest` | porté |
| `colis/Colis.java`, `HistoriqueColis.java`, `ColisService.java`, `ColisController.java` | `app/Models/{Colis,HistoriqueColis}.php`, `app/Services/ColisService.php`, `Admin/ColisController`, `Client/ColisController`, `Admin/{NouvelleExpedition,ChangementEtape}Request` | porté |
| — (écrans fictifs, pas de backend d'origine) | 6a : `app/Models/{Fichier,PreuvePaiement}.php`, `app/Services/{FichierService,PaiementService}.php`, `Client/PaiementController`, `Admin/PaiementController`, `Client/PreuvePaiementRequest`, `Admin/RefusPreuveRequest` | porté |
| — (écran fictif) | 6b : `app/Models/Remise.php`, `app/Services/GuichetService.php`, `Admin/GuichetController`, `Admin/RemiseRequest` | porté |
| — (écrans fictifs) | 6c : `app/Models/{Litige,LitigeMessage}.php`, `app/Services/{LitigeService,CompteursAdmin}.php`, `Client/LitigeController`, `Admin/LitigeController`, `Client/SignalementRequest`, `Admin/{LitigeGuichet,NoteLitige,ResolutionLitige}Request`, prop partagée `compteurs` | porté |
| `colis/FactureService.java` (openhtmltopdf) | `app/Services/FactureService.php` + `resources/views/facture.blade.php` (dompdf, DejaVu Sans ; logo seulement si l'extension `gd` est installée) | porté |
| `client/ProfilService.java` + `ClientController` (profil, mot de passe) | `app/Services/ProfilService.php`, `Client/ProfilController`, `Client/{Profil,MotDePasse}Request` | porté |
| — (prévu au guichet, pas d'écran d'origine) | Rappels de stockage : `app/Models/RappelStockage.php`, `GuichetService::rappeler` / `rappelsDus`, `Admin/GuichetController@rappel`, `Admin/RappelStockageRequest`, bloc « Rappels de stockage » de `RemiseGuichet.jsx`, `messageRappelStockage` (`utils/whatsapp.js`) | porté |

## Ajouts après la migration

| Fonction | Fichiers | Statut |
|---|---|---|
| Super admin sur les autres admins : rôle super admin, lien de mot de passe, journal d'actions | `AdminService::{changerRole,envoyerLien,journal}`, `MotDePasseService::envoyerLienAdmin`, `Admin/AdminController@{role,lien,journal}`, `Admin/RoleAdminRequest`, fenêtre « Gérer » de `Parametres.jsx`, page `admin/JournalAdmin.jsx` | fait |
| Colis spécial : contenu, unité (kg / pièce en aérien, m³ en maritime), prix par unité fixé par l'admin, sans minimum | migration `add_colis_special_columns`, `Colis::{uniteFacturee,libelleUnite,UNITES}`, `ColisService::calculSpecial`, `NouvelleExpeditionRequest`, `FactureService::donneesVue` + `facture.blade.php`, `NouvelleExpedition.jsx`, `SpecialBadge` (`Badges.jsx`), `formatQuantite`/`libelleUnite` (`utils/format.js`), `calculerSpecial` (`utils/tarif.js`) | fait |
| Remise au guichet réservée à l'agence de retrait du colis (super admin excepté) | `GuichetService::{peutRemettre,remettre}`, `RemiseGuichet.jsx` | fait |
| Retour à une étape précédente : super admin seulement, motif obligatoire (historique + journal) | migration `add_motif_to_historique_colis_table`, `ColisService::changerEtape`, `ChangementEtapeRequest`, `DetailColisAdmin.jsx` | fait |
| Correction d'un colis par le super admin (description, contenu, cartons, quantité, prix spécial, valeur déclarée, agence) avec motif ; montant figé si payé ou preuve en attente | `ColisService::{corriger,changements,corrections}`, `Admin/CorrectionColisRequest`, `ColisController@corriger`, `PATCH /admin/colis/{code}`, `JournalAction::{admin,agence}`, fenêtre « Corriger » de `DetailColisAdmin.jsx` | fait |
| Photos réduites (1 920 px) et converties en JPEG dans le navigateur avant l'envoi ; message clair si le format n'est pas lisible (HEIC) | `utils/images.js` (`preparerPhoto`), `PhotosField.jsx`, `PayerColis.jsx` | fait |
| Mots de passe : 8 caractères au minimum ; admins 10 avec lettres et chiffres | `InscriptionRequest`, `ReinitialisationRequest`, `Client/MotDePasseRequest`, `MotDePasseService::{assezSolidePourAdmin,pourAdmin}`, `ReinitialiserMotDePasse.jsx`, `Inscription.jsx`, `Profil.jsx` | fait |
| Blocage d'un compte 15 min après 5 échecs de connexion (en plus de la limite par IP) | `AuthService::verifier` (RateLimiter) | fait |
| En-têtes de sécurité, cookie de session en HTTPS en production, modèle `.env.production.example` | `EnTetesSecurite` (`bootstrap/app.php`), `config/session.php` | fait |
| Admin sur téléphone : barre du bas (Colis, Guichet, Paiements, Litiges, Menu) avec compteurs ; boutons d'action fixés juste au-dessus | `AdminLayout.jsx` (`BarreDuBas`), `components/admin/BarreActionMobile.jsx`, `Parametres.jsx` | fait |
| Guichet sur téléphone : « Il manque : … » et « Confirmer la remise » toujours visibles en bas | `RemiseGuichet.jsx` | fait |
| Cibles tactiles d'environ 44 px (boutons, liens retour, cases à cocher et leur zone cliquable) | pages admin, `PayerColis.jsx`, `PhotosField.jsx`, `CopyButton.jsx` | fait |
