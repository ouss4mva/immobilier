// Rôle : savoir ce qu'un utilisateur peut voir dans l'interface, d'après son rôle.
// Affichage seulement : c'est l'API qui décide (403 sinon). La connexion arrive avec IMMO-8.
// L'application sert une seule agence : ses agents et ses admins gèrent tous les biens.

const ROLES_AGENCE = ['agent', 'admin_agence']

/** Agent ou admin de l'agence (pas un client, ni un visiteur). */
export function estDeLAgence(utilisateur) {
  return ROLES_AGENCE.includes(utilisateur?.role)
}

/** Seul l'admin d'agence choisit l'agent responsable d'un nouveau bien. */
export function estAdminDAgence(utilisateur) {
  return utilisateur?.role === 'admin_agence'
}
