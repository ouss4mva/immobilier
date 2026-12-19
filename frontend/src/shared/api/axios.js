// Rôle : client HTTP partagé par les features (appels /api/<service>).
// Repris de Projet-devops/frontend/src/api/axios.js, sans la session ni le CSRF de l'ancienne application :
// le service auth (IMMO-8) utilisera un jeton JWT. En attendant, en développement, on envoie le jeton
// de la connexion de démonstration (shared/auth/jetonDemo.js).
import axios from 'axios'
import { JETON_DEMO, utilisateurDuJeton } from '../auth/jetonDemo'

// Vide : les appels partent vers le site de la page (/api/...). En développement, le proxy de Vite
// (vite.config.js) les transmet à l'API ; déployé, la gateway Traefik reçoit /api/<service>.
export const API_URL = ''

const api = axios.create({
  baseURL: API_URL,
  headers: {
    Accept: 'application/json',
  },
})

// Un jeton expiré n'est pas envoyé : l'application se comporte comme pour un visiteur.
if (utilisateurDuJeton(JETON_DEMO)) {
  api.defaults.headers.common.Authorization = `Bearer ${JETON_DEMO}`
}

export default api
