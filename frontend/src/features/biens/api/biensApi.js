// Rôle : appels HTTP vers le service biens (annonces, recherche, médias, 3D, description).
// Réutilise le client existant src/api/axios.js (repris de Projet-devops/frontend).
// Tickets Jira : IMMO-16, IMMO-17, IMMO-18, IMMO-19, IMMO-20, IMMO-21
import api from '../../../api/axios'

// Retire les filtres vides : l'API ne reçoit que les filtres réellement choisis.
function filtresRemplis(filtres) {
  return Object.fromEntries(
    Object.entries(filtres).filter(([, valeur]) => valeur !== undefined && valeur !== null && valeur !== ''),
  )
}

/**
 * Recherche filtrée dans le catalogue (IMMO-17).
 * Filtres possibles : transaction (location | vente | location_courte | location_longue), ville, quartier,
 * prix_min, prix_max, surface_min, surface_max, chambres_min, ascenseur, parking, piscine (1 = coché).
 * Renvoie { data: [biens], meta: { current_page, last_page, total }, links }.
 */
export async function rechercherBiens(filtres, page = 1) {
  const reponse = await api.get('/api/biens/recherche', { params: { ...filtresRemplis(filtres), page } })
  return reponse.data
}

const biensApi = { rechercherBiens }

export default biensApi
