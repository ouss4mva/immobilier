# Commandes git — une branche par sous-tâche Jira

Dépôt : https://github.com/ouss4mva/immobilier · Branche principale : `main` · Une pull request par branche.

## Règles

- Une branche par sous-tâche Jira (IMMO-7 à IMMO-51), toujours créée depuis un `main` à jour.
- Nom des nouvelles branches : `IMMO-<numéro>-<sujet>`. La clé du ticket dans le nom permet à Jira de relier la branche, les commits et la pull request au ticket (si l'application GitHub pour Jira est installée). Les deux premières branches gardent leur nom actuel.
- Message de commit : `IMMO-<numéro> : <titre du ticket>`.
- `git add` ne vise que les dossiers du ticket (listés ci-dessous) ; relire `git status` avant chaque commit. Ne jamais commiter de `.env` (déjà ignoré).
- Un ticket qui dépend d'un autre (ex. IMMO-17 a besoin d'IMMO-16) attend que l'autre soit fusionné dans `main` avant de créer sa branche.
- Pas de push direct sur `main` : tout passe par une pull request.

## Tableau des branches

| Ticket | Titre | Branche | État |
|---|---|---|---|
| IMMO-7 | Créer la base auth_db | `IMMO-7-creer-la-base-auth-db` | À faire |
| IMMO-8 | Inscription, connexion et déconnexion avec JWT | `IMMO-8-inscription-connexion-et-deconnexion` | À faire |
| IMMO-9 | Connexion avec Google | `IMMO-9-connexion-avec-google` | À faire |
| IMMO-10 | Vérification email, mot de passe oublié, profil | `IMMO-10-verification-email-mot-de-passe` | À faire |
| IMMO-11 | Rôles, agences, agents et super admin | `IMMO-11-roles-agences-agents-et-super-admin` | À faire |
| IMMO-12 | Chiffrer le CIN et la date de naissance | `IMMO-12-chiffrer-le-cin-et-la-date` | À faire |
| IMMO-13 | Dockerfile du service | `IMMO-13-dockerfile-du-service` | À faire |
| IMMO-14 | Tests du service | `IMMO-14-tests-du-service` | À faire |
| IMMO-15 | Créer la base biens_db et importer le dataset | `ServiceBiens` | Fusionnée (PR #1) |
| IMMO-16 | CRUD des annonces avec caractéristiques | `CRUD-biens` | Fusionnée (PR #2) |
| IMMO-17 | Filtres de recherche | `filtre-recherche` | En cours |
| IMMO-18 | Carte interactive et « autour de moi » | `IMMO-18-carte-interactive-et-autour-de-moi` | À faire |
| IMMO-19 | Galerie de photos et plan 2D (plan 2D abandonné) | `IMMO-19-galerie-de-photos-et-plan-2d` | À faire |
| IMMO-20 | Vue 3D intérieure et vue extérieure | `IMMO-20-vue-3d-interieure-et-vue-exterieure` | Abandonné |
| IMMO-21 | Description automatique avec Ollama | `IMMO-21-description-automatique-avec-ollama` | À faire |
| IMMO-22 | Dockerfile du service | `IMMO-22-dockerfile-du-service` | À faire |
| IMMO-23 | Tests du service | `IMMO-23-tests-du-service` | À faire |
| IMMO-24 | Créer la base visites_db | `IMMO-24-creer-la-base-visites-db` | À faire |
| IMMO-25 | Créneaux de disponibilité des agents | `IMMO-25-creneaux-de-disponibilite-des-agents` | À faire |
| IMMO-26 | Réservation, confirmation, annulation et report | `IMMO-26-reservation-confirmation-annulation` | À faire |
| IMMO-27 | Calendrier des visites pour l'agence | `IMMO-27-calendrier-des-visites-pour-l-agence` | À faire |
| IMMO-28 | Bon de visite en PDF | `IMMO-28-bon-de-visite-en-pdf` | À faire |
| IMMO-29 | Avis après visite | `IMMO-29-avis-apres-visite` | À faire |
| IMMO-30 | Dockerfile du service | `IMMO-30-dockerfile-du-service` | À faire |
| IMMO-31 | Tests du service | `IMMO-31-tests-du-service` | À faire |
| IMMO-32 | Créer la base paiements_db | `IMMO-32-creer-la-base-paiements-db` | À faire |
| IMMO-33 | Enregistrement de la carte (tokenisation) | `IMMO-33-enregistrement-de-la-carte` | À faire |
| IMMO-34 | Location courte : prélèvement au checkout | `IMMO-34-location-courte-prelevement` | À faire |
| IMMO-35 | Location longue : prélèvement mensuel | `IMMO-35-location-longue-prelevement-mensuel` | À faire |
| IMMO-36 | Contrat et signature électronique | `IMMO-36-contrat-et-signature-electronique` | À faire |
| IMMO-37 | Factures PDF | `IMMO-37-factures-pdf` | À faire |
| IMMO-38 | Dockerfile du service | `IMMO-38-dockerfile-du-service` | À faire |
| IMMO-39 | Tests du service | `IMMO-39-tests-du-service` | À faire |
| IMMO-40 | Créer la base notifications_db | `IMMO-40-creer-la-base-notifications-db` | À faire |
| IMMO-41 | Écouter les événements RabbitMQ | `IMMO-41-ecouter-les-evenements-rabbitmq` | À faire |
| IMMO-42 | Envoi des emails automatiques | `IMMO-42-envoi-des-emails-automatiques` | À faire |
| IMMO-43 | Rappel 24h avant la visite | `IMMO-43-rappel-24h-avant-la-visite` | À faire |
| IMMO-44 | Ajout à Google Calendar | `IMMO-44-ajout-a-google-calendar` | À faire |
| IMMO-45 | Dockerfile du service | `IMMO-45-dockerfile-du-service` | À faire |
| IMMO-46 | Tests du service | `IMMO-46-tests-du-service` | À faire |
| IMMO-47 | Le docker-compose.yml unique | `IMMO-47-le-docker-compose-yml-unique` | À faire |
| IMMO-48 | API Gateway avec Traefik | `IMMO-48-api-gateway-avec-traefik` | À faire |
| IMMO-49 | Secrets dans .env | `IMMO-49-secrets-dans-env` | À faire |
| IMMO-50 | Pipeline CI Jenkins | `IMMO-50-pipeline-ci-jenkins` | À faire |
| IMMO-51 | Supervision Prometheus et Grafana | `IMMO-51-supervision-prometheus-et-grafana` | À faire |

## IMMO-1 — Service auth : utilisateurs, rôles, agences (`auth`)

### IMMO-7 — Créer la base auth_db

Branche : `IMMO-7-creer-la-base-auth-db` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-7-creer-la-base-auth-db

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/auth infra/mysql STRUCTURE.md
git status
git commit -m "IMMO-7 : Créer la base auth_db"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-7-creer-la-base-auth-db

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-7-creer-la-base-auth-db?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-7-creer-la-base-auth-db
git push origin --delete IMMO-7-creer-la-base-auth-db
```

### IMMO-8 — Inscription, connexion et déconnexion avec JWT

Branche : `IMMO-8-inscription-connexion-et-deconnexion` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-8-inscription-connexion-et-deconnexion

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/auth frontend/src/features/auth services/biens STRUCTURE.md
git status
git commit -m "IMMO-8 : Inscription, connexion et déconnexion avec JWT"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-8-inscription-connexion-et-deconnexion

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-8-inscription-connexion-et-deconnexion?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-8-inscription-connexion-et-deconnexion
git push origin --delete IMMO-8-inscription-connexion-et-deconnexion
```

### IMMO-9 — Connexion avec Google

Branche : `IMMO-9-connexion-avec-google` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-9-connexion-avec-google

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/auth frontend/src/features/auth STRUCTURE.md
git status
git commit -m "IMMO-9 : Connexion avec Google"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-9-connexion-avec-google

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-9-connexion-avec-google?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-9-connexion-avec-google
git push origin --delete IMMO-9-connexion-avec-google
```

### IMMO-10 — Vérification email, mot de passe oublié, profil

Branche : `IMMO-10-verification-email-mot-de-passe` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-10-verification-email-mot-de-passe

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/auth frontend/src/features/auth STRUCTURE.md
git status
git commit -m "IMMO-10 : Vérification email, mot de passe oublié, profil"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-10-verification-email-mot-de-passe

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-10-verification-email-mot-de-passe?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-10-verification-email-mot-de-passe
git push origin --delete IMMO-10-verification-email-mot-de-passe
```

### IMMO-11 — Rôles, agences, agents et super admin

Branche : `IMMO-11-roles-agences-agents-et-super-admin` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-11-roles-agences-agents-et-super-admin

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/auth frontend/src/features/auth STRUCTURE.md
git status
git commit -m "IMMO-11 : Rôles, agences, agents et super admin"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-11-roles-agences-agents-et-super-admin

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-11-roles-agences-agents-et-super-admin?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-11-roles-agences-agents-et-super-admin
git push origin --delete IMMO-11-roles-agences-agents-et-super-admin
```

### IMMO-12 — Chiffrer le CIN et la date de naissance

Branche : `IMMO-12-chiffrer-le-cin-et-la-date` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-12-chiffrer-le-cin-et-la-date

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/auth frontend/src/features/auth STRUCTURE.md
git status
git commit -m "IMMO-12 : Chiffrer le CIN et la date de naissance"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-12-chiffrer-le-cin-et-la-date

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-12-chiffrer-le-cin-et-la-date?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-12-chiffrer-le-cin-et-la-date
git push origin --delete IMMO-12-chiffrer-le-cin-et-la-date
```

### IMMO-13 — Dockerfile du service

Branche : `IMMO-13-dockerfile-du-service` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-13-dockerfile-du-service

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/auth STRUCTURE.md
git status
git commit -m "IMMO-13 : Dockerfile du service"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-13-dockerfile-du-service

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-13-dockerfile-du-service?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-13-dockerfile-du-service
git push origin --delete IMMO-13-dockerfile-du-service
```

### IMMO-14 — Tests du service

Branche : `IMMO-14-tests-du-service` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-14-tests-du-service

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/auth STRUCTURE.md
git status
git commit -m "IMMO-14 : Tests du service"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-14-tests-du-service

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-14-tests-du-service?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-14-tests-du-service
git push origin --delete IMMO-14-tests-du-service
```


## IMMO-2 — Service biens : annonces, recherche, 3D (`biens`)

### IMMO-15 — Créer la base biens_db et importer le dataset

Branche : `ServiceBiens` · État : **Fusionnée (PR #1)**

> Déjà fusionnée dans `main` (PR #1). Il ne reste que l'étape 8 (supprimer la branche).

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b ServiceBiens

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/biens infra/mysql STRUCTURE.md
git status
git commit -m "IMMO-15 : Créer la base biens_db et importer le dataset"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin ServiceBiens

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...ServiceBiens?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d ServiceBiens
git push origin --delete ServiceBiens
```

### IMMO-16 — CRUD des annonces avec caractéristiques

Branche : `CRUD-biens` · État : **Fusionnée (PR #2)**

> Déjà fusionnée dans `main` (PR #2). Il ne reste que l'étape 8 (supprimer la branche).

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b CRUD-biens

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/biens frontend/src/features/biens gitcmd.md STRUCTURE.md
git status
git commit -m "IMMO-16 : CRUD des annonces avec caractéristiques"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin CRUD-biens

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...CRUD-biens?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d CRUD-biens
git push origin --delete CRUD-biens
```

### IMMO-17 — Filtres de recherche

Branche : `filtre-recherche` · État : **En cours**

> Branche déjà créée depuis `main` à jour (étapes 1 et 2 faites). Reprendre à l'étape 3.

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b filtre-recherche

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/biens frontend/src/features/biens gitcmd.md STRUCTURE.md
git status
git commit -m "IMMO-17 : Filtres de recherche"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin filtre-recherche

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...filtre-recherche?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d filtre-recherche
git push origin --delete filtre-recherche
```

### IMMO-18 — Carte interactive et « autour de moi »

Branche : `IMMO-18-carte-interactive-et-autour-de-moi` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-18-carte-interactive-et-autour-de-moi

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/biens frontend/src/features/biens STRUCTURE.md
git status
git commit -m "IMMO-18 : Carte interactive et « autour de moi »"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-18-carte-interactive-et-autour-de-moi

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-18-carte-interactive-et-autour-de-moi?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-18-carte-interactive-et-autour-de-moi
git push origin --delete IMMO-18-carte-interactive-et-autour-de-moi
```

### IMMO-19 — Galerie de photos et plan 2D (plan 2D abandonné)

Branche : `IMMO-19-galerie-de-photos-et-plan-2d` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-19-galerie-de-photos-et-plan-2d

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/biens frontend/src/features/biens STRUCTURE.md
git status
git commit -m "IMMO-19 : Galerie de photos et plan 2D"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-19-galerie-de-photos-et-plan-2d

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-19-galerie-de-photos-et-plan-2d?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-19-galerie-de-photos-et-plan-2d
git push origin --delete IMMO-19-galerie-de-photos-et-plan-2d
```

### IMMO-20 — Vue 3D intérieure et vue extérieure

Branche : `IMMO-20-vue-3d-interieure-et-vue-exterieure` · État : **Abandonné** (la 3D et le plan 2D ont été abandonnés)

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-20-vue-3d-interieure-et-vue-exterieure

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/biens frontend/src/features/biens STRUCTURE.md
git status
git commit -m "IMMO-20 : Vue 3D intérieure et vue extérieure"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-20-vue-3d-interieure-et-vue-exterieure

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-20-vue-3d-interieure-et-vue-exterieure?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-20-vue-3d-interieure-et-vue-exterieure
git push origin --delete IMMO-20-vue-3d-interieure-et-vue-exterieure
```

### IMMO-21 — Description automatique avec Ollama

Branche : `IMMO-21-description-automatique-avec-ollama` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-21-description-automatique-avec-ollama

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/biens frontend/src/features/biens STRUCTURE.md
git status
git commit -m "IMMO-21 : Description automatique avec Ollama"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-21-description-automatique-avec-ollama

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-21-description-automatique-avec-ollama?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-21-description-automatique-avec-ollama
git push origin --delete IMMO-21-description-automatique-avec-ollama
```

### IMMO-22 — Dockerfile du service

Branche : `IMMO-22-dockerfile-du-service` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-22-dockerfile-du-service

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/biens STRUCTURE.md
git status
git commit -m "IMMO-22 : Dockerfile du service"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-22-dockerfile-du-service

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-22-dockerfile-du-service?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-22-dockerfile-du-service
git push origin --delete IMMO-22-dockerfile-du-service
```

### IMMO-23 — Tests du service

Branche : `IMMO-23-tests-du-service` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-23-tests-du-service

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/biens STRUCTURE.md
git status
git commit -m "IMMO-23 : Tests du service"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-23-tests-du-service

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-23-tests-du-service?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-23-tests-du-service
git push origin --delete IMMO-23-tests-du-service
```


## IMMO-3 — Service visites : créneaux, rendez-vous, avis (`visites`)

### IMMO-24 — Créer la base visites_db

Branche : `IMMO-24-creer-la-base-visites-db` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-24-creer-la-base-visites-db

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/visites infra/mysql STRUCTURE.md
git status
git commit -m "IMMO-24 : Créer la base visites_db"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-24-creer-la-base-visites-db

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-24-creer-la-base-visites-db?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-24-creer-la-base-visites-db
git push origin --delete IMMO-24-creer-la-base-visites-db
```

### IMMO-25 — Créneaux de disponibilité des agents

Branche : `IMMO-25-creneaux-de-disponibilite-des-agents` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-25-creneaux-de-disponibilite-des-agents

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/visites frontend/src/features/visites STRUCTURE.md
git status
git commit -m "IMMO-25 : Créneaux de disponibilité des agents"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-25-creneaux-de-disponibilite-des-agents

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-25-creneaux-de-disponibilite-des-agents?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-25-creneaux-de-disponibilite-des-agents
git push origin --delete IMMO-25-creneaux-de-disponibilite-des-agents
```

### IMMO-26 — Réservation, confirmation, annulation et report

Branche : `IMMO-26-reservation-confirmation-annulation` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-26-reservation-confirmation-annulation

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/visites frontend/src/features/visites STRUCTURE.md
git status
git commit -m "IMMO-26 : Réservation, confirmation, annulation et report"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-26-reservation-confirmation-annulation

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-26-reservation-confirmation-annulation?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-26-reservation-confirmation-annulation
git push origin --delete IMMO-26-reservation-confirmation-annulation
```

### IMMO-27 — Calendrier des visites pour l'agence

Branche : `IMMO-27-calendrier-des-visites-pour-l-agence` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-27-calendrier-des-visites-pour-l-agence

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/visites frontend/src/features/visites STRUCTURE.md
git status
git commit -m "IMMO-27 : Calendrier des visites pour l'agence"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-27-calendrier-des-visites-pour-l-agence

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-27-calendrier-des-visites-pour-l-agence?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-27-calendrier-des-visites-pour-l-agence
git push origin --delete IMMO-27-calendrier-des-visites-pour-l-agence
```

### IMMO-28 — Bon de visite en PDF

Branche : `IMMO-28-bon-de-visite-en-pdf` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-28-bon-de-visite-en-pdf

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/visites frontend/src/features/visites STRUCTURE.md
git status
git commit -m "IMMO-28 : Bon de visite en PDF"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-28-bon-de-visite-en-pdf

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-28-bon-de-visite-en-pdf?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-28-bon-de-visite-en-pdf
git push origin --delete IMMO-28-bon-de-visite-en-pdf
```

### IMMO-29 — Avis après visite

Branche : `IMMO-29-avis-apres-visite` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-29-avis-apres-visite

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/visites frontend/src/features/visites STRUCTURE.md
git status
git commit -m "IMMO-29 : Avis après visite"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-29-avis-apres-visite

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-29-avis-apres-visite?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-29-avis-apres-visite
git push origin --delete IMMO-29-avis-apres-visite
```

### IMMO-30 — Dockerfile du service

Branche : `IMMO-30-dockerfile-du-service` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-30-dockerfile-du-service

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/visites STRUCTURE.md
git status
git commit -m "IMMO-30 : Dockerfile du service"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-30-dockerfile-du-service

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-30-dockerfile-du-service?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-30-dockerfile-du-service
git push origin --delete IMMO-30-dockerfile-du-service
```

### IMMO-31 — Tests du service

Branche : `IMMO-31-tests-du-service` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-31-tests-du-service

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/visites STRUCTURE.md
git status
git commit -m "IMMO-31 : Tests du service"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-31-tests-du-service

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-31-tests-du-service?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-31-tests-du-service
git push origin --delete IMMO-31-tests-du-service
```


## IMMO-4 — Service paiements : locations, contrats, prélèvements (`paiements`)

### IMMO-32 — Créer la base paiements_db

Branche : `IMMO-32-creer-la-base-paiements-db` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-32-creer-la-base-paiements-db

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/paiements infra/mysql STRUCTURE.md
git status
git commit -m "IMMO-32 : Créer la base paiements_db"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-32-creer-la-base-paiements-db

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-32-creer-la-base-paiements-db?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-32-creer-la-base-paiements-db
git push origin --delete IMMO-32-creer-la-base-paiements-db
```

### IMMO-33 — Enregistrement de la carte (tokenisation)

Branche : `IMMO-33-enregistrement-de-la-carte` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-33-enregistrement-de-la-carte

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/paiements frontend/src/features/paiements STRUCTURE.md
git status
git commit -m "IMMO-33 : Enregistrement de la carte (tokenisation)"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-33-enregistrement-de-la-carte

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-33-enregistrement-de-la-carte?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-33-enregistrement-de-la-carte
git push origin --delete IMMO-33-enregistrement-de-la-carte
```

### IMMO-34 — Location courte : prélèvement au checkout

Branche : `IMMO-34-location-courte-prelevement` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-34-location-courte-prelevement

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/paiements frontend/src/features/paiements STRUCTURE.md
git status
git commit -m "IMMO-34 : Location courte : prélèvement au checkout"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-34-location-courte-prelevement

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-34-location-courte-prelevement?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-34-location-courte-prelevement
git push origin --delete IMMO-34-location-courte-prelevement
```

### IMMO-35 — Location longue : prélèvement mensuel

Branche : `IMMO-35-location-longue-prelevement-mensuel` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-35-location-longue-prelevement-mensuel

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/paiements frontend/src/features/paiements STRUCTURE.md
git status
git commit -m "IMMO-35 : Location longue : prélèvement mensuel"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-35-location-longue-prelevement-mensuel

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-35-location-longue-prelevement-mensuel?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-35-location-longue-prelevement-mensuel
git push origin --delete IMMO-35-location-longue-prelevement-mensuel
```

### IMMO-36 — Contrat et signature électronique

Branche : `IMMO-36-contrat-et-signature-electronique` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-36-contrat-et-signature-electronique

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/paiements frontend/src/features/paiements STRUCTURE.md
git status
git commit -m "IMMO-36 : Contrat et signature électronique"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-36-contrat-et-signature-electronique

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-36-contrat-et-signature-electronique?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-36-contrat-et-signature-electronique
git push origin --delete IMMO-36-contrat-et-signature-electronique
```

### IMMO-37 — Factures PDF

Branche : `IMMO-37-factures-pdf` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-37-factures-pdf

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/paiements frontend/src/features/paiements STRUCTURE.md
git status
git commit -m "IMMO-37 : Factures PDF"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-37-factures-pdf

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-37-factures-pdf?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-37-factures-pdf
git push origin --delete IMMO-37-factures-pdf
```

### IMMO-38 — Dockerfile du service

Branche : `IMMO-38-dockerfile-du-service` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-38-dockerfile-du-service

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/paiements STRUCTURE.md
git status
git commit -m "IMMO-38 : Dockerfile du service"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-38-dockerfile-du-service

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-38-dockerfile-du-service?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-38-dockerfile-du-service
git push origin --delete IMMO-38-dockerfile-du-service
```

### IMMO-39 — Tests du service

Branche : `IMMO-39-tests-du-service` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-39-tests-du-service

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/paiements STRUCTURE.md
git status
git commit -m "IMMO-39 : Tests du service"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-39-tests-du-service

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-39-tests-du-service?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-39-tests-du-service
git push origin --delete IMMO-39-tests-du-service
```


## IMMO-5 — Service notifications : emails et rappels (`notifications`)

### IMMO-40 — Créer la base notifications_db

Branche : `IMMO-40-creer-la-base-notifications-db` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-40-creer-la-base-notifications-db

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/notifications infra/mysql STRUCTURE.md
git status
git commit -m "IMMO-40 : Créer la base notifications_db"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-40-creer-la-base-notifications-db

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-40-creer-la-base-notifications-db?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-40-creer-la-base-notifications-db
git push origin --delete IMMO-40-creer-la-base-notifications-db
```

### IMMO-41 — Écouter les événements RabbitMQ

Branche : `IMMO-41-ecouter-les-evenements-rabbitmq` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-41-ecouter-les-evenements-rabbitmq

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/auth services/visites services/paiements services/notifications infra/rabbitmq STRUCTURE.md
git status
git commit -m "IMMO-41 : Écouter les événements RabbitMQ"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-41-ecouter-les-evenements-rabbitmq

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-41-ecouter-les-evenements-rabbitmq?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-41-ecouter-les-evenements-rabbitmq
git push origin --delete IMMO-41-ecouter-les-evenements-rabbitmq
```

### IMMO-42 — Envoi des emails automatiques

Branche : `IMMO-42-envoi-des-emails-automatiques` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-42-envoi-des-emails-automatiques

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/notifications STRUCTURE.md
git status
git commit -m "IMMO-42 : Envoi des emails automatiques"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-42-envoi-des-emails-automatiques

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-42-envoi-des-emails-automatiques?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-42-envoi-des-emails-automatiques
git push origin --delete IMMO-42-envoi-des-emails-automatiques
```

### IMMO-43 — Rappel 24h avant la visite

Branche : `IMMO-43-rappel-24h-avant-la-visite` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-43-rappel-24h-avant-la-visite

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/visites services/notifications STRUCTURE.md
git status
git commit -m "IMMO-43 : Rappel 24h avant la visite"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-43-rappel-24h-avant-la-visite

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-43-rappel-24h-avant-la-visite?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-43-rappel-24h-avant-la-visite
git push origin --delete IMMO-43-rappel-24h-avant-la-visite
```

### IMMO-44 — Ajout à Google Calendar

Branche : `IMMO-44-ajout-a-google-calendar` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-44-ajout-a-google-calendar

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/notifications STRUCTURE.md
git status
git commit -m "IMMO-44 : Ajout à Google Calendar"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-44-ajout-a-google-calendar

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-44-ajout-a-google-calendar?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-44-ajout-a-google-calendar
git push origin --delete IMMO-44-ajout-a-google-calendar
```

### IMMO-45 — Dockerfile du service

Branche : `IMMO-45-dockerfile-du-service` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-45-dockerfile-du-service

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/notifications STRUCTURE.md
git status
git commit -m "IMMO-45 : Dockerfile du service"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-45-dockerfile-du-service

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-45-dockerfile-du-service?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-45-dockerfile-du-service
git push origin --delete IMMO-45-dockerfile-du-service
```

### IMMO-46 — Tests du service

Branche : `IMMO-46-tests-du-service` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-46-tests-du-service

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/notifications STRUCTURE.md
git status
git commit -m "IMMO-46 : Tests du service"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-46-tests-du-service

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-46-tests-du-service?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-46-tests-du-service
git push origin --delete IMMO-46-tests-du-service
```


## IMMO-6 — Infrastructure commune : Docker Compose, Gateway, CI, supervision (`infra`)

### IMMO-47 — Le docker-compose.yml unique

Branche : `IMMO-47-le-docker-compose-yml-unique` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-47-le-docker-compose-yml-unique

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add docker-compose.microservices.yml infra/rabbitmq STRUCTURE.md
git status
git commit -m "IMMO-47 : Le docker-compose.yml unique"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-47-le-docker-compose-yml-unique

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-47-le-docker-compose-yml-unique?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-47-le-docker-compose-yml-unique
git push origin --delete IMMO-47-le-docker-compose-yml-unique
```

### IMMO-48 — API Gateway avec Traefik

Branche : `IMMO-48-api-gateway-avec-traefik` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-48-api-gateway-avec-traefik

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add docker-compose.microservices.yml infra/traefik STRUCTURE.md
git status
git commit -m "IMMO-48 : API Gateway avec Traefik"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-48-api-gateway-avec-traefik

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-48-api-gateway-avec-traefik?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-48-api-gateway-avec-traefik
git push origin --delete IMMO-48-api-gateway-avec-traefik
```

### IMMO-49 — Secrets dans .env

Branche : `IMMO-49-secrets-dans-env` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-49-secrets-dans-env

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/auth services/biens services/visites services/paiements services/notifications docker-compose.microservices.yml .env.example STRUCTURE.md
git status
git commit -m "IMMO-49 : Secrets dans .env"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-49-secrets-dans-env

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-49-secrets-dans-env?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-49-secrets-dans-env
git push origin --delete IMMO-49-secrets-dans-env
```

### IMMO-50 — Pipeline CI Jenkins

Branche : `IMMO-50-pipeline-ci-jenkins` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-50-pipeline-ci-jenkins

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add Jenkinsfile Dockerfile.jenkins STRUCTURE.md
git status
git commit -m "IMMO-50 : Pipeline CI Jenkins"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-50-pipeline-ci-jenkins

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-50-pipeline-ci-jenkins?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-50-pipeline-ci-jenkins
git push origin --delete IMMO-50-pipeline-ci-jenkins
```

### IMMO-51 — Supervision Prometheus et Grafana

Branche : `IMMO-51-supervision-prometheus-et-grafana` · État : **À faire**

```bash
# 1. Partir d'un main à jour
git checkout main
git pull origin main

# 2. Créer la branche et aller dessus
git checkout -b IMMO-51-supervision-prometheus-et-grafana

# 3. Après le travail : voir ce qui a changé
git status
git diff

# 4. Ajouter uniquement les dossiers du ticket, puis commiter
git add services/notifications docker-compose.microservices.yml infra/prometheus infra/grafana STRUCTURE.md
git status
git commit -m "IMMO-51 : Supervision Prometheus et Grafana"

# 5. Si main a avancé pendant le travail : le récupérer dans la branche
git fetch origin
git merge origin/main

# 6. Pousser la branche (-u seulement au premier push)
git push -u origin IMMO-51-supervision-prometheus-et-grafana

# 7. Ouvrir la pull request vers main
#    https://github.com/ouss4mva/immobilier/compare/main...IMMO-51-supervision-prometheus-et-grafana?expand=1

# 8. Après la fusion sur GitHub : revenir sur main, récupérer, supprimer la branche
git checkout main
git pull origin main
git branch -d IMMO-51-supervision-prometheus-et-grafana
git push origin --delete IMMO-51-supervision-prometheus-et-grafana
```

