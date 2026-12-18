// Rôle : libellés et mises en forme (prix, dates, URL des images).
// Repris de Projet-devops/frontend/src/utils/format.js.
import { API_URL } from '../api/axios'

export const LIBELLES_TYPE = {
  rent: 'Louer',
  sale: 'Acheter',
}

// Libellés des annonces affichées sur les cartes
export const LIBELLES_ANNONCE = {
  rent: 'À louer',
  sale: 'À vendre',
}

export const LIBELLES_STATUT = {
  available: 'Disponible',
  rented: 'Loué',
  sold: 'Vendu',
  pending: 'En attente',
  confirmed: 'Confirmée',
  rejected: 'Refusée',
  completed: 'Terminée',
}

export function formaterPrix(prix) {
  const montant = Number(prix)

  if (Number.isNaN(montant)) return '—'

  return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(montant)} DH`
}

export function formaterDate(date) {
  if (!date) return '—'

  const valeur = new Date(date)

  if (Number.isNaN(valeur.getTime())) return date

  return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'long' }).format(valeur)
}

export function urlImage(image) {
  return image ? `${API_URL}/storage/${image}` : null
}

export function estAgence(utilisateur) {
  return utilisateur?.role === 'agence' || utilisateur?.role === 'agency'
}
