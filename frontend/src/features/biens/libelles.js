// Rôle : libellés des annonces partagés par la liste, la carte et la fiche d'un bien.
// Tickets Jira : IMMO-15, IMMO-16, IMMO-18, IMMO-19, IMMO-20

export const ETIQUETTES = {
  vente: 'À vendre',
  location_longue: 'À louer',
  location_courte: 'Location à la nuit',
}

// Complément affiché après le prix : un loyer est mensuel, une location courte se paie à la nuit.
export const UNITES_PRIX = {
  location_longue: ' / mois',
  location_courte: ' / nuit',
}

// Type de bien (valeurs de l'API, Bien::TYPES) → texte affiché dans le formulaire de création.
export const TYPES_BIEN = {
  appartement: 'Appartement',
  villa: 'Villa',
  maison: 'Maison',
  riad: 'Riad',
  studio: 'Studio',
  duplex: 'Duplex',
  terrain: 'Terrain',
  bureau: 'Bureau',
  local_commercial: 'Local commercial',
}

// Âge du bâtiment, comme dans les biens de démonstration (Caracteristique::ANCIENNETES).
// Apostrophe droite : l'API compare le texte exact.
export const ANCIENNETES = ["Moins d'un an", '1-5 ans', '5-10 ans', '10-20 ans', '20-30 ans', '30-50 ans', '50-70 ans']

// État du bien (valeurs de l'API) → texte affiché sur la fiche.
export const ETATS = {
  neuf: 'Neuf',
  bon_etat: 'Bon état',
  a_renover: 'À rénover',
}

// Vues 3D (IMMO-20) : type et statut d'un modèle, licences proposées à l'agence.
export const TYPES_MODELE = {
  interieur: 'Vue intérieure',
  exterieur: 'Vue extérieure',
}

export const STATUTS_MODELE = {
  a_valider: 'En attente de publication',
  publie: 'Publié',
}

export const LICENCES = {
  CC0: 'CC0 (domaine public)',
  'CC-BY': 'CC BY (citer l’auteur)',
  propre: 'Modèle réalisé par l’agence',
}
