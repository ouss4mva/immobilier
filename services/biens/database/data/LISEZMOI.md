# Données de démonstration du service biens (IMMO-15)

`biens_demo_maroc.csv` : 1 800 annonces (1 198 ventes, 302 locations au mois, 300 locations à la nuit).
Le fichier est copié tel quel : ne pas le modifier, il est relu par `BiensDemoMarocSeeder`.

Import : `php artisan migrate:fresh --seed`, en local seulement. Le seeder peut être relancé : il n'ajoute
que les références absentes (la référence est unique). Les biens n'ont pas d'agent responsable
(`agent_id` vide) et ont le statut `disponible`. L'application sert une seule agence : il n'y a pas de colonne agence.

## Colonne du CSV → colonne de la table

Une cellule vide devient `NULL`, jamais 0 ni « non ». Une valeur inattendue arrête l'import, avec le numéro de la ligne.

| CSV | Table | Conversion |
| --- | --- | --- |
| reference, source, id_source | biens | telles quelles ; `reference` est unique |
| type_bien, titre, description, prix | biens | telles quelles |
| transaction | biens.transaction | `location` → `location_longue` ; `vente` et `location_courte` inchangées |
| mode_description, statut_description | biens | telles quelles (`manuel`/`redigee` ou `auto`/`a_generer`) |
| surface, nb_chambres, nb_salles_bain, nb_voyageurs_max, etage | caracteristiques | telles quelles ; la surface des locations à la nuit est une estimation |
| ascenseur, parking, piscine, jardin, terrasse | caracteristiques | 1 → oui, 0 → non, vide → NULL |
| etat | caracteristiques.etat | Nouveau → `neuf`, Bon état → `bon_etat`, À rénover → `a_renover` |
| anciennete, annee_construction | caracteristiques | telles quelles (tranche « 10-20 ans », année) ; jamais remplies ensemble |
| ville, quartier, latitude, longitude | localisations | telles quelles ; il n'y a pas de table de quartiers, les coordonnées du CSV sont gardées |

## Colonnes ignorées

| Colonne | Raison |
| --- | --- |
| periodicite | déduite de la transaction ; le seeder vérifie qu'elle est cohérente (`nuit`, `mois` ou vide) |
| prix_vente_origine | remplie seulement pour les locations au mois : prix de vente d'origine, pas une donnée de l'annonce |
| caution | relève des contrats de location (IMMO-4) |
| nb_pieces, nb_etages | aucun filtre ni écran ne les utilise |
| precision_geo | servirait à remplacer les coordonnées par le centre du quartier : pas de table de quartiers |
| zone_terrain, titre_foncier, viabilise, distance_centre_km | terrains seulement (150), aucun écran ; la distance se calcule depuis les coordonnées |
| rattachement | note technique du jeu d'origine |

Le dictionnaire `DICTIONNAIRE_biens_demo_maroc.md` n'a pas été fourni avec le CSV : à ajouter dans ce dossier.
