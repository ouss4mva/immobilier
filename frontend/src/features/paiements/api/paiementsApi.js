// Rôle : appels HTTP vers le service paiements (cartes, locations, contrats, factures).
// Réutilise le client existant src/api/axios.js (repris de Projet-devops/frontend).
// Tickets Jira : IMMO-33, IMMO-34, IMMO-35, IMMO-36, IMMO-37
import api from '../../../api/axios'

// Les fonctions d'appel seront ajoutées ici, ticket par ticket.
const paiementsApi = { api }

export default paiementsApi
