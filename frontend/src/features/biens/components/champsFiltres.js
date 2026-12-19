// Rôle : définitions des filtres de recherche : champs de saisie, types d'annonce, unités du prix, équipements.
// Partagées par FiltresBiens (qui affiche les champs et leurs erreurs) et ListeBiensPage (erreurs des autres filtres).
// Tickets Jira : IMMO-17, IMMO-15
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

export const TRANSACTIONS = [
  { valeur: '', libelle: 'Tout' },
  { valeur: 'vente', libelle: 'Acheter' },
  { valeur: 'location_longue', libelle: 'Au mois' },
  { valeur: 'location_courte', libelle: 'À la nuit' },
]

// Unité du prix pour chaque type d'annonce. Sans unité (« Tout », ou un ancien lien « Louer » qui mélange
// la nuit et le mois), les champs de prix sont désactivés : l'API refuserait la recherche.
export const UNITES_PRIX = {
  vente: 'DH',
  location_longue: 'DH/mois',
  location_courte: 'DH/nuit',
}

export const CHAMPS_PRIX = ['prix_min', 'prix_max']

export const EQUIPEMENTS = [
  { nom: 'ascenseur', libelle: 'Ascenseur' },
  { nom: 'parking', libelle: 'Parking' },
  { nom: 'piscine', libelle: 'Piscine' },
]

// Valeurs qu'accepte l'API comme « oui » (FILTER_VALIDATE_BOOLEAN) : un lien partagé ?ascenseur=true
// doit cocher la case, sinon l'API filtrerait alors que la case paraît décochée.
export const VALEURS_COCHEES = ['1', 'true', 'on', 'yes']

export function estCoche(valeur) {
  return VALEURS_COCHEES.includes(String(valeur ?? '').trim().toLowerCase())
}

/** Filtres sans les prix : un prix saisi pour un autre type d'annonce n'aurait plus la même unité. */
export function sansPrix(filtres) {
  const copie = { ...filtres }
  CHAMPS_PRIX.forEach((nom) => delete copie[nom])
  return copie
}
