// Rôle : appels HTTP des vues 3D d'un bien (modèles .glb et photo 360°).
// Réutilise le client partagé src/shared/api/axios.js.
// Ticket Jira : IMMO-20
import api from '../../../shared/api/axios'

/** Transmet le pourcentage envoyé à surProgression(pourcentage), pour la barre de progression. */
function suivreEnvoi(surProgression) {
  return (evenement) => {
    if (evenement.total) surProgression?.(Math.round((evenement.loaded / evenement.total) * 100))
  }
}

/**
 * Modèles 3D d'un bien : les publiés pour un visiteur, tous pour l'agence propriétaire.
 * Chaque modèle : { id, type (interieur | exterieur), statut (a_valider | publie), url, credit: { auteur, licence, url } }.
 */
export async function listerModeles3d(bienId) {
  const reponse = await api.get(`/api/biens/${bienId}/modeles-3d`)
  return reponse.data.data
}

/** Envoie un modèle .glb et son crédit. Il est créé « à valider » : à publier ensuite. */
export async function envoyerModele3d(bienId, { fichier, type, creditAuteur, creditLicence, creditUrl }, surProgression) {
  const formulaire = new FormData()
  formulaire.append('fichier', fichier)
  formulaire.append('type', type)
  formulaire.append('credit_auteur', creditAuteur)
  formulaire.append('credit_licence', creditLicence)
  if (creditUrl) formulaire.append('credit_url', creditUrl)

  const reponse = await api.post(`/api/biens/${bienId}/modeles-3d`, formulaire, {
    onUploadProgress: suivreEnvoi(surProgression),
  })
  return reponse.data.data
}

/** Publie le modèle ; l'ancien modèle publié du même type est dépublié par l'API. */
export async function publierModele3d(bienId, modeleId) {
  const reponse = await api.patch(`/api/biens/${bienId}/modeles-3d/${modeleId}/publier`)
  return reponse.data.data
}

export async function depublierModele3d(bienId, modeleId) {
  const reponse = await api.patch(`/api/biens/${bienId}/modeles-3d/${modeleId}/depublier`)
  return reponse.data.data
}

export async function supprimerModele3d(bienId, modeleId) {
  await api.delete(`/api/biens/${bienId}/modeles-3d/${modeleId}`)
}

/** Envoie la photo 360° (JPEG 2:1) ; elle remplace l'ancienne s'il y en avait une. */
export async function envoyerPhoto360(bienId, fichier, surProgression) {
  const formulaire = new FormData()
  formulaire.append('type', 'photo_360')
  formulaire.append('fichier', fichier)

  const reponse = await api.post(`/api/biens/${bienId}/medias`, formulaire, {
    onUploadProgress: suivreEnvoi(surProgression),
  })
  return reponse.data.data
}

export async function supprimerPhoto360(bienId, mediaId) {
  await api.delete(`/api/biens/${bienId}/medias/${mediaId}`)
}
