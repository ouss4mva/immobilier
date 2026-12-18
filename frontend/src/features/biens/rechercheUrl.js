// Rôle : passer des filtres à l'URL et inversement, et préparer les erreurs de validation de la recherche.
// Les filtres vivent dans l'URL (/biens?transaction=location&ascenseur=1) : une recherche se partage,
// et le bouton « retour » revient à la recherche précédente.
// Tickets Jira : IMMO-16, IMMO-17
import { CHAMPS_FILTRES } from './components/champsFiltres'

// Champs dont FiltresBiens affiche lui-même l'erreur, sous la saisie.
const CHAMPS_AVEC_ERREUR_AFFICHEE = new Set(CHAMPS_FILTRES.map(({ nom }) => nom))

// Filtres sans champ de saisie : leur erreur s'affiche dans la page, précédée de ce libellé.
const LIBELLES_SANS_CHAMP = {
  transaction: 'Louer / Acheter',
  ascenseur: 'Ascenseur',
  parking: 'Parking',
  piscine: 'Piscine',
}

// Filtres lus dans l'URL : tous les paramètres sauf le numéro de page.
export function filtresDepuisUrl(params) {
  return Object.fromEntries([...params].filter(([nom]) => nom !== 'page'))
}

// Numéro de page lu dans l'URL : 1 s'il est absent ou invalide.
export function pageDepuisUrl(params) {
  return Math.max(1, Number(params.get('page')) || 1)
}

// Paramètres d'URL pour de nouveaux filtres : les valeurs vides sont retirées.
export function urlDepuisFiltres(filtres) {
  const params = new URLSearchParams()
  Object.entries(filtres).forEach(([nom, valeur]) => {
    if (valeur !== undefined && valeur !== null && String(valeur).trim() !== '') params.set(nom, String(valeur).trim())
  })
  return params
}

// Messages de validation de l'API (422) : le premier message de chaque champ.
export function premiersMessages(erreurs = {}) {
  return Object.fromEntries(Object.entries(erreurs).map(([champ, messages]) => [champ, messages[0]]))
}

// Erreurs qu'aucun champ du formulaire n'affiche (transaction, équipements, paramètre d'un lien partagé…).
export function erreursSansChamp(erreurs) {
  return Object.entries(erreurs)
    .filter(([champ]) => !CHAMPS_AVEC_ERREUR_AFFICHEE.has(champ))
    .map(([champ, message]) => ({ champ, texte: `${LIBELLES_SANS_CHAMP[champ] ?? champ} : ${message}` }))
}
