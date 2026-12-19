// Rôle : formulaire de modification d'un bien : valeurs de départ lues sur la fiche,
// puis corps de la requête PATCH avec les seuls champs changés.
// Ticket Jira : IMMO-16 (modification d'une annonce)
//
// Les noms des champs sont les mêmes qu'à la création (formulaireBien.js) : « caracteristiques.surface »…
// La description et les photos ne sont pas ici : elles se modifient sur la fiche du bien.
import { EQUIPEMENTS_BIEN, estAffiche, NOMBRES } from './formulaireBien'

const CARACTERISTIQUES = ['surface', 'nb_chambres', 'nb_salles_bain', 'nb_voyageurs_max', 'etage', 'etat', 'anciennete', 'annee_construction']
const LOCALISATION = ['ville', 'quartier', 'adresse', 'latitude', 'longitude']
const EQUIPEMENTS = EQUIPEMENTS_BIEN.map(({ nom }) => `caracteristiques.${nom}`)

// Une valeur inconnue (null) devient un champ vide ; un nombre devient du texte, comme dans un champ de saisie.
const enTexte = (valeur) => (valeur === null || valeur === undefined ? '' : String(valeur))

/** Valeurs du formulaire à partir de la fiche renvoyée par l'API (GET /api/biens/{id}). */
export function valeursDepuisBien(bien) {
  const valeurs = {
    titre: bien.titre,
    type_bien: bien.type_bien,
    transaction: bien.transaction,
    prix: enTexte(bien.prix),
    statut: bien.statut,
  }
  for (const champ of CARACTERISTIQUES) valeurs[`caracteristiques.${champ}`] = enTexte(bien.caracteristiques?.[champ])
  // Un équipement garde sa valeur exacte (true, false ou null) : la case est cochée seulement pour true.
  for (const nom of EQUIPEMENTS) valeurs[nom] = bien.caracteristiques?.[nom.split('.')[1]] ?? null
  for (const champ of LOCALISATION) valeurs[`localisation.${champ}`] = enTexte(bien.localisation?.[champ])
  return valeurs
}

// Range la valeur sous son groupe : « caracteristiques.surface » → corps.caracteristiques.surface.
function ranger(corps, nom, valeur) {
  const [groupe, champ] = nom.split('.')
  if (champ) corps[groupe] = { ...corps[groupe], [champ]: valeur }
  else corps[groupe] = valeur
}

/**
 * Corps de PATCH /api/biens/{id} : seuls les champs changés sont envoyés. Un champ vidé vaut null (« non renseigné »).
 * Un champ devenu caché (le bien devient un terrain : plus de chambres) est vidé s'il avait une valeur.
 * Un équipement décoché qui était « oui » devient « non » (false) ; sinon une case non cochée ne change rien.
 */
export function modificationsVersApi(depart, valeurs) {
  const corps = {}

  for (const [nom, valeur] of Object.entries(valeurs)) {
    if (EQUIPEMENTS.includes(nom)) {
      if ((valeur === true) !== (depart[nom] === true)) ranger(corps, nom, valeur === true)
    } else if (!estAffiche(nom, valeurs)) {
      if (depart[nom] !== '') ranger(corps, nom, null)
    } else if (valeur !== depart[nom]) {
      ranger(corps, nom, valeur === '' ? null : NOMBRES.includes(nom) ? Number(valeur) : valeur)
    }
  }

  return corps
}
