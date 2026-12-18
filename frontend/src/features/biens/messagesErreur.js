// Rôle : transforme une erreur de l'API en message lisible pour l'agence.
// Tickets Jira : IMMO-19, IMMO-20

/** Message lisible pour une erreur de l'API (422 : tous les messages de validation, l'un après l'autre). */
export function messageErreur(erreur) {
  const statut = erreur.response?.status
  if (statut === 422) {
    const messages = Object.values(erreur.response.data.errors ?? {}).flat()
    return messages.length > 0 ? messages.join(' ') : 'Ce fichier a été refusé.'
  }
  if (statut === 401) return 'Votre session a expiré : reconnectez-vous.'
  if (statut === 403) return 'Vous ne pouvez pas modifier ce bien.'
  if (statut === 404) return 'Cet élément n’existe plus : rechargez la page.'
  if (statut === 413) return 'Le fichier est trop lourd pour le serveur.'
  return 'Le serveur n’a pas répondu. Vérifiez votre connexion, puis réessayez.'
}
