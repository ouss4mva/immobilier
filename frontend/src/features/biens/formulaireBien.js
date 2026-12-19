// Rôle : valeurs du formulaire de création d'un bien, et leur conversion vers le corps attendu par l'API.
// Tickets Jira : IMMO-15 (un bien saisi par l'agence a les mêmes attributs que les biens de démonstration),
// IMMO-21 (description rédigée par l'agence ou générée automatiquement)
//
// Chaque champ est rangé sous son chemin dans l'API (« caracteristiques.surface ») : les erreurs 422
// de l'API utilisent les mêmes noms, on les affiche donc directement sous le bon champ.
import { estAdminDAgence } from '../../shared/utils/roles'

export const EQUIPEMENTS_BIEN = [
  { nom: 'ascenseur', libelle: 'Ascenseur' },
  { nom: 'parking', libelle: 'Parking' },
  { nom: 'piscine', libelle: 'Piscine' },
  { nom: 'jardin', libelle: 'Jardin' },
  { nom: 'terrasse', libelle: 'Terrasse' },
  { nom: 'securite', libelle: 'Sécurité' },
]

// Champs numériques : envoyés comme nombres, jamais comme texte.
export const NOMBRES = [
  'prix',
  'agent_id',
  'caracteristiques.surface',
  'caracteristiques.nb_chambres',
  'caracteristiques.nb_salles_bain',
  'caracteristiques.nb_voyageurs_max',
  'caracteristiques.etage',
  'caracteristiques.annee_construction',
  'localisation.latitude',
  'localisation.longitude',
]

// Un terrain n'a ni pièces ni étage.
const PIECES = ['caracteristiques.nb_chambres', 'caracteristiques.nb_salles_bain', 'caracteristiques.etage']

/**
 * Valeurs de départ : tout est vide, sauf le type d'annonce et la description, générée automatiquement par défaut.
 * L'admin choisit l'agent responsable (lui-même par défaut) ; un agent ne l'envoie pas : l'API le désigne d'office.
 */
export function valeursInitiales(utilisateur) {
  return {
    titre: '',
    type_bien: 'appartement',
    transaction: 'vente',
    prix: '',
    mode_description: 'auto',
    description: '',
    agent_id: estAdminDAgence(utilisateur) ? String(utilisateur.id) : '',
    'localisation.ville': '',
    'localisation.quartier': '',
    'localisation.adresse': '',
    'localisation.latitude': '',
    'localisation.longitude': '',
  }
}

/** Le champ est-il affiché pour ce type de bien et ce type d'annonce ? */
export function estAffiche(nom, valeurs) {
  // En mode automatique, la zone de texte est masquée et rien n'est envoyé : la description est générée (Gemini ou modèle de phrases).
  if (nom === 'description') return valeurs.mode_description === 'manuel'
  if (valeurs.type_bien === 'terrain' && PIECES.includes(nom)) return false
  if (nom === 'caracteristiques.nb_voyageurs_max') return valeurs.transaction === 'location_courte'
  return true
}

/**
 * Corps de la requête POST /api/biens. Un champ vide ou caché n'est pas envoyé : l'API le garde vide (null),
 * on n'invente jamais de valeur. Un équipement coché vaut true ; non coché, il reste « non renseigné ».
 */
export function versApi(valeurs, statut) {
  const corps = { statut, caracteristiques: {}, localisation: {} }

  for (const [nom, valeur] of Object.entries(valeurs)) {
    if (valeur === '' || valeur === false || valeur === undefined || !estAffiche(nom, valeurs)) continue
    const converti = NOMBRES.includes(nom) ? Number(valeur) : valeur
    const [groupe, champ] = nom.split('.')
    if (champ) corps[groupe][champ] = converti
    else corps[groupe] = converti
  }

  return corps
}

/** Erreurs 422 de l'API → { 'caracteristiques.surface': 'message', ... } (le premier message de chaque champ). */
export function erreursParChamp(erreur) {
  const erreurs = erreur.response?.status === 422 ? (erreur.response.data.errors ?? {}) : {}
  return Object.fromEntries(Object.entries(erreurs).map(([nom, messages]) => [nom, messages[0]]))
}
