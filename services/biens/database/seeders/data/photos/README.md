# Photos de démonstration des biens (IMMO-19)

Ce dossier alimente `PhotosDemoSeeder`, qui ajoute des photos à la galerie des biens de démonstration
(`biens_demo_maroc.csv`, IMMO-15).

| Fichier | Dans Git ? | Rôle |
|---|---|---|
| `photos_biens_demo_maroc.csv` | oui | Une ligne par photo : `reference` du bien, `ordre`, `type_photo`, `fichier`, `couverture` (1 = photo principale), `credit` |
| `construire_images.py` | oui | Script qui a produit `images/` et le CSV à partir du Houses Dataset |
| `images/` | **non** (environ 92 Mo, dans `.gitignore`) | 1 724 photos JPEG (800 px de large au plus) |

Le CSV donne 5 672 photos pour 1 649 biens : 4 pour une villa (façade, chambre, cuisine, salle de bain), 3 pour un
appartement ou un studio (pas de façade). Les terrains et le bureau n'ont pas de photo : l'interface affiche
une image par défaut.

## Récupérer le dossier `images/`

Au choix :

1. **Archive partagée par l'équipe** : `images_biens_demo_maroc.zip` (92 Mo). La dézipper ici, pour obtenir
   `database/seeders/data/photos/images/maison_001_facade.jpg`, etc.
2. **La reconstruire** à partir du Houses Dataset (Ahmed et Moustafa, 2016 :
   https://github.com/emanhamed/Houses-dataset) avec Python 3 et Pillow :

   ```bash
   pip install pillow
   python construire_images.py <dossier Houses-dataset> ../../../data/biens_demo_maroc.csv .
   ```

   Le script est déterministe (graine fixe) : il refait les mêmes images et le même CSV.

## Charger les photos

```bash
php artisan db:seed --class=PhotosDemoSeeder     # ou : php artisan migrate:fresh --seed
```

- En local seulement. Chaque photo passe par `MediaService`, comme un envoi de l'agence : ré-encodée (sans
  métadonnées), avec une miniature de 400 px, copiée sur le disque des médias. Pour tous les biens, comptez
  environ 270 Mo et quelques minutes.
- `PHOTOS_LIMIT=50` dans `.env` ne charge que les 50 premiers biens du CSV (vide = tous).
- Relançable sans doublon : un bien qui a déjà des photos est ignoré.

## Licence

Photos de maisons en Californie, issues d'un jeu de données de recherche : **démonstration uniquement**, jamais
en production. Le crédit (« Houses Dataset, Ahmed et Moustafa, 2016… ») est enregistré avec chaque photo (colonne
`credit` de la table medias, renvoyée par l'API) ; il n'est pas affiché sur la fiche du bien.
