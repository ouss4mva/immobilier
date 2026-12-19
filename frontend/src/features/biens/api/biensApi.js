// Rôle : appels HTTP vers le service biens (annonces, recherche, photos, description).
// Réutilise le client partagé src/shared/api/axios.js.
// Tickets Jira : IMMO-15, IMMO-16 (création, modification, suppression), IMMO-17, IMMO-18, IMMO-19, IMMO-20, IMMO-21
import api from '../../../shared/api/axios'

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
 * Renvoie { data: [{ id, titre, prix, latitude, longitude, miniature }], meta: { affiches, max, tronque } }.
 * miniature : adresse de la miniature de la photo principale, ou null (IMMO-19).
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

/**
 * Fiche d'un bien (IMMO-16, IMMO-19) : caractéristiques, localisation et photos dans leur ordre.
 * Chaque média : { id, type, url, miniature, ordre }. La photo d'ordre 0 est la photo principale.
 */
export async function detailBien(id) {
  const reponse = await api.get(`/api/biens/${id}`)
  return reponse.data.data
}

/**
 * Crée une annonce (IMMO-16, IMMO-15) : réservé aux agents et admins de l'agence.
 * corps : { titre, type_bien, transaction, prix, statut, description?, agent_id?, caracteristiques, localisation }.
 * Renvoie le bien créé, avec son id. Une erreur 422 détaille chaque champ refusé (errors).
 */
export async function creerBien(corps) {
  const reponse = await api.post('/api/biens', corps)
  return reponse.data.data
}

/**
 * Modifie une annonce (IMMO-16) : seuls les champs envoyés changent, null vide un champ.
 * Réservé aux agents et admins de l'agence (403 sinon). Une erreur 422 détaille chaque champ refusé (errors).
 */
export async function modifierBien(id, corps) {
  const reponse = await api.patch(`/api/biens/${id}`, corps)
  return reponse.data.data
}

/** Supprime une annonce avec ses caractéristiques, sa localisation et ses photos (IMMO-16). */
export async function supprimerBien(id) {
  await api.delete(`/api/biens/${id}`)
}

/**
 * Envoie UNE photo (IMMO-19). Seul le type « photo » est accepté par l'API.
 * surProgression(pourcentage) est appelée pendant l'envoi, pour la barre de progression.
 */
export async function envoyerMedia(bienId, fichier, surProgression) {
  const formulaire = new FormData()
  formulaire.append('type', 'photo')
  formulaire.append('fichier', fichier)

  const reponse = await api.post(`/api/biens/${bienId}/medias`, formulaire, {
    onUploadProgress: (evenement) => {
      if (evenement.total) surProgression?.(Math.round((evenement.loaded / evenement.total) * 100))
    },
  })
  return reponse.data.data
}

/** Nouvel ordre (IMMO-19) : ids de TOUTES les photos du bien, dans l'ordre voulu (la première = principale). */
export async function ordonnerMedias(bienId, ids) {
  const reponse = await api.patch(`/api/biens/${bienId}/medias/ordre`, { ids })
  return reponse.data.data
}

export async function supprimerMedia(bienId, mediaId) {
  await api.delete(`/api/biens/${bienId}/medias/${mediaId}`)
}

/**
 * Relance la description automatique (IMMO-21) : la fiche revient avec statut_description = 'a_generer'.
 * Réservé aux agents et admins de l'agence (403 sinon), 10 demandes par minute au plus (429 au-delà).
 */
export async function genererDescription(bienId) {
  const reponse = await api.post(`/api/biens/${bienId}/description/generer`)
  return reponse.data.data
}

/** Description écrite à la main (IMMO-21) : passe le bien en mode manuel. 30 caractères au moins (422 sinon). */
export async function ecrireDescription(bienId, description) {
  const reponse = await api.patch(`/api/biens/${bienId}`, { mode_description: 'manuel', description })
  return reponse.data.data
}

const biensApi = {
  rechercherBiens,
  pointsCarte,
  autourDeMoi,
  detailBien,
  creerBien,
  modifierBien,
  supprimerBien,
  envoyerMedia,
  ordonnerMedias,
  supprimerMedia,
  genererDescription,
  ecrireDescription,
}

export default biensApi
