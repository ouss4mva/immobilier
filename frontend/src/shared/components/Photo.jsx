// Rôle : affiche une photo ; si elle manque ou ne se charge pas, l'image par défaut (Visuel) à la place.
// Ticket Jira : IMMO-19 (jamais d'image cassée)
import { useState } from 'react'
import Visuel from './Visuel'

/**
 * src : adresse de l'image (ou null). bien : { id, title, type } pour l'image par défaut ;
 * sans bien, rien n'est affiché à la place (bulle de la carte, par exemple).
 */
export default function Photo({ src, alt = '', bien, className = 'visuel', loading = 'lazy' }) {
  // On retient l'adresse qui a échoué : une nouvelle adresse a de nouveau sa chance.
  const [srcEnErreur, setSrcEnErreur] = useState(null)

  if (!src || srcEnErreur === src) {
    return bien ? <Visuel bien={{ ...bien, image: null }} /> : null
  }

  return <img className={className} src={src} alt={alt} loading={loading} onError={() => setSrcEnErreur(src)} />
}
