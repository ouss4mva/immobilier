# Service biens

API des annonces immobilières (Laravel 13, PHP 8.4) : recherche, carte, photos, description automatique.
Structure complète du projet : `../../STRUCTURE.md`.

## Lancer le service avec Docker (IMMO-22, IMMO-47)

Trois conteneurs, une seule image (`Dockerfile`) :

| Service | Rôle |
|---|---|
| `app` | API web (Apache, port 8080 dans le conteneur, `http://localhost:8010` sur la machine) ; applique les migrations au démarrage |
| `queue` | file d'attente : `php artisan queue:work --tries=3 --timeout=90` (descriptions automatiques) |
| `biens_db` | MySQL 8, base `biens_db` |

Volumes : `biens_db_data` (la base) et `biens_photos` (les photos, `storage/app/public` dans le conteneur).
Les photos sont servies par l'API (`/api/biens/fichiers/…`) : pas besoin de `php artisan storage:link`.

```bash
cd services/biens
cp .env.docker.example .env.docker     # puis remplir les valeurs (voir ci-dessous)
docker compose up --build -d
docker compose ps                      # app doit être « healthy »
curl http://localhost:8010/up          # santé : Laravel et la base répondent
```

Variables à remplir dans `.env.docker` (jamais dans Git, jamais copiées dans l'image) :

| Variable | Valeur |
|---|---|
| `APP_KEY` | `docker compose run --rm --no-deps app php artisan key:generate --show` |
| `DB_PASSWORD` = `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD` | mots de passe de la base (les deux premiers identiques) |
| `AUTH_JWT_PUBLIC_KEY` | clé publique RSA du service auth, sur une ligne (`\n` entre les lignes du PEM), entre guillemets |
| `GEMINI_API_KEY` | clé Gemini (aistudio.google.com) ; vide = descriptions par le modèle de phrases |

`docker compose down` garde la base et les photos ; `docker compose down -v` les efface.

## Importer les données de démonstration (une seule fois)

Les 1 800 biens (`database/data/biens_demo_maroc.csv`) et leurs photos ne sont **pas** importés au démarrage.
Les photos (`database/seeders/data/photos/images/`, 92 Mo, hors Git) ne sont pas dans l'image : elles sont montées
en lecture seule le temps de l'import (récupération : `database/seeders/data/photos/README.md`).

```bash
cd services/biens
docker compose run --rm -e APP_ENV=local \
  -v ./database/seeders/data/photos/images:/var/www/html/database/seeders/data/photos/images:ro \
  app php artisan db:seed --force
```

- Sous Windows avec Git Bash, précéder la commande de `MSYS_NO_PATHCONV=1` (sinon Git Bash transforme
  `/var/www/…` en chemin Windows et les photos sont introuvables).
- `APP_ENV=local` pour cette commande seulement : les seeders de démonstration refusent de tourner en production.
- Relançable sans doublons. Pour n'importer que les photos des N premiers biens : ajouter `-e PHOTOS_LIMIT=N`
  (tous : environ 270 Mo dans le volume `biens_photos`).
- Les descriptions des biens de démonstration s'écrivent ensuite par paquets :
  `docker compose exec queue php artisan biens:generer-descriptions --limit=20`.

## Tests

Les tests utilisent MySQL (base `biens_test`) et les paquets de développement, absents de l'image :
voir `../../STRUCTURE.md` (IMMO-23).
