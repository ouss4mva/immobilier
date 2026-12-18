// Rôle : champs de saisie du formulaire de filtres, partagés par FiltresBiens (qui les affiche avec leur
// message d'erreur) et ListeBiensPage (qui affiche elle-même les erreurs des autres filtres).
// Ticket Jira : IMMO-17
// avance : true range le champ dans « Plus de filtres », replié par défaut.
export const CHAMPS_FILTRES = [
  { nom: 'ville', libelle: 'Ville', type: 'text', exemple: 'Casablanca' },
  { nom: 'quartier', libelle: 'Quartier', type: 'text', exemple: 'Maârif' },
  { nom: 'prix_min', libelle: 'Prix min (DH)', type: 'number' },
  { nom: 'prix_max', libelle: 'Prix max (DH)', type: 'number' },
  { nom: 'surface_min', libelle: 'Surface min (m²)', type: 'number', avance: true },
  { nom: 'surface_max', libelle: 'Surface max (m²)', type: 'number', avance: true },
  { nom: 'chambres_min', libelle: 'Chambres min', type: 'number', avance: true },
]
