// Rôle : connexion de démonstration, en attendant le service auth (IMMO-8).
// En développement seulement : le jeton vient de VITE_JETON_DEMO (frontend/.env.local), écrit par
// « npm run jeton-demo ». Un build de production ne contient jamais ce jeton (import.meta.env.DEV vaut false).
// Rien n'est affiché à l'écran : l'interface est celle de la production. À supprimer quand la vraie connexion existera.

export const JETON_DEMO = import.meta.env.DEV ? (import.meta.env.VITE_JETON_DEMO ?? '') : ''

/** Lit l'utilisateur décrit par le jeton : { id, role }, ou null si le jeton est absent, illisible ou expiré. */
export function utilisateurDuJeton(jeton) {
  if (!jeton) return null
  try {
    const partie = jeton.split('.')[1].replace(/-/g, '+').replace(/_/g, '/')
    const charge = JSON.parse(atob(partie))
    if (charge.exp && charge.exp * 1000 < Date.now()) return null
    return { id: Number(charge.sub), role: charge.role }
  } catch {
    return null
  }
}
