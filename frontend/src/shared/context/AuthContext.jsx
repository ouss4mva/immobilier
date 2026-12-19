// Rôle : utilisateur connecté, partagé par toute l'application.
// Version minimale en attendant le service auth (IMMO-8, JWT) : personne n'est connecté, sauf en développement
// avec la connexion de démonstration (shared/auth/jetonDemo.js).
// La logique de session et de CSRF de Projet-devops n'est volontairement pas reprise.
import { createContext, useContext } from 'react'
import { JETON_DEMO, utilisateurDuJeton } from '../auth/jetonDemo'

const CONNEXION = { utilisateur: utilisateurDuJeton(JETON_DEMO), chargement: false }

const AuthContext = createContext(CONNEXION)

export function AuthProvider({ children }) {
  return <AuthContext.Provider value={CONNEXION}>{children}</AuthContext.Provider>
}

// oxlint-disable-next-line react/only-export-components
export function useAuth() {
  return useContext(AuthContext)
}
