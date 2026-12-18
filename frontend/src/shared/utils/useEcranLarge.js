// Rôle : dit si l'écran est assez large pour afficher deux colonnes (liste et carte côte à côte).
// Même seuil que les media queries des feuilles de style (1024 px).
import { useSyncExternalStore } from 'react'

const REQUETE = '(min-width: 1024px)'

/** Prévient React quand l'écran passe le seuil (rotation d'une tablette, fenêtre redimensionnée…). */
function abonner(rappel) {
  const media = window.matchMedia(REQUETE)
  media.addEventListener('change', rappel)
  return () => media.removeEventListener('change', rappel)
}

function lire() {
  return window.matchMedia(REQUETE).matches
}

export function useEcranLarge() {
  return useSyncExternalStore(abonner, lire)
}
