// Rôle : utilisateur connecté, partagé par toute l'application.
// Version minimale en attendant le service auth (IMMO-8, JWT) : personne n'est connecté.
// La logique de session et de CSRF de Projet-devops n'est volontairement pas reprise.
import { createContext, useContext } from 'react'

const VISITEUR = { utilisateur: null, chargement: false }

const AuthContext = createContext(VISITEUR)

export function AuthProvider({ children }) {
  return <AuthContext.Provider value={VISITEUR}>{children}</AuthContext.Provider>
}

// oxlint-disable-next-line react/only-export-components
export function useAuth() {
  return useContext(AuthContext)
}
