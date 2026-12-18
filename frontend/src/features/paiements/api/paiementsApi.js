// Rôle : appels HTTP vers le service paiements (cartes, locations, contrats, factures).
// Réutilise le client partagé src/shared/api/axios.js.
// Tickets Jira : IMMO-33, IMMO-34, IMMO-35, IMMO-36, IMMO-37
import api from '../../../shared/api/axios'

// Les fonctions d'appel seront ajoutées ici, ticket par ticket.
const paiementsApi = { api }

export default paiementsApi
