// Rôle : affiche la photo 360° d'un bien avec Pannellum (faire glisser pour regarder autour).
// Ticket Jira : IMMO-20
// Pannellum est une bibliothèque sans React : elle s'installe sur window.pannellum quand on l'importe.
// Ce composant est chargé à la demande (React.lazy), comme la visionneuse 3D.
import 'pannellum/build/pannellum.js'
import 'pannellum/build/pannellum.css'
import { useEffect, useRef } from 'react'
import './Panorama360.css'

// Textes affichés par Pannellum, traduits en français (%s est remplacé par Pannellum).
const TEXTES = {
  loadButtonLabel: 'Cliquez pour<br>charger la vue',
  loadingLabel: 'Chargement…',
  bylineLabel: 'par %s',
  noPanoramaError: 'Aucune photo 360° n’a été indiquée.',
  fileAccessError: 'La photo 360° n’a pas pu être chargée.',
  malformedURLError: 'L’adresse de la photo 360° est incorrecte.',
  iOS8WebGLError: 'Votre appareil ne peut pas afficher cette vue 360°.',
  genericWebGLError: 'Votre navigateur ne peut pas afficher la vue 360° (WebGL est absent ou désactivé).',
  textureSizeError: 'Cette photo 360° est trop grande pour votre appareil (%spx de large, %spx au plus).',
  unknownError: 'La vue 360° n’a pas pu s’afficher.',
}

export default function Panorama360({ url, titre }) {
  const conteneur = useRef(null)

  // Crée la visionneuse au montage (ou quand la photo change), et la détruit au démontage.
  useEffect(() => {
    const visionneuse = window.pannellum.viewer(conteneur.current, {
      type: 'equirectangular',
      panorama: url,
      autoLoad: true,
      showFullscreenCtrl: true,
      strings: TEXTES,
    })
    return () => visionneuse.destroy()
  }, [url])

  return (
    <figure className="panorama-360">
      <div ref={conteneur} className="panorama-360-vue" aria-label={`Vue à 360° — ${titre}`} />
      <figcaption className="texte-doux">Faites glisser pour regarder tout autour.</figcaption>
    </figure>
  )
}
