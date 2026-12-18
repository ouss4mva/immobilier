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

/**
 * Points de la carte (IMMO-18) : mêmes filtres que rechercherBiens, au plus 500 points.
 * Renvoie { data: [{ id, titre, prix, latitude, longitude }], meta: { affiches, max, tronque } }.
 */
export async function pointsCarte(filtres) {
  const reponse = await api.get('/api/biens/carte', { params: filtresRemplis(filtres) })
  return reponse.data
}

/**
 * « Autour de moi » (IMMO-18) : biens en location et disponibles dans le rayon, du plus proche au plus loin.
 * Les filtres de recherche ne s'appliquent pas ici. Renvoie une page : { data: [biens + distance_km], meta, links }.
 */
export async function autourDeMoi({ lat, lng, rayonKm, page = 1 }) {
  const reponse = await api.get('/api/biens/autour-de-moi', { params: { lat, lng, rayon_km: rayonKm, page } })
  return reponse.data
}

const biensApi = { rechercherBiens, pointsCarte, autourDeMoi }

export default biensApi
