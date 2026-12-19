"""
Associe des photos de maisons (Houses Dataset, Ahmed et Moustafa 2016) aux biens de biens_demo_maroc.csv.

Usage :
    python construire_images.py <dossier Houses-dataset> <biens_demo_maroc.csv> <dossier de sortie>

Sortie :
    <sortie>/images/maison_001_facade.jpg ...   (photos redimensionnees, partagees entre les biens)
    <sortie>/photos_biens_demo_maroc.csv        (une ligne par photo et par bien)

Regles (simples) :
- villa           : facade + chambre + cuisine + salle de bain (4 photos)
- appartement/studio : chambre + cuisine + salle de bain (3 photos, pas de facade car
                       la facade d'une maison individuelle ne correspond pas a un appartement)
- terrain, bureau : aucune photo (rien de correspondant dans le dataset)
- Le choix de la maison se fait par nombre de chambres proche, puis par niveau de prix proche.
"""
import csv
import os
import random
import sys
from collections import Counter, defaultdict

from PIL import Image

GRAINE = 42
LARGEUR_MAX = 800
QUALITE_JPEG = 78
MIN_CANDIDATS = 30

CREDIT = "Houses Dataset, Ahmed et Moustafa, 2016 (photos de maisons en Californie, demo uniquement)"

# nom du fichier source -> (nom court dans notre sortie, libelle du type de photo)
PHOTOS = {
    "frontal": ("facade", "facade"),
    "bedroom": ("chambre", "chambre"),
    "kitchen": ("cuisine", "cuisine"),
    "bathroom": ("salle_de_bain", "salle_de_bain"),
}
ORDRE_VILLA = ["frontal", "bedroom", "kitchen", "bathroom"]
ORDRE_APPART = ["bedroom", "kitchen", "bathroom"]


def lire_maisons(dossier):
    """Retourne une liste de maisons : id, chambres, prix en USD."""
    chemin = os.path.join(dossier, "Houses Dataset", "HousesInfo.txt")
    maisons = []
    with open(chemin, encoding="utf-8") as f:
        for numero, ligne in enumerate(f, start=1):
            parties = ligne.split()
            if len(parties) < 5:
                continue
            maisons.append({"id": numero, "chambres": int(float(parties[0])), "prix": float(parties[4])})
    return maisons


def choisir_maison(bien, rang_prix, maisons, rng):
    """Choisit une maison : chambres proches, puis niveau de prix proche."""
    cible = min(int(bien["nb_chambres"] or 1), 6)
    tolerance = 0
    while True:
        candidats = [m for m in maisons if abs(min(m["chambres"], 6) - cible) <= tolerance]
        if len(candidats) >= MIN_CANDIDATS or tolerance >= 5:
            break
        tolerance += 1
    candidats.sort(key=lambda m: m["prix"])
    # position de la maison dans la liste triee = son niveau de prix (0 a 1)
    n = len(candidats)
    proches = sorted(range(n), key=lambda i: abs(i / max(n - 1, 1) - rang_prix))[:3]
    return candidats[rng.choice(proches)]


def preparer_image(source, destination):
    if os.path.exists(destination):
        return
    with Image.open(source) as im:
        im = im.convert("RGB")
        if im.width > LARGEUR_MAX:
            hauteur = round(im.height * LARGEUR_MAX / im.width)
            im = im.resize((LARGEUR_MAX, hauteur), Image.LANCZOS)
        im.save(destination, "JPEG", quality=QUALITE_JPEG, optimize=True, progressive=True)


def main(dossier_maisons, fichier_biens, dossier_sortie):
    rng = random.Random(GRAINE)
    maisons = lire_maisons(dossier_maisons)
    dossier_photos = os.path.join(dossier_sortie, "images")
    os.makedirs(dossier_photos, exist_ok=True)

    with open(fichier_biens, encoding="utf-8", newline="") as f:
        biens = list(csv.DictReader(f))

    # niveau de prix de chaque bien (0 = moins cher, 1 = plus cher) dans son groupe type + transaction
    groupes = defaultdict(list)
    for b in biens:
        if b["type_bien"] in ("villa", "appartement", "studio"):
            groupes[(b["type_bien"], b["transaction"])].append(b)
    rang = {}
    for liste in groupes.values():
        liste.sort(key=lambda b: float(b["prix"]))
        for i, b in enumerate(liste):
            rang[b["reference"]] = i / max(len(liste) - 1, 1)

    lignes = []
    utilisees = Counter()
    sans_photo = Counter()
    for b in biens:
        if b["reference"] not in rang:
            sans_photo[b["type_bien"]] += 1
            continue
        maison = choisir_maison(b, rang[b["reference"]], maisons, rng)
        utilisees[maison["id"]] += 1
        ordre = ORDRE_VILLA if b["type_bien"] == "villa" else ORDRE_APPART
        for position, nom_source in enumerate(ordre, start=1):
            court, libelle = PHOTOS[nom_source]
            fichier = f"maison_{maison['id']:03d}_{court}.jpg"
            source = os.path.join(dossier_maisons, "Houses Dataset", f"{maison['id']}_{nom_source}.jpg")
            preparer_image(source, os.path.join(dossier_photos, fichier))
            lignes.append({
                "reference": b["reference"],
                "ordre": position,
                "type_photo": libelle,
                "fichier": f"images/{fichier}",
                "couverture": 1 if position == 1 else 0,
                "credit": CREDIT,
            })

    chemin_csv = os.path.join(dossier_sortie, "photos_biens_demo_maroc.csv")
    with open(chemin_csv, "w", encoding="utf-8", newline="") as f:
        w = csv.DictWriter(f, fieldnames=["reference", "ordre", "type_photo", "fichier", "couverture", "credit"])
        w.writeheader()
        w.writerows(lignes)

    nb_biens = len({l["reference"] for l in lignes})
    print(f"Biens avec photos : {nb_biens} | lignes photos : {len(lignes)}")
    print(f"Biens sans photo : {dict(sans_photo)}")
    print(f"Maisons utilisees : {len(utilisees)} sur {len(maisons)} | maximum de biens par maison : {max(utilisees.values())}")
    print(f"Fichiers images : {len(os.listdir(dossier_photos))}")


if __name__ == "__main__":
    if len(sys.argv) != 4:
        print(__doc__)
        sys.exit(1)
    main(*sys.argv[1:])
