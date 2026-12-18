# Modèles 3D et photo 360° de démonstration

Ticket Jira : IMMO-20

Ce guide explique comment préparer des vues 3D et une photo 360° pour la démonstration du site.

Aucun fichier `.glb` ni aucune photo 360° n'est enregistré dans Git :
- ces fichiers sont lourds ;
- leur licence doit être vérifiée une par une.

Le seul `.glb` présent dans le dépôt est le petit modèle des tests : `services/biens/tests/fixtures/maison.glb` (2,5 Ko).

## 1. Télécharger 3 à 5 modèles sur Sketchfab

1. Sur <https://sketchfab.com>, cherchez par exemple `apartment interior`, `living room` ou `house exterior`.
2. Dans les filtres, cochez **Downloadable**.
3. Dans **License**, gardez seulement :
   - **CC0** (domaine public) ;
   - **CC Attribution** (CC BY).

   N'utilisez **jamais** un modèle sous une autre licence :
   - **NonCommercial (NC)** : interdit l'usage commercial, or un site d'annonces est un usage commercial ;
   - **NoDerivatives (ND)** : interdit les modifications, or on allège le fichier ;
   - **Standard** ou **Editorial** : licences Sketchfab, que l'API refuse de toute façon.
4. Sur la page du modèle, cliquez sur **Download 3D Model** et choisissez le format **GLB**.
5. Notez tout de suite trois informations, qui iront dans `credits.json` (étape 5) :
   - le nom de l'auteur ;
   - la licence ;
   - l'adresse de la page du modèle.

   Une licence CC BY oblige à citer l'auteur. Le site affiche « Modèle de &lt;auteur&gt; (&lt;licence&gt;) » sous la visionneuse.

## 2. Alléger chaque modèle (30 Mo maximum)

L'API refuse un fichier de plus de 30 Mo. Allégez chaque modèle avec gltf-transform :

```bash
npx @gltf-transform/cli optimize entree.glb sortie.glb
```

Cette commande :
- simplifie la géométrie ;
- fusionne les objets ;
- compresse les maillages (Meshopt) et les textures.

Vérifiez ensuite la taille du fichier obtenu (`ls -l sortie.glb`). S'il dépasse encore 30 Mo, réduisez la taille des textures :

```bash
npx @gltf-transform/cli optimize entree.glb sortie.glb --texture-size 2048
```

## 3. Générer le plan 2D vu de dessus (Blender)

Le plan 2D est une image PNG ou JPEG de la pièce vue d'en haut.

1. Ouvrez Blender et importez le modèle : **File → Import → glTF 2.0 (.glb/.gltf)**.
2. Si le modèle a un plafond, masquez-le avec l'icône en forme d'œil dans la liste des objets. Sinon, la vue de dessus ne montrerait que le toit.
3. Ajoutez une caméra : **Add → Camera**.
4. Dans les propriétés de la caméra, passez **Type** sur **Orthographic**. Réglez **Orthographic Scale** pour que tout le logement entre dans le cadre.
5. Placez la caméra au-dessus du logement, tournée vers le bas : **Rotation** à 0, 0, 0 et **Location Z** assez haut, par exemple 20.
6. Pour vérifier le cadrage, regardez par la caméra (touche **0** du pavé numérique).
7. Dans **Render Properties** :
   - choisissez le moteur **Workbench**, qui donne un rendu net et rapide ;
   - dans **Output Properties**, réglez la résolution, par exemple 1600 × 1200.
8. Faites le rendu avec **Render → Render Image** (F12), puis enregistrez-le : **Image → Save As** → `plan.png`.
9. Sur la fiche du bien, envoyez `plan.png` dans le panneau **Photos et plans de l'annonce**, en type **Plans 2D**.

## 4. Trouver une photo 360° gratuite

La photo 360° doit être :
- **équirectangulaire**, c'est-à-dire exactement **2 fois plus large que haute** (par exemple 4096 × 2048) ;
- au format **JPEG** ;
- de **15 Mo** au plus.

Source conseillée : **Poly Haven**, <https://polyhaven.com/hdris>. Toutes ses images sont en **CC0**.
1. Choisissez une image extérieure, par exemple une rue ou un jardin.
2. Téléchargez la version **JPG** (« Tonemapped ») en **4K**, qui fait 4096 × 2048.
3. Vérifiez la licence sur la page de l'image avant de l'utiliser.

D'autres sources sont possibles, comme Wikimedia Commons. Vérifiez alors la licence de **chaque** image et gardez seulement CC0 ou CC BY. Avec CC BY, notez l'auteur.

Envoyez ensuite la photo depuis la fiche du bien :
- ouvrez le panneau **Vues 3D et photo 360°** ;
- cliquez sur **Ajouter une photo 360°**.

Elle sert de vue extérieure quand le bien n'a pas de modèle 3D extérieur publié.

## 5. Charger les modèles avec le seeder

1. Copiez les fichiers `.glb` allégés dans `services/biens/storage/app/demo-3d/`. Ce dossier est ignoré par Git.
2. Dans le même dossier, créez `credits.json`, avec une entrée par fichier :

   ```json
   {
     "salon.glb": {
       "auteur": "Jane Doe",
       "licence": "CC-BY",
       "url": "https://sketchfab.com/3d-models/salon-moderne-0123456789abcdef",
       "type": "interieur"
     },
     "facade.glb": {
       "auteur": "John Smith",
       "licence": "CC0",
       "type": "exterieur"
     }
   }
   ```

   Les champs :
   - `licence` vaut `CC0`, `CC-BY` ou `propre` (modèle réalisé par l'agence) ;
   - `type` vaut `interieur` ou `exterieur`. S'il manque, le modèle est une vue intérieure ;
   - `url` est facultatif.
3. Lancez le seeder dans le service biens. Il ne tourne qu'en local (`APP_ENV=local`) :

   ```bash
   php artisan db:seed --class=Modele3dDemoSeeder
   ```

Ce que fait le seeder :
- Il rattache chaque fichier à une annonce différente : les annonces disponibles les plus récentes qui n'ont pas encore de modèle 3D.
- Il publie les modèles directement.
- Il ignore, avec un message, tout fichier qui n'est pas un vrai `.glb` ou dont le crédit est incomplet.
- Si le dossier est vide, il ne fait rien et le dit.

## Rappel : limites des envois

| Fichier | Format | Poids maximal | Remarque |
|---|---|---|---|
| Modèle 3D | `.glb` (le fichier doit commencer par `glTF`) | 30 Mo | Crédit de l'auteur obligatoire |
| Photo 360° | JPEG, largeur = 2 × hauteur | 15 Mo | Réduite à 4096 px de large ; une seule par bien |
| Photo ou plan 2D | JPEG, PNG ou WebP | 5 Mo | Voir IMMO-19 |

Pour que PHP accepte ces tailles, le service doit utiliser `services/biens/php/uploads.ini`. Sans ce fichier, PHP s'arrête à 2 Mo. Son branchement dans le Dockerfile est prévu dans IMMO-22.
