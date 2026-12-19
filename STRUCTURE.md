# STRUCTURE — architecture microservices Immobilier

Squelette de la future architecture (5 services Laravel 13 / PHP 8.4, frontend React + Vite en JSX).
Hors tickets déjà faits (listés dans les conventions), chaque classe ou composant est vide et porte en commentaire son rôle et son ticket Jira.
L'application actuelle reste dans `Projet-devops/`, non modifiée.

**Conventions**
- Backend : chaque service suit `services/<nom>/app/Http/Controllers` (requête), `Http/Requests` (validation), `Services` (logique métier), `Models` (tables), `Policies` (droits), `Events`, `Listeners`, `Jobs`, puis `database/migrations`, `routes/api.php`, `tests/Feature`.
- Frontend : `frontend/src/features/<nom>/{pages,components,api}`. Le code commun à plusieurs features est dans `src/shared/` (`api/axios.js`, `context/AuthContext.jsx`, `components/`, `styles/`, `utils/`), repris de `Projet-devops/frontend` sans la session ni le CSRF de l’ancienne application ; une feature l’importe avec `../../../shared/…`.
- Gateway : Traefik route `http://localhost:8088/api/<nom>` vers le service `<nom>`.
- Un dossier sans fichier contient un `.gitkeep` qui explique à quoi il servira.
- La 3D et le plan 2D ont été abandonnés (IMMO-20 et le plan 2D d’IMMO-19 retirés, avec la photo 360°) : la fiche d’un bien n’a plus que sa galerie de photos.
- Description automatique (IMMO-21) : `DESCRIPTION_PROVIDER=gemini` (Gemini en ligne, niveau gratuit ; clé GEMINI_API_KEY seulement dans `services/biens/.env`, jamais dans Git) ou `modele` (phrases assemblées en PHP, sans réseau, par défaut). Si Gemini échoue, le modèle de phrases rédige le texte : une description est toujours produite, et `generateur_description` garde son origine. Les descriptions sont rédigées en arrière-plan : file d’attente en base (`QUEUE_CONNECTION=database`, tables jobs et failed_jobs), traitée par `php artisan queue:work` (service worker à prévoir dans IMMO-22). `php artisan biens:generer-descriptions --limit=20` remplit la démonstration.
- Service biens (IMMO-15 à IMMO-19 et IMMO-21 faits) : application Laravel complète ; ses tests tournent sur MySQL 8 (base `biens_test`), car le schéma utilise un index spatial et `ST_Distance_Sphere`. Les photos (IMMO-19) demandent l’extension PHP GD (JPEG, PNG, WebP).
- Envois de fichiers du service biens : PHP refuse par défaut tout fichier de plus de 2 Mo. `services/biens/php/uploads.ini` relève les limites (6 Mo par fichier pour les photos de 5 Mo, 8 Mo par requête, 256 Mo de mémoire pour décoder une photo de 25 mégapixels) ; il est copié dans l’image Docker (IMMO-22), et Apache limite le corps d’une requête à 8 Mo (`docker/apache-biens.conf`).
- Fichiers des photos (IMMO-19) : disque Laravel `public` (`services/biens/storage/app/public/biens/<id>/`), servis par l’API sous `/api/biens/fichiers/…`. En Docker, ce dossier est le volume nommé `biens_photos` (IMMO-47) : les photos survivent à `docker compose down` et à la reconstruction de l’image. `storage:link` n’est pas nécessaire, car l’API sert elle-même les fichiers.
- JWT entre services : le service auth signe en RS256 avec sa clé privée ; chaque service vérifie avec la clé publique (`AUTH_JWT_PUBLIC_KEY`). Claims attendus : `sub` (id utilisateur), `role` (client, agent, admin_agence, super_admin), `agence_id` (ou null), `exp`.
- Commandes git de chaque branche, de sa création au pull : `gitcmd.md`.

## 1. Arborescence complète

```
immobilier/
├── frontend/
│   ├── public/
│   │   ├── favicon.svg   (socle frontend)
│   │   └── medina.svg   (socle frontend)
│   ├── src/
│   │   ├── features/
│   │   │   ├── auth/
│   │   │   │   ├── api/
│   │   │   │   │   └── authApi.js   (IMMO-8, IMMO-9, IMMO-10, IMMO-11, IMMO-12)
│   │   │   │   ├── components/
│   │   │   │   │   └── .gitkeep   (IMMO-1)
│   │   │   │   └── pages/
│   │   │   │       ├── ConnexionPage.jsx   (IMMO-8, IMMO-9)
│   │   │   │       ├── InscriptionPage.jsx   (IMMO-8)
│   │   │   │       ├── MotDePasseOubliePage.jsx   (IMMO-10)
│   │   │   │       └── ProfilPage.jsx   (IMMO-10, IMMO-12)
│   │   │   ├── biens/
│   │   │   │   ├── api/
│   │   │   │   │   └── biensApi.js   (IMMO-16, IMMO-17, IMMO-18, IMMO-19, IMMO-20, IMMO-21, IMMO-15, formulaire)
│   │   │   │   ├── components/
│   │   │   │   │   ├── CarteAnnonce.css   (IMMO-16, IMMO-17, IMMO-19, mise en page)
│   │   │   │   │   ├── CarteAnnonce.jsx   (IMMO-16, IMMO-17, IMMO-19, mise en page, IMMO-15)
│   │   │   │   │   ├── CarteInteractive.css   (IMMO-18, IMMO-19, mise en page)
│   │   │   │   │   ├── CarteInteractive.jsx   (IMMO-18, IMMO-19, mise en page)
│   │   │   │   │   ├── ChampFiltre.jsx   (IMMO-17, IMMO-15)
│   │   │   │   │   ├── ChampSaisie.jsx   (IMMO-15, formulaire)
│   │   │   │   │   ├── champsFiltres.js   (IMMO-17, mise en page, IMMO-15)
│   │   │   │   │   ├── ChoixDescription.css   (IMMO-21)
│   │   │   │   │   ├── ChoixDescription.jsx   (IMMO-21 ; Je la rédige / Générée automatiquement)
│   │   │   │   │   ├── ChoixPosition.jsx   (IMMO-15, formulaire)
│   │   │   │   │   ├── DescriptionBien.css   (IMMO-21)
│   │   │   │   │   ├── ActionsBien.jsx   (IMMO-16 ; boutons Modifier et Supprimer de la fiche)
│   │   │   │   │   ├── DescriptionBien.jsx   (IMMO-21 ; attente, mention, Régénérer, Retoucher)
│   │   │   │   │   ├── EnteteBien.css   (mise en page)
│   │   │   │   │   ├── EnteteBien.jsx   (mise en page)
│   │   │   │   │   ├── FiltresBiens.css   (IMMO-16, IMMO-17, mise en page, IMMO-15)
│   │   │   │   │   ├── FiltresBiens.jsx   (IMMO-17, mise en page, IMMO-15)
│   │   │   │   │   ├── FormulaireBien.css   (IMMO-15, formulaire)
│   │   │   │   │   ├── FormulaireBien.jsx   (IMMO-15, IMMO-16 ; formulaire partagé : création et modification)
│   │   │   │   │   ├── GaleriePhotos.css   (IMMO-19, mise en page, IMMO-19, photos de démo)
│   │   │   │   │   ├── GaleriePhotos.jsx   (IMMO-19)
│   │   │   │   │   ├── GestionMedias.css   (IMMO-19)
│   │   │   │   │   ├── GestionMedias.jsx   (IMMO-19, IMMO-20)
│   │   │   │   │   ├── InfosBien.css   (IMMO-16, IMMO-20, mise en page)
│   │   │   │   │   ├── InfosBien.jsx   (IMMO-16, IMMO-20, mise en page, IMMO-15)
│   │   │   │   │   ├── LocalisationBien.css   (mise en page)
│   │   │   │   │   ├── LocalisationBien.jsx   (mise en page)
│   │   │   │   │   ├── PageReserveeAgence.jsx   (IMMO-15, IMMO-16 ; message aux visiteurs)
│   │   │   │   │   ├── RedactionDescription.jsx   (IMMO-21 ; retoucher le texte généré, passage en manuel)
│   │   │   │   │   ├── ResultatsBiens.jsx   (IMMO-16, IMMO-17, mise en page)
│   │   │   │   │   ├── ResumeBien.css   (mise en page)
│   │   │   │   │   ├── ResumeBien.jsx   (mise en page, IMMO-15)
│   │   │   │   │   ├── SectionAnnonce.jsx   (IMMO-15, formulaire)
│   │   │   │   │   ├── SectionCaracteristiques.jsx   (IMMO-15, formulaire)
│   │   │   │   │   └── SectionLocalisation.jsx   (IMMO-15, formulaire)
│   │   │   │   ├── pages/
│   │   │   │   │   ├── DetailBienPage.css   (IMMO-19, IMMO-20, mise en page)
│   │   │   │   │   ├── DetailBienPage.jsx   (IMMO-16, IMMO-19, IMMO-20, mise en page, IMMO-15, formulaire)
│   │   │   │   │   ├── ListeBiensPage.css   (IMMO-16, IMMO-17, mise en page)
│   │   │   │   │   ├── ListeBiensPage.jsx   (IMMO-16, IMMO-17, IMMO-18, mise en page, IMMO-15)
│   │   │   │   │   ├── ModifierBienPage.jsx   (IMMO-16 ; /biens/:id/modifier)
│   │   │   │   │   ├── NouveauBienPage.jsx   (IMMO-15, formulaire)
│   │   │   │   │   └── PageFormulaireBien.css   (IMMO-15, IMMO-16 ; ancien NouveauBienPage.css)
│   │   │   │   ├── agentsDemo.js   (IMMO-15, formulaire ; liste provisoire, remplacée par le service auth, IMMO-11)
│   │   │   │   ├── formulaireBien.js   (IMMO-15, formulaire)
│   │   │   │   ├── libelles.js   (IMMO-15, IMMO-16, IMMO-18, IMMO-19, IMMO-20, formulaire)
│   │   │   │   ├── messagesErreur.js   (IMMO-19, IMMO-20)
│   │   │   │   ├── modificationBien.js   (IMMO-16 ; valeurs de départ et champs changés)
│   │   │   │   └── rechercheUrl.js   (IMMO-16, IMMO-17, mise en page, IMMO-15)
│   │   │   ├── paiements/
│   │   │   │   ├── api/
│   │   │   │   │   └── paiementsApi.js   (IMMO-33, IMMO-34, IMMO-35, IMMO-36, IMMO-37)
│   │   │   │   ├── components/
│   │   │   │   │   ├── EnregistrerCarte.jsx   (IMMO-33)
│   │   │   │   │   └── SignatureContrat.jsx   (IMMO-36)
│   │   │   │   └── pages/
│   │   │   │       ├── MesFacturesPage.jsx   (IMMO-37)
│   │   │   │       └── MesLocationsPage.jsx   (IMMO-34, IMMO-35)
│   │   │   └── visites/
│   │   │       ├── api/
│   │   │       │   └── visitesApi.js   (IMMO-25, IMMO-26, IMMO-27, IMMO-28, IMMO-29)
│   │   │       ├── components/
│   │   │       │   ├── ChoixCreneau.jsx   (IMMO-25, IMMO-26)
│   │   │       │   └── FormulaireAvis.jsx   (IMMO-29)
│   │   │       └── pages/
│   │   │           ├── CalendrierAgencePage.jsx   (IMMO-25, IMMO-27)
│   │   │           └── MesVisitesPage.jsx   (IMMO-26, IMMO-28)
│   │   ├── shared/
│   │   │   ├── api/
│   │   │   │   └── axios.js   (socle frontend, connexion de démo)
│   │   │   ├── auth/
│   │   │   │   └── jetonDemo.js   (connexion de démo provisoire, en attendant IMMO-8)
│   │   │   ├── components/
│   │   │   │   ├── CarteBien.jsx   (socle frontend)
│   │   │   │   ├── Icone.jsx   (socle frontend, mise en page, IMMO-15)
│   │   │   │   ├── Layout.jsx   (socle frontend ; sans pied de page)
│   │   │   │   ├── Marque.jsx   (socle frontend)
│   │   │   │   ├── Navbar.jsx   (socle frontend, IMMO-15, formulaire)
│   │   │   │   ├── Photo.jsx   (IMMO-19, photos de démo : image par défaut si la photo manque ou ne charge pas)
│   │   │   │   └── Visuel.jsx   (socle frontend, IMMO-19, photos de démo)
│   │   │   ├── context/
│   │   │   │   └── AuthContext.jsx   (socle frontend, connexion de démo)
│   │   │   ├── styles/
│   │   │   │   ├── base.css   (socle frontend, IMMO-19)
│   │   │   │   ├── composants.css   (socle frontend, mise en page, IMMO-15, formulaire)
│   │   │   │   ├── index.css   (socle frontend)
│   │   │   │   ├── pages.css   (socle frontend)
│   │   │   │   └── tokens.css   (socle frontend, mise en page)
│   │   │   ├── utils/
│   │   │   │   ├── format.js   (socle frontend)
│   │   │   │   ├── roles.js   (IMMO-15, formulaire)
│   │   │   │   └── useEcranLarge.js   (mise en page)
│   │   │   └── leaflet.js   (socle frontend, IMMO-18, mise en page)
│   │   ├── App.jsx   (socle frontend, IMMO-15, formulaire)
│   │   └── main.jsx   (socle frontend)
│   ├── scripts/
│   │   └── jeton-demo.mjs   (connexion de démo : « npm run jeton-demo »)
│   ├── .env.example   (socle frontend, connexion de démo)
│   ├── .gitignore   (IMMO-18, socle frontend)
│   ├── .oxlintrc.json   (socle frontend)
│   ├── index.html   (socle frontend)
│   ├── package-lock.json   (IMMO-18, IMMO-19, IMMO-20)
│   ├── package.json   (IMMO-18, IMMO-19, IMMO-20, connexion de démo)
│   └── vite.config.js   (socle frontend)
├── infra/
│   ├── grafana/
│   │   └── provisioning/
│   │       └── datasources/
│   │           └── prometheus.yml   (IMMO-51)
│   ├── mysql/
│   │   └── creer-bases.sql   (IMMO-7, IMMO-15, IMMO-24, IMMO-32, IMMO-40)
│   ├── prometheus/
│   │   └── prometheus.yml   (IMMO-51)
│   ├── rabbitmq/
│   │   └── rabbitmq.conf   (IMMO-41, IMMO-47)
│   └── traefik/
│       └── traefik.yml   (IMMO-48)
├── services/
│   ├── auth/
│   │   ├── app/
│   │   │   ├── Events/
│   │   │   │   ├── AgenceCreee.php   (IMMO-11)
│   │   │   │   ├── AgentCree.php   (IMMO-11)
│   │   │   │   ├── ReinitialisationMotDePasseDemandee.php   (IMMO-10, IMMO-41)
│   │   │   │   └── UtilisateurInscrit.php   (IMMO-8, IMMO-41)
│   │   │   ├── Http/
│   │   │   │   ├── Controllers/
│   │   │   │   │   ├── AgenceController.php   (IMMO-11)
│   │   │   │   │   ├── AgentController.php   (IMMO-11)
│   │   │   │   │   ├── ConnexionController.php   (IMMO-8)
│   │   │   │   │   ├── Controller.php   (IMMO-1)
│   │   │   │   │   ├── GoogleController.php   (IMMO-9)
│   │   │   │   │   ├── InscriptionController.php   (IMMO-8, IMMO-10)
│   │   │   │   │   ├── MotDePasseController.php   (IMMO-10)
│   │   │   │   │   └── ProfilController.php   (IMMO-10, IMMO-12)
│   │   │   │   └── Requests/
│   │   │   │       ├── ConnexionRequest.php   (IMMO-8)
│   │   │   │       ├── CreerAgenceRequest.php   (IMMO-11)
│   │   │   │       ├── CreerAgentRequest.php   (IMMO-11)
│   │   │   │       ├── InscriptionRequest.php   (IMMO-8)
│   │   │   │       ├── ModifierAgenceRequest.php   (IMMO-11)
│   │   │   │       ├── ModifierAgentRequest.php   (IMMO-11)
│   │   │   │       ├── ModifierProfilRequest.php   (IMMO-10, IMMO-12)
│   │   │   │       ├── MotDePasseOublieRequest.php   (IMMO-10)
│   │   │   │       └── ReinitialiserMotDePasseRequest.php   (IMMO-10)
│   │   │   ├── Jobs/
│   │   │   │   └── .gitkeep   (IMMO-1)
│   │   │   ├── Listeners/
│   │   │   │   └── .gitkeep   (IMMO-1)
│   │   │   ├── Models/
│   │   │   │   ├── Agence.php   (IMMO-11)
│   │   │   │   ├── Agent.php   (IMMO-11)
│   │   │   │   ├── Client.php   (IMMO-8, IMMO-12)
│   │   │   │   ├── CompteSocial.php   (IMMO-9)
│   │   │   │   ├── JetonReinitialisation.php   (IMMO-10)
│   │   │   │   └── Utilisateur.php   (IMMO-8, IMMO-11)
│   │   │   ├── Policies/
│   │   │   │   └── .gitkeep   (IMMO-1)
│   │   │   └── Services/
│   │   │       ├── ChiffrementCinService.php   (IMMO-12)
│   │   │       └── JwtService.php   (IMMO-8)
│   │   ├── database/
│   │   │   └── migrations/
│   │   │       ├── 2026_12_17_000001_create_utilisateurs_table.php   (IMMO-7, IMMO-8)
│   │   │       ├── 2026_12_17_000002_create_agences_table.php   (IMMO-7, IMMO-11)
│   │   │       ├── 2026_12_17_000003_create_clients_table.php   (IMMO-7, IMMO-8, IMMO-12)
│   │   │       ├── 2026_12_17_000004_create_agents_table.php   (IMMO-7, IMMO-11)
│   │   │       ├── 2026_12_17_000005_create_comptes_sociaux_table.php   (IMMO-7, IMMO-9)
│   │   │       └── 2026_12_17_000006_create_jetons_reinitialisation_table.php   (IMMO-7, IMMO-10)
│   │   ├── routes/
│   │   │   └── api.php   (IMMO-1)
│   │   ├── tests/
│   │   │   ├── Feature/
│   │   │   │   ├── AgenceTest.php   (IMMO-14, IMMO-11)
│   │   │   │   ├── AgentTest.php   (IMMO-14, IMMO-11)
│   │   │   │   ├── ChiffrementCinTest.php   (IMMO-14, IMMO-12)
│   │   │   │   ├── ConnexionTest.php   (IMMO-14, IMMO-8)
│   │   │   │   ├── GoogleTest.php   (IMMO-14, IMMO-9)
│   │   │   │   ├── InscriptionTest.php   (IMMO-14, IMMO-8, IMMO-10)
│   │   │   │   ├── MotDePasseTest.php   (IMMO-14, IMMO-10)
│   │   │   │   └── ProfilTest.php   (IMMO-14, IMMO-10)
│   │   │   └── TestCase.php   (IMMO-14)
│   │   ├── .env.example   (IMMO-7, IMMO-49)
│   │   ├── composer.json   (IMMO-1)
│   │   └── Dockerfile   (IMMO-13)
│   ├── biens/
│   │   ├── app/
│   │   │   ├── Auth/
│   │   │   │   └── UtilisateurJwt.php   (IMMO-16)
│   │   │   ├── Console/
│   │   │   │   └── Commands/
│   │   │   │       └── GenererDescriptions.php   (IMMO-21 ; php artisan biens:generer-descriptions)
│   │   │   ├── Events/
│   │   │   │   ├── BienCree.php   (IMMO-16)
│   │   │   │   ├── BienModifie.php   (IMMO-16, IMMO-15)
│   │   │   │   └── BienSupprime.php   (IMMO-16, IMMO-15)
│   │   │   ├── Exceptions/
│   │   │   │   ├── DescriptionImpossible.php   (IMMO-21)
│   │   │   │   └── IaSurchargee.php   (IMMO-21 ; erreur 429)
│   │   │   ├── Http/
│   │   │   │   ├── Controllers/
│   │   │   │   │   ├── BienController.php   (IMMO-16, IMMO-19)
│   │   │   │   │   ├── Controller.php   (IMMO-2)
│   │   │   │   │   ├── DescriptionController.php   (IMMO-21)
│   │   │   │   │   ├── MediaController.php   (IMMO-19, IMMO-20)
│   │   │   │   │   └── RechercheBienController.php   (IMMO-17, IMMO-18, IMMO-19)
│   │   │   │   ├── Requests/
│   │   │   │   │   ├── AutourDeMoiRequest.php   (IMMO-18)
│   │   │   │   │   ├── CreerBienRequest.php   (IMMO-16, IMMO-15)
│   │   │   │   │   ├── GenererDescriptionRequest.php   (IMMO-21)
│   │   │   │   │   ├── MessagesBienEnFrancais.php   (IMMO-15, IMMO-16)
│   │   │   │   │   ├── ModifierBienRequest.php   (IMMO-16, IMMO-15)
│   │   │   │   │   ├── OrdonnerMediasRequest.php   (IMMO-19, IMMO-20)
│   │   │   │   │   ├── RechercheBienRequest.php   (IMMO-17, IMMO-15)
│   │   │   │   │   ├── ReglesCaracteristiques.php   (IMMO-15, IMMO-16)
│   │   │   │   │   └── TeleverserMediaRequest.php   (IMMO-19, IMMO-20)
│   │   │   │   └── Resources/
│   │   │   │       ├── BienResource.php   (IMMO-15, IMMO-16, IMMO-18, IMMO-19, IMMO-20)
│   │   │   │       └── MediaResource.php   (IMMO-19, IMMO-19, photos de démo)
│   │   │   ├── Jobs/
│   │   │   │   └── GenererDescriptionBien.php   (IMMO-21 ; 3 essais, 1 appel par seconde, Retry-After)
│   │   │   ├── Listeners/
│   │   │   │   └── .gitkeep   (IMMO-2)
│   │   │   ├── Models/
│   │   │   │   ├── Bien.php   (IMMO-15, IMMO-16, IMMO-19)
│   │   │   │   ├── Caracteristique.php   (IMMO-15, IMMO-16)
│   │   │   │   ├── Localisation.php   (IMMO-15, IMMO-18)
│   │   │   │   └── Media.php   (IMMO-15, IMMO-19, IMMO-20, IMMO-19, photos de démo)
│   │   │   ├── Policies/
│   │   │   │   └── BienPolicy.php   (IMMO-16, IMMO-15)
│   │   │   ├── Providers/
│   │   │   │   ├── AuthJwtServiceProvider.php   (IMMO-16)
│   │   │   │   ├── DescriptionServiceProvider.php   (IMMO-21 ; choix du générateur)
│   │   │   │   └── SanteServiceProvider.php   (IMMO-22 ; /up vérifie aussi la base)
│   │   │   └── Services/
│   │   │       ├── Description/   (IMMO-21)
│   │   │       │   ├── CaracteristiquesConnues.php   (seules données envoyées à l'IA)
│   │   │       │   ├── DescriptionGenerator.php   (interface)
│   │   │       │   ├── FormatFrancais.php   (surface, étage, pluriels, listes)
│   │   │       │   ├── GenerateurGemini.php   (API Interactions de Gemini)
│   │   │       │   ├── GenerateurModele.php   (phrases en PHP, sans réseau ; secours)
│   │   │       │   ├── NettoyageDescription.php   (texte refusé : vide, trop long, lien, @, numéro, moins de 60 ou plus de 120 mots)
│   │   │       │   └── PhrasesModele.php
│   │   │       ├── AutourDeMoiService.php   (IMMO-18)
│   │   │       ├── BienService.php   (IMMO-16, IMMO-19, IMMO-15)
│   │   │       ├── EncodageImageService.php   (IMMO-19, IMMO-20)
│   │   │       ├── FiltreBienService.php   (IMMO-17)
│   │   │       ├── MediaService.php   (IMMO-19, IMMO-20, IMMO-19, photos de démo)
│   │   │       └── VerificationJwtService.php   (IMMO-16, IMMO-8)
│   │   ├── bootstrap/
│   │   │   ├── cache/
│   │   │   │   └── .gitignore   (IMMO-2)
│   │   │   ├── app.php   (IMMO-2, IMMO-15, IMMO-16)
│   │   │   └── providers.php   (IMMO-2, IMMO-16, IMMO-21)
│   │   ├── config/
│   │   │   ├── auth.php   (IMMO-16)
│   │   │   ├── description.php   (IMMO-21)
│   │   │   ├── jwt.php   (IMMO-16, IMMO-8)
│   │   │   └── medias.php   (IMMO-19, IMMO-20, IMMO-19, photos de démo : PHOTOS_LIMIT)
│   │   ├── database/
│   │   │   ├── data/
│   │   │   │   ├── biens_demo_maroc.csv   (IMMO-15 ; 1 800 biens de démonstration, copié tel quel)
│   │   │   │   └── LISEZMOI.md   (IMMO-15 ; colonnes importées et ignorées)
│   │   │   ├── migrations/
│   │   │   │   ├── 2026_12_17_000007_create_biens_table.php   (IMMO-15, IMMO-16)
│   │   │   │   ├── 2026_12_17_000008_create_caracteristiques_table.php   (IMMO-15, IMMO-16)
│   │   │   │   ├── 2026_12_17_000009_create_localisations_table.php   (IMMO-15, IMMO-18)
│   │   │   │   ├── 2026_12_17_000010_create_medias_table.php   (IMMO-15, IMMO-19)
│   │   │   │   ├── 2026_12_17_000011_create_modeles_3d_table.php   (IMMO-15, IMMO-20)
│   │   │   │   ├── 2026_12_19_000012_add_credits_to_modeles_3d_table.php   (IMMO-20)
│   │   │   │   ├── 2026_12_19_000013_add_origine_to_biens_table.php   (IMMO-15)
│   │   │   │   ├── 2026_12_19_000014_add_attributs_demo_to_caracteristiques_table.php   (IMMO-15)
│   │   │   │   ├── 2026_12_19_000015_drop_agence_id_from_biens_table.php   (IMMO-15 ; une seule agence)
│   │   │   │   ├── 2026_12_19_000016_add_credit_to_medias_table.php   (IMMO-19, photos de démo)
│   │   │   │   ├── 2026_12_19_000017_retirer_3d_plan_et_photo_360.php   (retrait de la 3D, du plan 2D et de la photo 360°)
│   │   │   │   ├── 2026_12_19_000018_add_generateur_description_to_biens_table.php   (IMMO-21 ; gemini ou modele)
│   │   │   │   └── 2026_12_19_000019_create_jobs_tables.php   (IMMO-21 ; file d'attente en base)
│   │   │   └── seeders/
│   │   │       ├── data/
│   │   │       │   └── photos/
│   │   │       │       ├── images/   (IMMO-19, photos de démo ; 1 724 JPEG, 92 Mo, hors Git : voir README.md)
│   │   │       │       ├── construire_images.py   (IMMO-19, photos de démo ; reconstruit images/ depuis le Houses Dataset)
│   │   │       │       ├── photos_biens_demo_maroc.csv   (IMMO-19, photos de démo ; 5 672 photos pour 1 649 biens)
│   │   │       │       └── README.md   (IMMO-19, photos de démo ; où récupérer images/, licence, PHOTOS_LIMIT)
│   │   │       ├── BiensDemoMarocSeeder.php   (IMMO-15)
│   │   │       ├── DatabaseSeeder.php   (IMMO-15, IMMO-19)
│   │   │       ├── LigneBienDemo.php   (IMMO-15)
│   │   │       └── PhotosDemoSeeder.php   (IMMO-19, photos de démo ; remplace MediasDemoSeeder, supprimé)
│   │   ├── docker/
│   │   │   ├── apache-biens.conf   (IMMO-22 ; port 8080, limite de 8 Mo)
│   │   │   └── demarrer.sh   (IMMO-22 ; caches et migrations au démarrage)
│   │   ├── php/
│   │   │   ├── opcache.ini   (IMMO-22)
│   │   │   └── uploads.ini   (IMMO-20, IMMO-22)
│   │   ├── public/
│   │   │   ├── .htaccess   (IMMO-2)
│   │   │   └── index.php   (IMMO-2, IMMO-15)
│   │   ├── routes/
│   │   │   └── api.php   (IMMO-2, IMMO-16, IMMO-17, IMMO-18, IMMO-19, IMMO-20)
│   │   ├── storage/
│   │   │   ├── app/
│   │   │   │   ├── private/
│   │   │   │   │   └── .gitignore   (IMMO-2)
│   │   │   │   ├── public/
│   │   │   │   │   └── .gitignore   (IMMO-2)
│   │   │   │   └── .gitignore   (IMMO-2)
│   │   │   ├── framework/
│   │   │   │   ├── cache/
│   │   │   │   │   ├── data/
│   │   │   │   │   │   └── .gitignore   (IMMO-2)
│   │   │   │   │   └── .gitignore   (IMMO-2)
│   │   │   │   ├── sessions/
│   │   │   │   │   └── .gitignore   (IMMO-2)
│   │   │   │   ├── testing/
│   │   │   │   │   └── .gitignore   (IMMO-2)
│   │   │   │   ├── views/
│   │   │   │   │   └── .gitignore   (IMMO-2)
│   │   │   │   └── .gitignore   (IMMO-2)
│   │   │   └── logs/
│   │   │       └── .gitignore   (IMMO-2)
│   │   ├── tests/
│   │   │   ├── Concerns/
│   │   │   │   ├── CreeDesBiens.php   (IMMO-23, IMMO-16, IMMO-17, IMMO-15)
│   │   │   │   └── SimuleGemini.php   (IMMO-21 ; Http::fake, aucun appel réel)
│   │   │   ├── Feature/
│   │   │   │   ├── AgentResponsableTest.php   (IMMO-15, IMMO-23)
│   │   │   │   ├── AttributsBienTest.php   (IMMO-15, IMMO-23)
│   │   │   │   ├── AutourDeMoiTest.php   (IMMO-18, IMMO-19, IMMO-23, IMMO-15)
│   │   │   │   ├── BaseBiensTest.php   (IMMO-15, IMMO-23, IMMO-20)
│   │   │   │   ├── BiensDemoMarocSeederTest.php   (IMMO-15, IMMO-23)
│   │   │   │   ├── BienTest.php   (IMMO-23, IMMO-16, IMMO-15)
│   │   │   │   ├── DescriptionErreursTest.php   (IMMO-21, IMMO-23)
│   │   │   │   ├── DescriptionModeTest.php   (IMMO-21, IMMO-23)
│   │   │   │   ├── DescriptionRouteTest.php   (IMMO-21, IMMO-23)
│   │   │   │   ├── DescriptionTest.php   (IMMO-23, IMMO-21)
│   │   │   │   ├── GenerateurModeleTest.php   (IMMO-21, IMMO-23)
│   │   │   │   ├── LigneBienDemoTest.php   (IMMO-15, IMMO-23)
│   │   │   │   ├── MediaRefusTest.php   (IMMO-19 ; plan, photo 360° et fichier 3D refusés)
│   │   │   │   ├── MediaTest.php   (IMMO-23, IMMO-19, IMMO-20)
│   │   │   │   ├── NettoyageDescriptionTest.php   (IMMO-21, IMMO-23)
│   │   │   │   ├── PhotosDemoSeederTest.php   (IMMO-19, photos de démo, IMMO-23)
│   │   │   │   ├── RechercheBienTest.php   (IMMO-23, IMMO-17, IMMO-18, IMMO-15)
│   │   │   │   └── SanteTest.php   (IMMO-22, IMMO-23)
│   │   │   ├── Fixtures/
│   │   │   │   └── gemini-interaction.json   (IMMO-21 ; vraie réponse de Gemini)
│   │   │   └── TestCase.php   (IMMO-23, IMMO-16, IMMO-21 : Queue::fake)
│   │   ├── .dockerignore   (IMMO-22 ; ni .env, ni vendor, ni photos de démo dans l’image)
│   │   ├── .editorconfig   (IMMO-2)
│   │   ├── .env.docker.example   (IMMO-22, IMMO-47 ; variables du docker-compose, sans secret)
│   │   ├── .env.example   (IMMO-15, IMMO-49, IMMO-16)
│   │   ├── .gitattributes   (IMMO-22 ; scripts .sh en fins de ligne LF)
│   │   ├── .gitignore   (IMMO-2, IMMO-20, IMMO-19, photos de démo, IMMO-22)
│   │   ├── artisan   (IMMO-2, IMMO-15)
│   │   ├── composer.json   (IMMO-2, IMMO-15, IMMO-16, IMMO-19)
│   │   ├── composer.lock   (IMMO-2, IMMO-15, IMMO-16, IMMO-19)
│   │   ├── docker-compose.yml   (IMMO-22, IMMO-47 ; app, queue, biens_db)
│   │   ├── Dockerfile   (IMMO-22)
│   │   ├── phpunit.xml   (IMMO-15, IMMO-23, IMMO-20)
│   │   └── README.md   (IMMO-22, IMMO-47 ; lancement Docker et import des photos)
│   ├── notifications/
│   │   ├── app/
│   │   │   ├── Console/
│   │   │   │   └── Commands/
│   │   │   │       └── EcouterRabbitmqCommand.php   (IMMO-41)
│   │   │   ├── Events/
│   │   │   │   ├── EmailEnvoye.php   (IMMO-42)
│   │   │   │   └── RappelEnvoye.php   (IMMO-43)
│   │   │   ├── Http/
│   │   │   │   ├── Controllers/
│   │   │   │   │   ├── Controller.php   (IMMO-5)
│   │   │   │   │   └── SanteController.php   (IMMO-45, IMMO-51)
│   │   │   │   └── Requests/
│   │   │   │       └── .gitkeep   (IMMO-5)
│   │   │   ├── Jobs/
│   │   │   │   └── EnvoyerRappelVisiteJob.php   (IMMO-43)
│   │   │   ├── Listeners/
│   │   │   │   ├── EnvoyerEmailContrat.php   (IMMO-41, IMMO-42)
│   │   │   │   ├── EnvoyerEmailPaiement.php   (IMMO-41, IMMO-42)
│   │   │   │   ├── EnvoyerEmailVerification.php   (IMMO-41, IMMO-42)
│   │   │   │   └── EnvoyerEmailVisite.php   (IMMO-41, IMMO-42)
│   │   │   ├── Models/
│   │   │   │   ├── ModeleMessage.php   (IMMO-42)
│   │   │   │   ├── Notification.php   (IMMO-42)
│   │   │   │   └── Rappel.php   (IMMO-43)
│   │   │   ├── Policies/
│   │   │   │   └── .gitkeep   (IMMO-5)
│   │   │   └── Services/
│   │   │       ├── CalendrierIcsService.php   (IMMO-44)
│   │   │       ├── EmailService.php   (IMMO-42)
│   │   │       └── RappelVisiteService.php   (IMMO-43)
│   │   ├── database/
│   │   │   └── migrations/
│   │   │       ├── 2026_12_17_000023_create_modeles_messages_table.php   (IMMO-40, IMMO-42)
│   │   │       ├── 2026_12_17_000024_create_notifications_table.php   (IMMO-40, IMMO-42)
│   │   │       └── 2026_12_17_000025_create_rappels_table.php   (IMMO-40, IMMO-43)
│   │   ├── routes/
│   │   │   └── api.php   (IMMO-5)
│   │   ├── tests/
│   │   │   ├── Feature/
│   │   │   │   ├── CalendrierIcsTest.php   (IMMO-46, IMMO-44)
│   │   │   │   ├── EmailTest.php   (IMMO-46, IMMO-41, IMMO-42)
│   │   │   │   ├── RappelVisiteTest.php   (IMMO-46, IMMO-43)
│   │   │   │   └── SanteTest.php   (IMMO-46, IMMO-45)
│   │   │   └── TestCase.php   (IMMO-46)
│   │   ├── .env.example   (IMMO-40, IMMO-49)
│   │   ├── composer.json   (IMMO-5)
│   │   └── Dockerfile   (IMMO-45)
│   ├── paiements/
│   │   ├── app/
│   │   │   ├── Events/
│   │   │   │   ├── ContratSigne.php   (IMMO-36, IMMO-41)
│   │   │   │   ├── FactureEmise.php   (IMMO-37, IMMO-41)
│   │   │   │   ├── MoyenPaiementEnregistre.php   (IMMO-33)
│   │   │   │   ├── PaiementEchoue.php   (IMMO-34, IMMO-35, IMMO-41)
│   │   │   │   └── PaiementReussi.php   (IMMO-34, IMMO-35, IMMO-41)
│   │   │   ├── Http/
│   │   │   │   ├── Controllers/
│   │   │   │   │   ├── ContratController.php   (IMMO-36)
│   │   │   │   │   ├── Controller.php   (IMMO-4)
│   │   │   │   │   ├── FactureController.php   (IMMO-37)
│   │   │   │   │   ├── LocationController.php   (IMMO-34, IMMO-35)
│   │   │   │   │   ├── MoyenPaiementController.php   (IMMO-33)
│   │   │   │   │   └── WebhookPayzoneController.php   (IMMO-33, IMMO-34, IMMO-35)
│   │   │   │   └── Requests/
│   │   │   │       ├── CreerContratRequest.php   (IMMO-36)
│   │   │   │       ├── CreerLocationRequest.php   (IMMO-34, IMMO-35)
│   │   │   │       ├── EnregistrerMoyenPaiementRequest.php   (IMMO-33)
│   │   │   │       └── WebhookPayzoneRequest.php   (IMMO-33, IMMO-34, IMMO-35)
│   │   │   ├── Jobs/
│   │   │   │   └── PreleverEcheanceJob.php   (IMMO-35)
│   │   │   ├── Listeners/
│   │   │   │   └── .gitkeep   (IMMO-4)
│   │   │   ├── Models/
│   │   │   │   ├── Contrat.php   (IMMO-36)
│   │   │   │   ├── Echeance.php   (IMMO-35)
│   │   │   │   ├── Facture.php   (IMMO-37)
│   │   │   │   ├── Location.php   (IMMO-34, IMMO-35)
│   │   │   │   ├── MoyenPaiement.php   (IMMO-33)
│   │   │   │   └── Transaction.php   (IMMO-34, IMMO-35)
│   │   │   ├── Policies/
│   │   │   │   └── .gitkeep   (IMMO-4)
│   │   │   └── Services/
│   │   │       ├── DocuSealService.php   (IMMO-36)
│   │   │       ├── FacturePdfService.php   (IMMO-37)
│   │   │       ├── PayzoneService.php   (IMMO-33)
│   │   │       ├── PrelevementCourtService.php   (IMMO-34)
│   │   │       └── PrelevementMensuelService.php   (IMMO-35)
│   │   ├── database/
│   │   │   └── migrations/
│   │   │       ├── 2026_12_17_000017_create_moyens_paiement_table.php   (IMMO-32, IMMO-33)
│   │   │       ├── 2026_12_17_000018_create_locations_table.php   (IMMO-32, IMMO-34, IMMO-35)
│   │   │       ├── 2026_12_17_000019_create_echeances_table.php   (IMMO-32, IMMO-35)
│   │   │       ├── 2026_12_17_000020_create_transactions_table.php   (IMMO-32, IMMO-34, IMMO-35)
│   │   │       ├── 2026_12_17_000021_create_contrats_table.php   (IMMO-32, IMMO-36)
│   │   │       └── 2026_12_17_000022_create_factures_table.php   (IMMO-32, IMMO-37)
│   │   ├── routes/
│   │   │   └── api.php   (IMMO-4)
│   │   ├── tests/
│   │   │   ├── Feature/
│   │   │   │   ├── ContratTest.php   (IMMO-39, IMMO-36)
│   │   │   │   ├── FactureTest.php   (IMMO-39, IMMO-37)
│   │   │   │   ├── LocationTest.php   (IMMO-39, IMMO-34, IMMO-35)
│   │   │   │   ├── MoyenPaiementTest.php   (IMMO-39, IMMO-33)
│   │   │   │   ├── PreleverEcheanceTest.php   (IMMO-39, IMMO-35)
│   │   │   │   └── WebhookPayzoneTest.php   (IMMO-39, IMMO-33, IMMO-34, IMMO-35)
│   │   │   └── TestCase.php   (IMMO-39)
│   │   ├── .env.example   (IMMO-32, IMMO-49)
│   │   ├── composer.json   (IMMO-4)
│   │   └── Dockerfile   (IMMO-38)
│   └── visites/
│       ├── app/
│       │   ├── Events/
│       │   │   ├── AvisPublie.php   (IMMO-29)
│       │   │   ├── VisiteAnnulee.php   (IMMO-26, IMMO-41)
│       │   │   ├── VisiteConfirmee.php   (IMMO-26, IMMO-41, IMMO-43)
│       │   │   ├── VisiteReportee.php   (IMMO-26, IMMO-41)
│       │   │   └── VisiteReservee.php   (IMMO-26, IMMO-41)
│       │   ├── Http/
│       │   │   ├── Controllers/
│       │   │   │   ├── AvisController.php   (IMMO-29)
│       │   │   │   ├── BonVisiteController.php   (IMMO-28)
│       │   │   │   ├── Controller.php   (IMMO-3)
│       │   │   │   ├── CreneauController.php   (IMMO-25)
│       │   │   │   └── VisiteController.php   (IMMO-26, IMMO-27)
│       │   │   └── Requests/
│       │   │       ├── AnnulerVisiteRequest.php   (IMMO-26)
│       │   │       ├── CalendrierVisitesRequest.php   (IMMO-27)
│       │   │       ├── CreerAvisRequest.php   (IMMO-29)
│       │   │       ├── CreerCreneauRequest.php   (IMMO-25)
│       │   │       ├── ModifierCreneauRequest.php   (IMMO-25)
│       │   │       ├── ReporterVisiteRequest.php   (IMMO-26)
│       │   │       └── ReserverVisiteRequest.php   (IMMO-26)
│       │   ├── Jobs/
│       │   │   └── .gitkeep   (IMMO-3)
│       │   ├── Listeners/
│       │   │   └── .gitkeep   (IMMO-3)
│       │   ├── Models/
│       │   │   ├── Avis.php   (IMMO-29)
│       │   │   ├── BonVisite.php   (IMMO-28)
│       │   │   ├── Creneau.php   (IMMO-25)
│       │   │   ├── HistoriqueVisite.php   (IMMO-26)
│       │   │   └── Visite.php   (IMMO-26)
│       │   ├── Policies/
│       │   │   └── VisitePolicy.php   (IMMO-26)
│       │   └── Services/
│       │       ├── BonVisitePdfService.php   (IMMO-28)
│       │       └── ReservationVisiteService.php   (IMMO-26, IMMO-27)
│       ├── database/
│       │   └── migrations/
│       │       ├── 2026_12_17_000012_create_creneaux_table.php   (IMMO-24, IMMO-25)
│       │       ├── 2026_12_17_000013_create_visites_table.php   (IMMO-24, IMMO-26)
│       │       ├── 2026_12_17_000014_create_historiques_visites_table.php   (IMMO-24, IMMO-26)
│       │       ├── 2026_12_17_000015_create_avis_table.php   (IMMO-24, IMMO-29)
│       │       └── 2026_12_17_000016_create_bons_visite_table.php   (IMMO-24, IMMO-28)
│       ├── routes/
│       │   └── api.php   (IMMO-3)
│       ├── tests/
│       │   ├── Feature/
│       │   │   ├── AvisTest.php   (IMMO-31, IMMO-29)
│       │   │   ├── BonVisiteTest.php   (IMMO-31, IMMO-28)
│       │   │   ├── CreneauTest.php   (IMMO-31, IMMO-25)
│       │   │   └── VisiteTest.php   (IMMO-31, IMMO-26, IMMO-27)
│       │   └── TestCase.php   (IMMO-31)
│       ├── .env.example   (IMMO-24, IMMO-49)
│       ├── composer.json   (IMMO-3)
│       └── Dockerfile   (IMMO-30)
├── .env.example   (IMMO-49)
├── docker-compose.microservices.yml   (IMMO-47, IMMO-48, IMMO-49, IMMO-51)
├── gitcmd.md
└── STRUCTURE.md   (IMMO-1, IMMO-2, IMMO-3, IMMO-4, IMMO-5, IMMO-6)
```

## 2. Je veux modifier X → j'ouvre ces fichiers

Ordre de lecture : page React → appel API → route → controller → service → model → migration → test.
Les chemins backend sont relatifs à `services/<service>/` (dossiers standard ci-dessus) ; les pages et composants sont dans `frontend/src/features/<service>/`. Migrations : `database/migrations/*_<nom>_table.php`.

| Fonctionnalité | Ticket | Service | Page React | Appel API | Route | Controller (+ Request) | Service | Model | Migration | Test |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Inscription | IMMO-8 | auth | InscriptionPage.jsx | authApi.js | routes/api.php | InscriptionController + InscriptionRequest | JwtService | Utilisateur, Client | create_utilisateurs, create_clients | InscriptionTest |
| Connexion / déconnexion | IMMO-8 | auth | ConnexionPage.jsx | authApi.js | routes/api.php | ConnexionController + ConnexionRequest | JwtService | Utilisateur | create_utilisateurs | ConnexionTest |
| Connexion Google | IMMO-9 | auth | ConnexionPage.jsx | authApi.js | routes/api.php | GoogleController | JwtService | CompteSocial, Utilisateur | create_comptes_sociaux | GoogleTest |
| Vérification email | IMMO-10 | auth → notifications | — (lien dans l’email) | — | routes/api.php | InscriptionController (émet UtilisateurInscrit) | EmailService (notifications, via EnvoyerEmailVerification) | Utilisateur | create_utilisateurs | InscriptionTest, EmailTest |
| Mot de passe oublié | IMMO-10 | auth | MotDePasseOubliePage.jsx | authApi.js | routes/api.php | MotDePasseController + MotDePasseOublieRequest, ReinitialiserMotDePasseRequest | — | JetonReinitialisation | create_jetons_reinitialisation | MotDePasseTest |
| Profil | IMMO-10 | auth | ProfilPage.jsx | authApi.js | routes/api.php | ProfilController + ModifierProfilRequest | — | Utilisateur, Client | create_clients | ProfilTest |
| CIN et date de naissance chiffrés | IMMO-12 | auth | ProfilPage.jsx | authApi.js | routes/api.php | ProfilController + ModifierProfilRequest | ChiffrementCinService | Client | create_clients | ChiffrementCinTest |
| Agences (super admin) | IMMO-11 | auth | — (pas de page prévue) | authApi.js | routes/api.php | AgenceController + CreerAgenceRequest, ModifierAgenceRequest | — | Agence | create_agences | AgenceTest |
| Agents d’une agence | IMMO-11 | auth | — (pas de page prévue) | authApi.js | routes/api.php | AgentController + CreerAgentRequest, ModifierAgentRequest | — | Agent, Utilisateur | create_agents | AgentTest |
| Biens de démonstration (1 800, CSV ; sans agent responsable, relançable sans doublon) | IMMO-15 | biens | — | — | — | — (DatabaseSeeder → BiensDemoMarocSeeder + LigneBienDemo ; fichier database/data/biens_demo_maroc.csv, colonnes dans LISEZMOI.md) | — | Bien, Caracteristique, Localisation | add_origine_to_biens, add_attributs_demo_to_caracteristiques, drop_agence_id_from_biens | LigneBienDemoTest, BiensDemoMarocSeederTest |
| Ajouter un bien (mêmes attributs que le CSV ; agent responsable : l’agent connecté, ou celui choisi par l’admin) | IMMO-15 | biens | NouveauBienPage.jsx (/biens/nouveau, lien « Ajouter un bien » de Navbar.jsx) : SectionAnnonce, SectionCaracteristiques, SectionLocalisation (ChoixPosition), ChampSaisie ; formulaireBien.js, agentsDemo.js (provisoire, IMMO-11), shared/utils/roles.js | biensApi.js (creerBien) | routes/api.php (POST/PATCH /api/biens) | BienController + CreerBienRequest, ModifierBienRequest (règles partagées : ReglesCaracteristiques ; messages : MessagesBienEnFrancais) | BienService (agentResponsable, référence AG-00001, source agence) | Bien, Caracteristique | add_origine_to_biens, add_attributs_demo_to_caracteristiques, drop_agence_id_from_biens | AttributsBienTest, AgentResponsableTest |
| Annonces (CRUD) | IMMO-16 | biens | ListeBiensPage.jsx, DetailBienPage.jsx | biensApi.js | routes/api.php | BienController + CreerBienRequest, ModifierBienRequest (droits : BienPolicy ; JSON : BienResource) | BienService | Bien, Caracteristique, Localisation | create_biens, create_caracteristiques, create_localisations | BienTest |
| Mise en page de la liste et de la fiche (sans ticket) | — | biens | ListeBiensPage.jsx (filtres en haut, ResultatsBiens à gauche, carte à droite ; bouton Liste / Carte sur écran étroit, useEcranLarge.js), DetailBienPage.jsx (EnteteBien, GaleriePhotos, ResumeBien à droite, InfosBien, LocalisationBien) ; largeur commune : --largeur dans shared/styles/tokens.css | biensApi.js | — | — | — | — | — | — |
| Vérification du JWT dans biens | IMMO-16 (émis par IMMO-8) | biens | — | — | routes/api.php (middleware auth:jwt) | — (AuthJwtServiceProvider, config/jwt.php, config/auth.php) | VerificationJwtService | UtilisateurJwt (app/Auth, pas de table) | — | BienTest |
| Filtres de recherche (prix : une seule transaction, IMMO-15) | IMMO-17 | biens | ListeBiensPage.jsx + FiltresBiens.jsx (ChampFiltre.jsx, champsFiltres.js), CarteAnnonce.jsx | biensApi.js | routes/api.php (GET /api/biens/recherche) | RechercheBienController + RechercheBienRequest (JSON : BienResource) | FiltreBienService | Bien, Caracteristique, Localisation | create_biens, create_caracteristiques, create_localisations | RechercheBienTest |
| Carte / autour de moi | IMMO-18 | biens | ListeBiensPage.jsx + CarteInteractive.jsx | biensApi.js | routes/api.php (GET /api/biens/autour-de-moi, GET /api/biens/carte) | RechercheBienController + AutourDeMoiRequest, RechercheBienRequest (JSON : BienResource avec distance_km) | AutourDeMoiService, FiltreBienService | Bien, Localisation | create_localisations (index spatial sur position) | AutourDeMoiTest |
| Galerie photos | IMMO-19 | biens | DetailBienPage.jsx + GaleriePhotos.jsx, GestionMedias.jsx ; photo principale : CarteAnnonce.jsx, CarteInteractive.jsx ; sans photo ou image cassée : shared/components/Photo.jsx → Visuel.jsx | biensApi.js | routes/api.php | MediaController + TeleverserMediaRequest, OrdonnerMediasRequest (JSON : MediaResource, BienResource) | MediaService | Media, Bien (photoPrincipale) | create_medias, add_credit_to_medias, retirer_3d_plan_et_photo_360 | MediaTest, MediaRefusTest |
| Photos de démonstration (5 672 photos, 1 649 biens ; terrains et bureau sans photo) | IMMO-19 | biens | GaleriePhotos.jsx, CarteAnnonce.jsx, CarteInteractive.jsx | biensApi.js | — | — (DatabaseSeeder → PhotosDemoSeeder ; database/seeders/data/photos/, images/ hors Git : README.md ; PHOTOS_LIMIT dans .env) | MediaService | Media (credit) | add_credit_to_medias | PhotosDemoSeederTest |
| Description automatique (Gemini, ou modèle de phrases) | IMMO-21 | biens | NouveauBienPage.jsx (SectionAnnonce → ChoixDescription) ; DetailBienPage.jsx → DescriptionBien.jsx, RedactionDescription.jsx | biensApi.js (genererDescription, ecrireDescription) | routes/api.php (POST /api/biens/{id}/description/generer, throttle 10/min) | DescriptionController + GenererDescriptionRequest ; CreerBienRequest, ModifierBienRequest (mode_description) | BienService → job GenererDescriptionBien → DescriptionGenerator (GenerateurGemini ou GenerateurModele, choisi par DescriptionServiceProvider) ; commande biens:generer-descriptions | Bien | add_origine_to_biens, add_generateur_description_to_biens, create_jobs_tables | DescriptionTest, DescriptionErreursTest, DescriptionModeTest, DescriptionRouteTest, GenerateurModeleTest, NettoyageDescriptionTest |
| Créneaux des agents | IMMO-25 | visites | CalendrierAgencePage.jsx + ChoixCreneau.jsx | visitesApi.js | routes/api.php | CreneauController + CreerCreneauRequest, ModifierCreneauRequest | — | Creneau | create_creneaux | CreneauTest |
| Réserver / confirmer / annuler / reporter | IMMO-26 | visites | MesVisitesPage.jsx + ChoixCreneau.jsx | visitesApi.js | routes/api.php | VisiteController + ReserverVisiteRequest, ReporterVisiteRequest, AnnulerVisiteRequest (droits : VisitePolicy) | ReservationVisiteService | Visite, HistoriqueVisite | create_visites, create_historiques_visites | VisiteTest |
| Calendrier de l’agence | IMMO-27 | visites | CalendrierAgencePage.jsx | visitesApi.js | routes/api.php | VisiteController + CalendrierVisitesRequest | ReservationVisiteService | Visite | create_visites | VisiteTest |
| Bon de visite PDF | IMMO-28 | visites | MesVisitesPage.jsx | visitesApi.js | routes/api.php | BonVisiteController | BonVisitePdfService | BonVisite | create_bons_visite | BonVisiteTest |
| Avis après visite | IMMO-29 | visites | MesVisitesPage.jsx + FormulaireAvis.jsx | visitesApi.js | routes/api.php | AvisController + CreerAvisRequest | — | Avis | create_avis | AvisTest |
| Enregistrer la carte | IMMO-33 | paiements | MesLocationsPage.jsx + EnregistrerCarte.jsx | paiementsApi.js | routes/api.php | MoyenPaiementController + EnregistrerMoyenPaiementRequest | PayzoneService | MoyenPaiement | create_moyens_paiement | MoyenPaiementTest |
| Location courte (checkout) | IMMO-34 | paiements | MesLocationsPage.jsx | paiementsApi.js | routes/api.php | LocationController + CreerLocationRequest ; WebhookPayzoneController + WebhookPayzoneRequest | PrelevementCourtService, PayzoneService | Location, Transaction | create_locations, create_transactions | LocationTest, WebhookPayzoneTest |
| Location longue (mensuel) | IMMO-35 | paiements | MesLocationsPage.jsx | paiementsApi.js | routes/api.php | LocationController + CreerLocationRequest (job : PreleverEcheanceJob) | PrelevementMensuelService | Echeance, Transaction | create_echeances, create_transactions | PreleverEcheanceTest |
| Contrat et signature | IMMO-36 | paiements | MesLocationsPage.jsx + SignatureContrat.jsx | paiementsApi.js | routes/api.php | ContratController + CreerContratRequest | DocuSealService | Contrat | create_contrats | ContratTest |
| Factures PDF | IMMO-37 | paiements | MesFacturesPage.jsx | paiementsApi.js | routes/api.php | FactureController | FacturePdfService | Facture | create_factures | FactureTest |
| Emails automatiques | IMMO-41, IMMO-42 | notifications | — | — | — | — (EcouterRabbitmqCommand → Listeners/EnvoyerEmail*) | EmailService | ModeleMessage, Notification | create_modeles_messages, create_notifications | EmailTest |
| Rappel 24h avant la visite | IMMO-43 | notifications | — | — | — | — (EnvoyerRappelVisiteJob) | RappelVisiteService | Rappel | create_rappels | RappelVisiteTest |
| Ajout à Google Calendar | IMMO-44 | notifications | — (fichier .ics joint à l’email) | — | — | — | CalendrierIcsService | — | — | CalendrierIcsTest |
| Santé du service | IMMO-45 | notifications | — | — | routes/api.php | SanteController | — | — | — | SanteTest |
| Santé du service (healthcheck Docker) | IMMO-22 | biens | — | — | bootstrap/app.php (GET /up) | — (SanteServiceProvider : vérifie la base) | — | — | — | SanteTest |

## 3. J'ai un bug sur X → je regarde d'abord ici, puis ici

Logs applicatifs Laravel d'un service : `docker compose -f docker-compose.microservices.yml exec <service> tail -f storage/logs/laravel.log`

| Symptôme | D'abord | Puis | Logs du service |
| --- | --- | --- | --- |
| Liste des biens vide ou « Network Error » avec `npm run dev` | frontend/vite.config.js (proxy /api) et frontend/.env.local (API_BIENS_URL) | frontend/src/shared/api/axios.js | terminal de `npm run dev` (lignes « http proxy error ») |
| Connexion refusée / erreur 401 | auth : ConnexionController | JwtService, ConnexionRequest, Utilisateur | `docker compose -f docker-compose.microservices.yml logs -f auth` |
| Connexion Google en échec | auth : GoogleController | CompteSocial, variables GOOGLE_* du .env | `docker compose -f docker-compose.microservices.yml logs -f auth` |
| Email de vérification ou de mot de passe non reçu | notifications : Listeners/EnvoyerEmailVerification | auth : Events/UtilisateurInscrit, puis EmailService | `docker compose -f docker-compose.microservices.yml logs -f notifications rabbitmq` |
| CIN illisible ou mal enregistré | auth : ChiffrementCinService | ModifierProfilRequest, Client, CIN_CLE_CHIFFREMENT | `docker compose -f docker-compose.microservices.yml logs -f auth` |
| 401 sur toutes les routes protégées de biens | biens : Services/VerificationJwtService (log « Jeton JWT refusé » + raison) | AUTH_JWT_PUBLIC_KEY du .env de biens, claims sub / role / agence_id / exp du jeton | `docker compose -f docker-compose.microservices.yml logs -f biens` |
| 403 en modifiant ou supprimant un bien | biens : Policies/BienPolicy (agent ou admin de l’agence ? une seule agence : pas de colonne agence_id) | Auth/UtilisateurJwt::estMembreDAgence (rôle agent ou admin_agence + claim agence_id du jeton) | `docker compose -f docker-compose.microservices.yml logs -f biens` |
| Erreur 403 sur une action agence | auth : AgenceController / AgentController | Utilisateur (rôle), puis la Policy du service appelé | `docker compose -f docker-compose.microservices.yml logs -f auth` |
| Annonce non enregistrée | biens : CreerBienRequest / ModifierBienRequest | BienController, BienPolicy | `docker compose -f docker-compose.microservices.yml logs -f biens` |
| Les filtres ne renvoient rien | biens : FiltreBienService | RechercheBienRequest, features/biens/components/FiltresBiens.jsx | `docker compose -f docker-compose.microservices.yml logs -f biens` |
| Carte vide / « autour de moi » faux | features/biens/components/CarteInteractive.jsx | biens : AutourDeMoiService, Localisation | `docker compose -f docker-compose.microservices.yml logs -f biens` |
| Photos absentes | features/biens/components/GaleriePhotos.jsx | biens : MediaController, Media | `docker compose -f docker-compose.microservices.yml logs -f biens` |
| Description restée « en cours », ou rédigée par le modèle au lieu de Gemini | biens : GenererDescriptionBien (log « l’IA a échoué (raison), modèle de phrases utilisé »), GenerateurGemini | DESCRIPTION_PROVIDER et GEMINI_API_KEY dans .env, `php artisan queue:work` lancé ?, table failed_jobs | `docker compose -f docker-compose.microservices.yml logs -f biens` |
| Impossible de réserver une visite | visites : ReserverVisiteRequest | ReservationVisiteService, VisitePolicy, Creneau | `docker compose -f docker-compose.microservices.yml logs -f visites` |
| Calendrier agence incomplet | features/visites/pages/CalendrierAgencePage.jsx | visites : VisiteController, CalendrierVisitesRequest | `docker compose -f docker-compose.microservices.yml logs -f visites` |
| Bon de visite PDF vide | visites : BonVisitePdfService | BonVisiteController, BonVisite | `docker compose -f docker-compose.microservices.yml logs -f visites` |
| Email de visite non reçu | notifications : Listeners/EnvoyerEmailVisite | visites : Events/Visite*, puis EmailService | `docker compose -f docker-compose.microservices.yml logs -f notifications rabbitmq` |
| Rappel 24h non envoyé | notifications : Jobs/EnvoyerRappelVisiteJob | RappelVisiteService, Rappel | `docker compose -f docker-compose.microservices.yml logs -f notifications` |
| Fichier .ics incorrect | notifications : CalendrierIcsService | EnvoyerEmailVisite | `docker compose -f docker-compose.microservices.yml logs -f notifications` |
| Carte bancaire refusée | paiements : PayzoneService | MoyenPaiementController, EnregistrerMoyenPaiementRequest | `docker compose -f docker-compose.microservices.yml logs -f paiements` |
| Paiement non confirmé | paiements : WebhookPayzoneController | WebhookPayzoneRequest, Transaction | `docker compose -f docker-compose.microservices.yml logs -f paiements` |
| Prélèvement mensuel manquant | paiements : Jobs/PreleverEcheanceJob | PrelevementMensuelService, Echeance | `docker compose -f docker-compose.microservices.yml logs -f paiements` |
| Contrat jamais signé | paiements : DocuSealService | ContratController, Contrat | `docker compose -f docker-compose.microservices.yml logs -f paiements` |
| Facture PDF incorrecte | paiements : FacturePdfService | FactureController, Facture | `docker compose -f docker-compose.microservices.yml logs -f paiements` |
| 404 ou 502 sur /api/<service> | infra/traefik/traefik.yml | labels traefik du service dans docker-compose.microservices.yml | `docker compose -f docker-compose.microservices.yml logs -f traefik` |
| Événement émis mais jamais reçu | infra/rabbitmq/rabbitmq.conf | notifications : Console/Commands/EcouterRabbitmqCommand | `docker compose -f docker-compose.microservices.yml logs -f rabbitmq notifications` |
| Photo refusée à l’envoi, ou qui ne s’affiche pas | biens : TeleverserMediaRequest (format, 5 Mo, 25 Mpx), MediaService (limite par bien, ré-encodage) | config/medias.php, routes/api.php (GET /fichiers/…), storage/app/public/biens/<id>/ | `docker compose -f docker-compose.microservices.yml logs -f biens` |
| Migration de biens_db en échec | services/biens/database/migrations/ (fichier signalé par artisan) | infra/mysql/creer-bases.sql, services/biens/.env (DB_*) | `docker compose -f docker-compose.microservices.yml logs -f biens mysql` |
| Les tests biens touchent la base de dev | services/biens/phpunit.xml (DB_DATABASE=biens_test en force + <server>) | tests/Feature/BaseBiensTest (test garde-fou) | `docker compose -f docker-compose.microservices.yml logs -f biens` |
| Base de données injoignable | services/<nom>/.env (DB_*) | infra/mysql/creer-bases.sql, .env (MYSQL_ROOT_PASSWORD) | `docker compose -f docker-compose.microservices.yml logs -f mysql` |
| Métriques absentes dans Grafana | infra/prometheus/prometheus.yml | infra/grafana/provisioning/datasources/prometheus.yml | `docker compose -f docker-compose.microservices.yml logs -f prometheus grafana` |

## 4. Correspondance ticket Jira ↔ fichiers

### IMMO-1 — Service auth : utilisateurs, rôles, agences

- `services/auth/composer.json`
- `services/auth/routes/api.php`
- `services/auth/app/Http/Controllers/Controller.php`
- `services/auth/app/Policies/.gitkeep`
- `services/auth/app/Listeners/.gitkeep`
- `services/auth/app/Jobs/.gitkeep`
- `frontend/src/features/auth/components/.gitkeep`
- `STRUCTURE.md`

### IMMO-2 — Service biens : annonces, recherche, 3D

- `services/biens/composer.json`
- `services/biens/routes/api.php`
- `services/biens/app/Http/Controllers/Controller.php`
- `services/biens/app/Listeners/.gitkeep`
- `STRUCTURE.md`
- `services/biens/artisan`
- `services/biens/.gitignore`
- `services/biens/.editorconfig`
- `services/biens/composer.lock`
- `services/biens/bootstrap/app.php`
- `services/biens/bootstrap/providers.php`
- `services/biens/bootstrap/cache/.gitignore`
- `services/biens/public/index.php`
- `services/biens/public/.htaccess`
- `services/biens/storage/app/.gitignore`
- `services/biens/storage/app/private/.gitignore`
- `services/biens/storage/app/public/.gitignore`
- `services/biens/storage/framework/.gitignore`
- `services/biens/storage/framework/cache/.gitignore`
- `services/biens/storage/framework/cache/data/.gitignore`
- `services/biens/storage/framework/sessions/.gitignore`
- `services/biens/storage/framework/testing/.gitignore`
- `services/biens/storage/framework/views/.gitignore`
- `services/biens/storage/logs/.gitignore`

### IMMO-3 — Service visites : créneaux, rendez-vous, avis

- `services/visites/composer.json`
- `services/visites/routes/api.php`
- `services/visites/app/Http/Controllers/Controller.php`
- `services/visites/app/Listeners/.gitkeep`
- `services/visites/app/Jobs/.gitkeep`
- `STRUCTURE.md`

### IMMO-4 — Service paiements : locations, contrats, prélèvements

- `services/paiements/composer.json`
- `services/paiements/routes/api.php`
- `services/paiements/app/Http/Controllers/Controller.php`
- `services/paiements/app/Policies/.gitkeep`
- `services/paiements/app/Listeners/.gitkeep`
- `STRUCTURE.md`

### IMMO-5 — Service notifications : emails et rappels

- `services/notifications/composer.json`
- `services/notifications/routes/api.php`
- `services/notifications/app/Http/Controllers/Controller.php`
- `services/notifications/app/Http/Requests/.gitkeep`
- `services/notifications/app/Policies/.gitkeep`
- `STRUCTURE.md`

### IMMO-6 — Infrastructure commune : Docker Compose, Gateway, CI, supervision

- `STRUCTURE.md`

### IMMO-7 — [auth] Créer la base auth_db

- `services/auth/.env.example`
- `services/auth/database/migrations/2026_12_17_000001_create_utilisateurs_table.php`
- `services/auth/database/migrations/2026_12_17_000002_create_agences_table.php`
- `services/auth/database/migrations/2026_12_17_000003_create_clients_table.php`
- `services/auth/database/migrations/2026_12_17_000004_create_agents_table.php`
- `services/auth/database/migrations/2026_12_17_000005_create_comptes_sociaux_table.php`
- `services/auth/database/migrations/2026_12_17_000006_create_jetons_reinitialisation_table.php`
- `infra/mysql/creer-bases.sql`

### IMMO-8 — [auth] Inscription, connexion et déconnexion avec JWT

- `services/auth/app/Http/Controllers/ConnexionController.php`
- `services/auth/app/Http/Controllers/InscriptionController.php`
- `services/auth/app/Http/Requests/ConnexionRequest.php`
- `services/auth/app/Http/Requests/InscriptionRequest.php`
- `services/auth/app/Services/JwtService.php`
- `services/auth/app/Models/Utilisateur.php`
- `services/auth/app/Models/Client.php`
- `services/auth/app/Events/UtilisateurInscrit.php`
- `services/auth/database/migrations/2026_12_17_000001_create_utilisateurs_table.php`
- `services/auth/database/migrations/2026_12_17_000003_create_clients_table.php`
- `services/auth/tests/Feature/ConnexionTest.php`
- `services/auth/tests/Feature/InscriptionTest.php`
- `frontend/src/features/auth/pages/ConnexionPage.jsx`
- `frontend/src/features/auth/pages/InscriptionPage.jsx`
- `frontend/src/features/auth/api/authApi.js`
- `services/biens/config/jwt.php`
- `services/biens/app/Services/VerificationJwtService.php`

### IMMO-9 — [auth] Connexion avec Google

- `services/auth/app/Http/Controllers/GoogleController.php`
- `services/auth/app/Models/CompteSocial.php`
- `services/auth/database/migrations/2026_12_17_000005_create_comptes_sociaux_table.php`
- `services/auth/tests/Feature/GoogleTest.php`
- `frontend/src/features/auth/pages/ConnexionPage.jsx`
- `frontend/src/features/auth/api/authApi.js`

### IMMO-10 — [auth] Vérification email, mot de passe oublié, profil

- `services/auth/app/Http/Controllers/InscriptionController.php`
- `services/auth/app/Http/Controllers/MotDePasseController.php`
- `services/auth/app/Http/Controllers/ProfilController.php`
- `services/auth/app/Http/Requests/MotDePasseOublieRequest.php`
- `services/auth/app/Http/Requests/ReinitialiserMotDePasseRequest.php`
- `services/auth/app/Http/Requests/ModifierProfilRequest.php`
- `services/auth/app/Models/JetonReinitialisation.php`
- `services/auth/app/Events/ReinitialisationMotDePasseDemandee.php`
- `services/auth/database/migrations/2026_12_17_000006_create_jetons_reinitialisation_table.php`
- `services/auth/tests/Feature/InscriptionTest.php`
- `services/auth/tests/Feature/MotDePasseTest.php`
- `services/auth/tests/Feature/ProfilTest.php`
- `frontend/src/features/auth/pages/MotDePasseOubliePage.jsx`
- `frontend/src/features/auth/pages/ProfilPage.jsx`
- `frontend/src/features/auth/api/authApi.js`

### IMMO-11 — [auth] Rôles, agences, agents et super admin

- `services/auth/app/Http/Controllers/AgenceController.php`
- `services/auth/app/Http/Controllers/AgentController.php`
- `services/auth/app/Http/Requests/CreerAgenceRequest.php`
- `services/auth/app/Http/Requests/ModifierAgenceRequest.php`
- `services/auth/app/Http/Requests/CreerAgentRequest.php`
- `services/auth/app/Http/Requests/ModifierAgentRequest.php`
- `services/auth/app/Models/Utilisateur.php`
- `services/auth/app/Models/Agence.php`
- `services/auth/app/Models/Agent.php`
- `services/auth/app/Events/AgenceCreee.php`
- `services/auth/app/Events/AgentCree.php`
- `services/auth/database/migrations/2026_12_17_000002_create_agences_table.php`
- `services/auth/database/migrations/2026_12_17_000004_create_agents_table.php`
- `services/auth/tests/Feature/AgenceTest.php`
- `services/auth/tests/Feature/AgentTest.php`
- `frontend/src/features/auth/api/authApi.js`

### IMMO-12 — [auth] Chiffrer le CIN et la date de naissance

- `services/auth/app/Http/Controllers/ProfilController.php`
- `services/auth/app/Http/Requests/ModifierProfilRequest.php`
- `services/auth/app/Services/ChiffrementCinService.php`
- `services/auth/app/Models/Client.php`
- `services/auth/database/migrations/2026_12_17_000003_create_clients_table.php`
- `services/auth/tests/Feature/ChiffrementCinTest.php`
- `frontend/src/features/auth/pages/ProfilPage.jsx`
- `frontend/src/features/auth/api/authApi.js`

### IMMO-13 — [auth] Dockerfile du service

- `services/auth/Dockerfile`

### IMMO-14 — [auth] Tests du service

- `services/auth/tests/TestCase.php`
- `services/auth/tests/Feature/ConnexionTest.php`
- `services/auth/tests/Feature/InscriptionTest.php`
- `services/auth/tests/Feature/GoogleTest.php`
- `services/auth/tests/Feature/MotDePasseTest.php`
- `services/auth/tests/Feature/ProfilTest.php`
- `services/auth/tests/Feature/ChiffrementCinTest.php`
- `services/auth/tests/Feature/AgenceTest.php`
- `services/auth/tests/Feature/AgentTest.php`

### IMMO-15 — [biens] Créer la base biens_db et importer le dataset

- `services/biens/.env.example`
- `services/biens/composer.json`
- `services/biens/app/Models/Bien.php`
- `services/biens/app/Models/Caracteristique.php`
- `services/biens/app/Models/Localisation.php`
- `services/biens/app/Models/Media.php`
- `services/biens/app/Models/Modele3d.php` (supprimé : 3D abandonnée)
- `services/biens/database/migrations/2026_12_17_000007_create_biens_table.php`
- `services/biens/database/migrations/2026_12_17_000008_create_caracteristiques_table.php`
- `services/biens/database/migrations/2026_12_17_000009_create_localisations_table.php`
- `services/biens/database/migrations/2026_12_17_000010_create_medias_table.php`
- `services/biens/database/migrations/2026_12_17_000011_create_modeles_3d_table.php`
- `services/biens/database/seeders/BiensDemoMarocSeeder.php`, `LigneBienDemo.php`, `DatabaseSeeder.php`
- `services/biens/database/data/biens_demo_maroc.csv`, `LISEZMOI.md`
- `services/biens/database/migrations/2026_12_19_000013_add_origine_to_biens_table.php`
- `services/biens/database/migrations/2026_12_19_000014_add_attributs_demo_to_caracteristiques_table.php`
- `services/biens/app/Http/Requests/ReglesCaracteristiques.php` (mêmes attributs pour un bien saisi par l’agence), `CreerBienRequest.php`, `ModifierBienRequest.php`, `RechercheBienRequest.php` (prix : une seule transaction)
- `services/biens/app/Services/BienService.php`, `app/Http/Resources/BienResource.php`
- `services/biens/tests/Feature/AttributsBienTest.php`, `LigneBienDemoTest.php`, `RechercheBienTest.php`, `AutourDeMoiTest.php`
- `frontend/src/features/biens/components/FiltresBiens.jsx`, `ChampFiltre.jsx`, `champsFiltres.js` (Tout / Acheter / Au mois / À la nuit), `InfosBien.jsx`, `CarteAnnonce.jsx`, `ResumeBien.jsx`
- `infra/mysql/creer-bases.sql`
- `services/biens/artisan`
- `services/biens/composer.lock`
- `services/biens/phpunit.xml`
- `services/biens/bootstrap/app.php`
- `services/biens/public/index.php`
- `services/biens/tests/Feature/BaseBiensTest.php`
- Une seule agence : `services/biens/database/migrations/2026_12_19_000015_drop_agence_id_from_biens_table.php` (plus de colonne `agence_id` ; tout agent ou admin de l’agence gère tous les biens), `app/Policies/BienPolicy.php`, `app/Auth/UtilisateurJwt.php` (estAdminDAgence), `app/Events/BienCree.php`, `BienModifie.php`, `BienSupprime.php` (agentId), `app/Http/Controllers/BienController.php` (mes-biens = tous les biens)
- Agent responsable : `app/Services/BienService.php` (l’agent connecté ; l’admin peut en choisir un autre), `app/Http/Requests/CreerBienRequest.php` (agent_id), `MessagesBienEnFrancais.php` ; biens de démonstration sans agent (agent_id NULL)
- `services/biens/tests/Feature/AgentResponsableTest.php`, `BiensDemoMarocSeederTest.php` (relancé deux fois : pas de doublon), `BienTest.php`, `tests/Concerns/CreeDesBiens.php`
- Formulaire « Ajouter un bien » : `frontend/src/features/biens/pages/NouveauBienPage.jsx`, `NouveauBienPage.css`, `components/SectionAnnonce.jsx`, `SectionCaracteristiques.jsx`, `SectionLocalisation.jsx`, `ChoixPosition.jsx`, `ChampSaisie.jsx`, `FormulaireBien.css`, `formulaireBien.js`, `agentsDemo.js`, `api/biensApi.js`, `frontend/src/shared/utils/roles.js`, `shared/components/Navbar.jsx`, `frontend/src/App.jsx`
- Pied de page retiré : `frontend/src/shared/components/Layout.jsx` (Footer.jsx supprimé), `shared/styles/composants.css`

### IMMO-16 — [biens] CRUD des annonces avec caractéristiques

- Interface : `frontend/src/features/biens/pages/ModifierBienPage.jsx`, `components/FormulaireBien.jsx`, `components/ActionsBien.jsx`, `components/PageReserveeAgence.jsx`, `modificationBien.js`, `api/biensApi.js` (modifierBien, supprimerBien), `frontend/src/App.jsx` (route /biens/:id/modifier)
- Connexion de démonstration (provisoire, à retirer avec IMMO-8) : `frontend/scripts/jeton-demo.mjs`, `frontend/src/shared/auth/jetonDemo.js`, `shared/context/AuthContext.jsx`, `shared/api/axios.js`
- `services/biens/.env.example`
- `services/biens/composer.json`
- `services/biens/routes/api.php`
- `services/biens/app/Http/Controllers/BienController.php`
- `services/biens/app/Http/Requests/CreerBienRequest.php`
- `services/biens/app/Http/Requests/ModifierBienRequest.php`
- `services/biens/app/Models/Bien.php`
- `services/biens/app/Models/Caracteristique.php`
- `services/biens/app/Policies/BienPolicy.php`
- `services/biens/app/Events/BienCree.php`
- `services/biens/app/Events/BienModifie.php`
- `services/biens/app/Events/BienSupprime.php`
- `services/biens/database/migrations/2026_12_17_000007_create_biens_table.php`
- `services/biens/database/migrations/2026_12_17_000008_create_caracteristiques_table.php`
- `services/biens/tests/TestCase.php`
- `services/biens/tests/Feature/BienTest.php`
- `frontend/src/features/biens/pages/ListeBiensPage.jsx`
- `frontend/src/features/biens/pages/DetailBienPage.jsx`
- `frontend/src/features/biens/api/biensApi.js`
- `services/biens/composer.lock`
- `services/biens/bootstrap/app.php`
- `services/biens/bootstrap/providers.php`
- `services/biens/config/jwt.php`
- `services/biens/config/auth.php`
- `services/biens/app/Auth/UtilisateurJwt.php`
- `services/biens/app/Services/VerificationJwtService.php`
- `services/biens/app/Services/BienService.php`
- `services/biens/app/Providers/AuthJwtServiceProvider.php`
- `services/biens/app/Http/Resources/BienResource.php`
- `services/biens/tests/Concerns/CreeDesBiens.php`
- `frontend/src/features/biens/components/CarteAnnonce.jsx`
- `frontend/src/features/biens/components/CarteAnnonce.css`
- `frontend/src/features/biens/components/FiltresBiens.css`
- `frontend/src/features/biens/pages/ListeBiensPage.css`

### IMMO-17 — [biens] Filtres de recherche

- `services/biens/routes/api.php`
- `services/biens/app/Http/Controllers/RechercheBienController.php`
- `services/biens/app/Http/Requests/RechercheBienRequest.php`
- `services/biens/app/Services/FiltreBienService.php`
- `services/biens/tests/Feature/RechercheBienTest.php`
- `frontend/src/features/biens/pages/ListeBiensPage.jsx`
- `frontend/src/features/biens/components/FiltresBiens.jsx`
- `frontend/src/features/biens/components/champsFiltres.js`
- `frontend/src/features/biens/api/biensApi.js`
- `services/biens/tests/Concerns/CreeDesBiens.php`
- `frontend/src/features/biens/components/CarteAnnonce.jsx`
- `frontend/src/features/biens/components/CarteAnnonce.css`
- `frontend/src/features/biens/components/FiltresBiens.css`
- `frontend/src/features/biens/pages/ListeBiensPage.css`

### IMMO-18 — [biens] Carte interactive et « autour de moi »

- `services/biens/app/Http/Controllers/RechercheBienController.php`
- `services/biens/app/Http/Requests/AutourDeMoiRequest.php`
- `services/biens/app/Services/AutourDeMoiService.php`
- `services/biens/app/Models/Localisation.php`
- `services/biens/database/migrations/2026_12_17_000009_create_localisations_table.php`
- `services/biens/database/seeders/BiensDemoSeeder.php` (supprimé par IMMO-15 : remplacé par BiensDemoMarocSeeder)
- `services/biens/routes/api.php`
- `services/biens/app/Http/Resources/BienResource.php`
- `services/biens/tests/Feature/AutourDeMoiTest.php`
- `frontend/src/features/biens/pages/ListeBiensPage.jsx`
- `frontend/src/features/biens/components/CarteInteractive.jsx`
- `frontend/src/features/biens/components/CarteInteractive.css`
- `frontend/src/features/biens/api/biensApi.js`
- `frontend/package.json` (Leaflet et react-leaflet)
- `frontend/src/shared/leaflet.js` (feuille de style de Leaflet et icônes des marqueurs avec Vite)
- `frontend/package-lock.json`
- `frontend/.gitignore`

### IMMO-19 — [biens] Galerie de photos et plan 2D

- `services/biens/app/Http/Controllers/MediaController.php`
- `services/biens/app/Http/Controllers/BienController.php` (photo principale dans les listes, médias sur la fiche)
- `services/biens/app/Http/Controllers/RechercheBienController.php` (photo principale, miniature sur la carte)
- `services/biens/app/Http/Requests/TeleverserMediaRequest.php`
- `services/biens/app/Http/Requests/OrdonnerMediasRequest.php`
- `services/biens/app/Http/Resources/MediaResource.php`
- `services/biens/app/Http/Resources/BienResource.php`
- `services/biens/app/Services/MediaService.php`
- `services/biens/app/Services/BienService.php` (fichiers effacés avec le bien)
- `services/biens/app/Models/Media.php`
- `services/biens/app/Models/Bien.php` (relation photoPrincipale)
- `services/biens/config/medias.php`
- `services/biens/routes/api.php`
- `services/biens/database/seeders/MediasDemoSeeder.php` (supprimé : remplacé par PhotosDemoSeeder)
- Photos de démonstration : `services/biens/database/seeders/PhotosDemoSeeder.php`, `database/seeders/data/photos/` (`photos_biens_demo_maroc.csv`, `construire_images.py`, `README.md` ; `images/` hors Git, ignoré par `services/biens/.gitignore`), `database/migrations/2026_12_19_000016_add_credit_to_medias_table.php`, `app/Models/Media.php`, `app/Http/Resources/MediaResource.php`, `app/Services/MediaService.php` (crédit), `config/medias.php` et `.env.example` (PHOTOS_LIMIT), `DatabaseSeeder.php`, `tests/Feature/PhotosDemoSeederTest.php`
- `frontend/src/shared/components/Photo.jsx` (jamais d'image cassée), `Visuel.jsx` (icône selon le type), `frontend/src/features/biens/components/GaleriePhotos.jsx` et `GaleriePhotos.css`, `CarteAnnonce.jsx`, `CarteInteractive.jsx`, `pages/DetailBienPage.jsx`
- `services/biens/composer.json`, `services/biens/composer.lock` (intervention/image)
- `services/biens/tests/Feature/AutourDeMoiTest.php` (champ miniature de la carte)
- `services/biens/database/migrations/2026_12_17_000010_create_medias_table.php`
- `services/biens/tests/Feature/MediaTest.php`
- `frontend/src/features/biens/pages/DetailBienPage.jsx`
- `frontend/src/features/biens/pages/DetailBienPage.css`
- `frontend/src/features/biens/components/GaleriePhotos.jsx`
- `frontend/src/features/biens/components/GaleriePhotos.css`
- `frontend/src/features/biens/components/Plan2D.jsx`, `Plan2D.css` (supprimés : plan 2D abandonné)
- `frontend/src/features/biens/components/GestionMedias.jsx` (visible pour les agents et admins de l’agence, donc après IMMO-8)
- `frontend/src/features/biens/components/GestionMedias.css`
- `frontend/src/features/biens/components/CarteAnnonce.jsx` (photo principale)
- `frontend/src/features/biens/components/CarteInteractive.jsx` (photo dans la bulle)
- `frontend/src/features/biens/libelles.js`
- `frontend/src/features/biens/api/biensApi.js`
- `frontend/src/shared/styles/base.css` (boutons radio exclus du style des champs texte)
- `frontend/package.json` (swiper)

### IMMO-20 — [biens] Vue 3D intérieure et vue extérieure (abandonné)

La 3D et le plan 2D ont été abandonnés. Modèles 3D, photo 360° et plan 2D (IMMO-19) sont retirés : seule la galerie de photos reste.

- `services/biens/database/migrations/2026_12_19_000017_retirer_3d_plan_et_photo_360.php` (efface les plans, photos 360° et modèles, limite medias.type à photo, supprime la table des modèles ; annulable)
- Supprimés : `Modele3dController`, `AjouterModele3dRequest`, `Modele3dResource`, `Modele3dService`, `Conversion3dService`, `Modele3d`, `Modele3dConverti`, `config/modeles3d.php`, `Modele3dDemoSeeder`, leurs tests et le fichier de test, `docs/`
- Supprimés côté interface : `VuesDuBien`, `Visionneuse3D`, `Panorama360`, `GestionModeles3D`, `ListeModeles3D`, `FormulaireModele3D`, `GestionPhoto360`, `Plan2D`, `api/modeles3d.js` ; dépendances npm retirées
- Photos seulement : `TeleverserMediaRequest` (plan ou fichier 3D : erreur 422), `MediaService`, `Media`, `config/medias.php`, `OrdonnerMediasRequest`, `BienResource`, `MediaController`, `routes/api.php`, `Bien.php`, `GestionMedias.jsx`, `DetailBienPage.jsx`, `biensApi.js`, `libelles.js`
- `services/biens/php/uploads.ini`, `phpunit.xml` (limites ramenées aux photos), `services/biens/.gitignore`
- `services/biens/tests/Feature/MediaRefusTest.php`, `MediaTest.php`, `BaseBiensTest.php`

### IMMO-21 — [biens] Description automatique (Gemini, avec modèle de phrases en secours)

Choix « Je la rédige / Générée automatiquement » à la création. En automatique, Gemini (niveau gratuit) rédige 60 à 120 mots à partir des seules caractéristiques connues, sans remplissage (un texte hors de ces bornes est refusé) ; s’il échoue, ou avec `DESCRIPTION_PROVIDER=modele`, le modèle de phrases (PHP, sans réseau) rédige le texte. Aucun modèle ne tourne en local (Ollama, puis Mistral, abandonnés).

- `services/biens/config/description.php`, `services/biens/.env.example` (DESCRIPTION_PROVIDER, GEMINI_API_KEY vide, GEMINI_MODEL, DESCRIPTION_TIMEOUT ; QUEUE_CONNECTION=database)
- `services/biens/app/Services/Description/` (DescriptionGenerator, GenerateurGemini, GenerateurModele, PhrasesModele, FormatFrancais, CaracteristiquesConnues, NettoyageDescription), `app/Providers/DescriptionServiceProvider.php`, `bootstrap/providers.php`
- `services/biens/app/Jobs/GenererDescriptionBien.php`, `app/Exceptions/DescriptionImpossible.php`, `IaSurchargee.php`
- `services/biens/app/Console/Commands/GenererDescriptions.php`
- `services/biens/app/Http/Controllers/DescriptionController.php`, `app/Http/Requests/GenererDescriptionRequest.php`, `routes/api.php`
- `services/biens/app/Http/Requests/CreerBienRequest.php`, `ModifierBienRequest.php`, `MessagesBienEnFrancais.php`, `app/Models/Bien.php`, `app/Services/BienService.php`
- `services/biens/database/migrations/2026_12_19_000018_add_generateur_description_to_biens_table.php`, `2026_12_19_000019_create_jobs_tables.php`
- `services/biens/app/Http/Resources/BienResource.php` (generateur_description)
- `services/biens/tests/Feature/DescriptionTest.php`, `DescriptionErreursTest.php`, `DescriptionModeTest.php`, `DescriptionRouteTest.php`, `GenerateurModeleTest.php`, `NettoyageDescriptionTest.php`, `tests/Concerns/SimuleGemini.php`, `tests/Fixtures/gemini-interaction.json`, `tests/TestCase.php`
- `frontend/src/features/biens/components/ChoixDescription.jsx`, `ChoixDescription.css`, `SectionAnnonce.jsx`, `formulaireBien.js`
- `frontend/src/features/biens/components/DescriptionBien.jsx`, `DescriptionBien.css`, `RedactionDescription.jsx`, `InfosBien.jsx`, `pages/DetailBienPage.jsx`
- `frontend/src/features/biens/api/biensApi.js`

### IMMO-22 — [biens] Dockerfile du service

- `services/biens/Dockerfile` (PHP 8.4 + Apache, utilisateur www-data, port 8080 ; extensions pdo_mysql, gd avec JPEG, WebP et FreeType, bcmath, opcache ; healthcheck sur `/up`)
- `services/biens/docker/apache-biens.conf`, `services/biens/docker/demarrer.sh`
- `services/biens/php/uploads.ini`, `services/biens/php/opcache.ini`
- `services/biens/.dockerignore`, `services/biens/.gitattributes`
- `services/biens/app/Providers/SanteServiceProvider.php`, `services/biens/tests/Feature/SanteTest.php`
- `services/biens/docker-compose.yml`, `services/biens/.env.docker.example`, `services/biens/README.md` (avec IMMO-47)

### IMMO-23 — [biens] Tests du service

- `services/biens/tests/TestCase.php`
- `services/biens/tests/Feature/BienTest.php`
- `services/biens/tests/Feature/RechercheBienTest.php`
- `services/biens/tests/Feature/MediaTest.php`
- `services/biens/tests/Feature/MediaRefusTest.php`
- `services/biens/tests/Feature/DescriptionTest.php`
- `services/biens/phpunit.xml`
- `services/biens/tests/Feature/BaseBiensTest.php`
- `services/biens/tests/Concerns/CreeDesBiens.php`

### IMMO-24 — [visites] Créer la base visites_db

- `services/visites/.env.example`
- `services/visites/database/migrations/2026_12_17_000012_create_creneaux_table.php`
- `services/visites/database/migrations/2026_12_17_000013_create_visites_table.php`
- `services/visites/database/migrations/2026_12_17_000014_create_historiques_visites_table.php`
- `services/visites/database/migrations/2026_12_17_000015_create_avis_table.php`
- `services/visites/database/migrations/2026_12_17_000016_create_bons_visite_table.php`
- `infra/mysql/creer-bases.sql`

### IMMO-25 — [visites] Créneaux de disponibilité des agents

- `services/visites/app/Http/Controllers/CreneauController.php`
- `services/visites/app/Http/Requests/CreerCreneauRequest.php`
- `services/visites/app/Http/Requests/ModifierCreneauRequest.php`
- `services/visites/app/Models/Creneau.php`
- `services/visites/database/migrations/2026_12_17_000012_create_creneaux_table.php`
- `services/visites/tests/Feature/CreneauTest.php`
- `frontend/src/features/visites/pages/CalendrierAgencePage.jsx`
- `frontend/src/features/visites/components/ChoixCreneau.jsx`
- `frontend/src/features/visites/api/visitesApi.js`

### IMMO-26 — [visites] Réservation, confirmation, annulation et report

- `services/visites/app/Http/Controllers/VisiteController.php`
- `services/visites/app/Http/Requests/ReserverVisiteRequest.php`
- `services/visites/app/Http/Requests/ReporterVisiteRequest.php`
- `services/visites/app/Http/Requests/AnnulerVisiteRequest.php`
- `services/visites/app/Services/ReservationVisiteService.php`
- `services/visites/app/Models/Visite.php`
- `services/visites/app/Models/HistoriqueVisite.php`
- `services/visites/app/Policies/VisitePolicy.php`
- `services/visites/app/Events/VisiteReservee.php`
- `services/visites/app/Events/VisiteConfirmee.php`
- `services/visites/app/Events/VisiteAnnulee.php`
- `services/visites/app/Events/VisiteReportee.php`
- `services/visites/database/migrations/2026_12_17_000013_create_visites_table.php`
- `services/visites/database/migrations/2026_12_17_000014_create_historiques_visites_table.php`
- `services/visites/tests/Feature/VisiteTest.php`
- `frontend/src/features/visites/pages/MesVisitesPage.jsx`
- `frontend/src/features/visites/components/ChoixCreneau.jsx`
- `frontend/src/features/visites/api/visitesApi.js`

### IMMO-27 — [visites] Calendrier des visites pour l'agence

- `services/visites/app/Http/Controllers/VisiteController.php`
- `services/visites/app/Http/Requests/CalendrierVisitesRequest.php`
- `services/visites/app/Services/ReservationVisiteService.php`
- `services/visites/tests/Feature/VisiteTest.php`
- `frontend/src/features/visites/pages/CalendrierAgencePage.jsx`
- `frontend/src/features/visites/api/visitesApi.js`

### IMMO-28 — [visites] Bon de visite en PDF

- `services/visites/app/Http/Controllers/BonVisiteController.php`
- `services/visites/app/Services/BonVisitePdfService.php`
- `services/visites/app/Models/BonVisite.php`
- `services/visites/database/migrations/2026_12_17_000016_create_bons_visite_table.php`
- `services/visites/tests/Feature/BonVisiteTest.php`
- `frontend/src/features/visites/pages/MesVisitesPage.jsx`
- `frontend/src/features/visites/api/visitesApi.js`

### IMMO-29 — [visites] Avis après visite

- `services/visites/app/Http/Controllers/AvisController.php`
- `services/visites/app/Http/Requests/CreerAvisRequest.php`
- `services/visites/app/Models/Avis.php`
- `services/visites/app/Events/AvisPublie.php`
- `services/visites/database/migrations/2026_12_17_000015_create_avis_table.php`
- `services/visites/tests/Feature/AvisTest.php`
- `frontend/src/features/visites/components/FormulaireAvis.jsx`
- `frontend/src/features/visites/api/visitesApi.js`

### IMMO-30 — [visites] Dockerfile du service

- `services/visites/Dockerfile`

### IMMO-31 — [visites] Tests du service

- `services/visites/tests/TestCase.php`
- `services/visites/tests/Feature/CreneauTest.php`
- `services/visites/tests/Feature/VisiteTest.php`
- `services/visites/tests/Feature/BonVisiteTest.php`
- `services/visites/tests/Feature/AvisTest.php`

### IMMO-32 — [paiements] Créer la base paiements_db

- `services/paiements/.env.example`
- `services/paiements/database/migrations/2026_12_17_000017_create_moyens_paiement_table.php`
- `services/paiements/database/migrations/2026_12_17_000018_create_locations_table.php`
- `services/paiements/database/migrations/2026_12_17_000019_create_echeances_table.php`
- `services/paiements/database/migrations/2026_12_17_000020_create_transactions_table.php`
- `services/paiements/database/migrations/2026_12_17_000021_create_contrats_table.php`
- `services/paiements/database/migrations/2026_12_17_000022_create_factures_table.php`
- `infra/mysql/creer-bases.sql`

### IMMO-33 — [paiements] Enregistrement de la carte (tokenisation)

- `services/paiements/app/Http/Controllers/MoyenPaiementController.php`
- `services/paiements/app/Http/Controllers/WebhookPayzoneController.php`
- `services/paiements/app/Http/Requests/EnregistrerMoyenPaiementRequest.php`
- `services/paiements/app/Http/Requests/WebhookPayzoneRequest.php`
- `services/paiements/app/Services/PayzoneService.php`
- `services/paiements/app/Models/MoyenPaiement.php`
- `services/paiements/app/Events/MoyenPaiementEnregistre.php`
- `services/paiements/database/migrations/2026_12_17_000017_create_moyens_paiement_table.php`
- `services/paiements/tests/Feature/MoyenPaiementTest.php`
- `services/paiements/tests/Feature/WebhookPayzoneTest.php`
- `frontend/src/features/paiements/components/EnregistrerCarte.jsx`
- `frontend/src/features/paiements/api/paiementsApi.js`

### IMMO-34 — [paiements] Location courte : prélèvement au checkout

- `services/paiements/app/Http/Controllers/LocationController.php`
- `services/paiements/app/Http/Controllers/WebhookPayzoneController.php`
- `services/paiements/app/Http/Requests/CreerLocationRequest.php`
- `services/paiements/app/Http/Requests/WebhookPayzoneRequest.php`
- `services/paiements/app/Services/PrelevementCourtService.php`
- `services/paiements/app/Models/Location.php`
- `services/paiements/app/Models/Transaction.php`
- `services/paiements/app/Events/PaiementReussi.php`
- `services/paiements/app/Events/PaiementEchoue.php`
- `services/paiements/database/migrations/2026_12_17_000018_create_locations_table.php`
- `services/paiements/database/migrations/2026_12_17_000020_create_transactions_table.php`
- `services/paiements/tests/Feature/LocationTest.php`
- `services/paiements/tests/Feature/WebhookPayzoneTest.php`
- `frontend/src/features/paiements/pages/MesLocationsPage.jsx`
- `frontend/src/features/paiements/api/paiementsApi.js`

### IMMO-35 — [paiements] Location longue : prélèvement mensuel

- `services/paiements/app/Http/Controllers/LocationController.php`
- `services/paiements/app/Http/Controllers/WebhookPayzoneController.php`
- `services/paiements/app/Http/Requests/CreerLocationRequest.php`
- `services/paiements/app/Http/Requests/WebhookPayzoneRequest.php`
- `services/paiements/app/Services/PrelevementMensuelService.php`
- `services/paiements/app/Models/Location.php`
- `services/paiements/app/Models/Echeance.php`
- `services/paiements/app/Models/Transaction.php`
- `services/paiements/app/Events/PaiementReussi.php`
- `services/paiements/app/Events/PaiementEchoue.php`
- `services/paiements/app/Jobs/PreleverEcheanceJob.php`
- `services/paiements/database/migrations/2026_12_17_000018_create_locations_table.php`
- `services/paiements/database/migrations/2026_12_17_000019_create_echeances_table.php`
- `services/paiements/database/migrations/2026_12_17_000020_create_transactions_table.php`
- `services/paiements/tests/Feature/LocationTest.php`
- `services/paiements/tests/Feature/PreleverEcheanceTest.php`
- `services/paiements/tests/Feature/WebhookPayzoneTest.php`
- `frontend/src/features/paiements/pages/MesLocationsPage.jsx`
- `frontend/src/features/paiements/api/paiementsApi.js`

### IMMO-36 — [paiements] Contrat et signature électronique

- `services/paiements/app/Http/Controllers/ContratController.php`
- `services/paiements/app/Http/Requests/CreerContratRequest.php`
- `services/paiements/app/Services/DocuSealService.php`
- `services/paiements/app/Models/Contrat.php`
- `services/paiements/app/Events/ContratSigne.php`
- `services/paiements/database/migrations/2026_12_17_000021_create_contrats_table.php`
- `services/paiements/tests/Feature/ContratTest.php`
- `frontend/src/features/paiements/components/SignatureContrat.jsx`
- `frontend/src/features/paiements/api/paiementsApi.js`

### IMMO-37 — [paiements] Factures PDF

- `services/paiements/app/Http/Controllers/FactureController.php`
- `services/paiements/app/Services/FacturePdfService.php`
- `services/paiements/app/Models/Facture.php`
- `services/paiements/app/Events/FactureEmise.php`
- `services/paiements/database/migrations/2026_12_17_000022_create_factures_table.php`
- `services/paiements/tests/Feature/FactureTest.php`
- `frontend/src/features/paiements/pages/MesFacturesPage.jsx`
- `frontend/src/features/paiements/api/paiementsApi.js`

### IMMO-38 — [paiements] Dockerfile du service

- `services/paiements/Dockerfile`

### IMMO-39 — [paiements] Tests du service

- `services/paiements/tests/TestCase.php`
- `services/paiements/tests/Feature/MoyenPaiementTest.php`
- `services/paiements/tests/Feature/LocationTest.php`
- `services/paiements/tests/Feature/PreleverEcheanceTest.php`
- `services/paiements/tests/Feature/ContratTest.php`
- `services/paiements/tests/Feature/FactureTest.php`
- `services/paiements/tests/Feature/WebhookPayzoneTest.php`

### IMMO-40 — [notifications] Créer la base notifications_db

- `services/notifications/.env.example`
- `services/notifications/database/migrations/2026_12_17_000023_create_modeles_messages_table.php`
- `services/notifications/database/migrations/2026_12_17_000024_create_notifications_table.php`
- `services/notifications/database/migrations/2026_12_17_000025_create_rappels_table.php`
- `infra/mysql/creer-bases.sql`

### IMMO-41 — [notifications] Écouter les événements RabbitMQ

- `services/auth/app/Events/UtilisateurInscrit.php`
- `services/auth/app/Events/ReinitialisationMotDePasseDemandee.php`
- `services/visites/app/Events/VisiteReservee.php`
- `services/visites/app/Events/VisiteConfirmee.php`
- `services/visites/app/Events/VisiteAnnulee.php`
- `services/visites/app/Events/VisiteReportee.php`
- `services/paiements/app/Events/PaiementReussi.php`
- `services/paiements/app/Events/PaiementEchoue.php`
- `services/paiements/app/Events/ContratSigne.php`
- `services/paiements/app/Events/FactureEmise.php`
- `services/notifications/app/Listeners/EnvoyerEmailVerification.php`
- `services/notifications/app/Listeners/EnvoyerEmailVisite.php`
- `services/notifications/app/Listeners/EnvoyerEmailContrat.php`
- `services/notifications/app/Listeners/EnvoyerEmailPaiement.php`
- `services/notifications/app/Console/Commands/EcouterRabbitmqCommand.php`
- `services/notifications/tests/Feature/EmailTest.php`
- `infra/rabbitmq/rabbitmq.conf`

### IMMO-42 — [notifications] Envoi des emails automatiques

- `services/notifications/app/Services/EmailService.php`
- `services/notifications/app/Models/ModeleMessage.php`
- `services/notifications/app/Models/Notification.php`
- `services/notifications/app/Events/EmailEnvoye.php`
- `services/notifications/app/Listeners/EnvoyerEmailVerification.php`
- `services/notifications/app/Listeners/EnvoyerEmailVisite.php`
- `services/notifications/app/Listeners/EnvoyerEmailContrat.php`
- `services/notifications/app/Listeners/EnvoyerEmailPaiement.php`
- `services/notifications/database/migrations/2026_12_17_000023_create_modeles_messages_table.php`
- `services/notifications/database/migrations/2026_12_17_000024_create_notifications_table.php`
- `services/notifications/tests/Feature/EmailTest.php`

### IMMO-43 — [notifications] Rappel 24h avant la visite

- `services/visites/app/Events/VisiteConfirmee.php`
- `services/notifications/app/Services/RappelVisiteService.php`
- `services/notifications/app/Models/Rappel.php`
- `services/notifications/app/Events/RappelEnvoye.php`
- `services/notifications/app/Jobs/EnvoyerRappelVisiteJob.php`
- `services/notifications/database/migrations/2026_12_17_000025_create_rappels_table.php`
- `services/notifications/tests/Feature/RappelVisiteTest.php`

### IMMO-44 — [notifications] Ajout à Google Calendar

- `services/notifications/app/Services/CalendrierIcsService.php`
- `services/notifications/tests/Feature/CalendrierIcsTest.php`

### IMMO-45 — [notifications] Dockerfile du service

- `services/notifications/Dockerfile`
- `services/notifications/app/Http/Controllers/SanteController.php`
- `services/notifications/tests/Feature/SanteTest.php`

### IMMO-46 — [notifications] Tests du service

- `services/notifications/tests/TestCase.php`
- `services/notifications/tests/Feature/SanteTest.php`
- `services/notifications/tests/Feature/EmailTest.php`
- `services/notifications/tests/Feature/RappelVisiteTest.php`
- `services/notifications/tests/Feature/CalendrierIcsTest.php`

### IMMO-47 — [infra] Le docker-compose.yml unique

- `docker-compose.microservices.yml` (volume `biens_photos` sur `services/biens/storage/app/public`, service `biens_queue`)
- `services/biens/docker-compose.yml` (volumes `biens_photos` et `biens_db_data`)
- `infra/rabbitmq/rabbitmq.conf`

### IMMO-48 — [infra] API Gateway avec Traefik

- `docker-compose.microservices.yml`
- `infra/traefik/traefik.yml`

### IMMO-49 — [infra] Secrets dans .env

- `services/auth/.env.example`
- `services/biens/.env.example`
- `services/visites/.env.example`
- `services/paiements/.env.example`
- `services/notifications/.env.example`
- `docker-compose.microservices.yml`
- `.env.example`

### IMMO-50 — [infra] Pipeline CI Jenkins

- Aucun fichier créé ici : le `Jenkinsfile` et le `Dockerfile.jenkins` existants de `Projet-devops/` seront repris puis adaptés aux 5 services.

### IMMO-51 — [infra] Supervision Prometheus et Grafana

- `services/notifications/app/Http/Controllers/SanteController.php`
- `docker-compose.microservices.yml`
- `infra/prometheus/prometheus.yml`
- `infra/grafana/provisioning/datasources/prometheus.yml`

