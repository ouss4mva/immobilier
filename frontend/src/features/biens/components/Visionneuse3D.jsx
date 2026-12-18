// Rôle : affiche un modèle 3D .glb avec <model-viewer> (rotation à la souris, plein écran) et le crédit de son auteur.
// Ticket Jira : IMMO-20
// Ce composant est chargé à la demande (React.lazy) : model-viewer et three.js ne pèsent pas sur la liste des biens.
// Le parent lui donne key={modele.id} : changer de modèle repart d'un état « Chargement… » neuf.
import '@google/model-viewer'
import { useEffect, useRef, useState } from 'react'
import Icone from '../../../shared/components/Icone'
import './Visionneuse3D.css'

// Active le décodeur Meshopt, utilisé par les modèles allégés avec « gltf-transform optimize » (voir docs/modeles-3d-demo.md).
// model-viewer charge d'abord le script indiqué ici, puis utilise le décodeur déjà inclus dans three.js :
// un script vide suffit, et aucun site externe n'est appelé.
customElements.get('model-viewer').meshoptDecoderLocation = URL.createObjectURL(new Blob([], { type: 'text/javascript' }))

/** Vrai si le navigateur sait dessiner en 3D (WebGL). */
function webglDisponible() {
  const canvas = document.createElement('canvas')
  return Boolean(canvas.getContext('webgl2') || canvas.getContext('webgl'))
}

/** « Modèle de <auteur> (<licence>) », avec un lien vers la page du modèle s'il y en a une. */
function CreditModele({ credit }) {
  return (
    <p className="visionneuse-3d-credit">
      Modèle de{' '}
      {credit.url ? (
        <a href={credit.url} target="_blank" rel="noopener noreferrer">
          {credit.auteur}
        </a>
      ) : (
        credit.auteur
      )}{' '}
      ({credit.licence})
    </p>
  )
}

export default function Visionneuse3D({ modele, titre }) {
  const cadre = useRef(null)
  const visionneuse = useRef(null)
  const [webgl] = useState(webglDisponible)
  const [etat, setEtat] = useState('chargement') // chargement | pret | erreur
  const [pleinEcran, setPleinEcran] = useState(false)

  // Écoute la fin du chargement et les erreurs de <model-viewer> (événements « load » et « error »).
  useEffect(() => {
    const element = visionneuse.current
    if (!element) return undefined
    const charge = () => setEtat('pret')
    const echec = () => setEtat('erreur')
    element.addEventListener('load', charge)
    element.addEventListener('error', echec)
    return () => {
      element.removeEventListener('load', charge)
      element.removeEventListener('error', echec)
    }
  }, [])

  // Suit l'entrée et la sortie du plein écran (bouton, touche Échap…).
  useEffect(() => {
    const suivre = () => setPleinEcran(document.fullscreenElement === cadre.current)
    document.addEventListener('fullscreenchange', suivre)
    return () => document.removeEventListener('fullscreenchange', suivre)
  }, [])

  /** Passe le cadre de la visionneuse en plein écran, ou en sort. */
  function basculerPleinEcran() {
    if (document.fullscreenElement) document.exitFullscreen()
    else cadre.current.requestFullscreen()
  }

  if (!webgl) {
    return (
      <figure className="visionneuse-3d">
        <p className="visionneuse-3d-message visionneuse-3d-erreur" role="alert">
          Votre navigateur ne peut pas afficher la 3D (WebGL est absent ou désactivé). Les photos restent disponibles.
        </p>
        <figcaption>
          <CreditModele credit={modele.credit} />
        </figcaption>
      </figure>
    )
  }

  return (
    <figure className="visionneuse-3d">
      <div ref={cadre} className="visionneuse-3d-cadre">
        <model-viewer ref={visionneuse} src={modele.url} alt={`Modèle 3D — ${titre}`} camera-controls="" shadow-intensity="1" />

        {etat === 'chargement' && (
          <p className="visionneuse-3d-message" aria-live="polite">
            Chargement…
          </p>
        )}
        {etat === 'erreur' && (
          <p className="visionneuse-3d-message visionneuse-3d-erreur" role="alert">
            Le modèle 3D n’a pas pu être chargé. Réessayez plus tard ; les photos restent disponibles.
          </p>
        )}

        {document.fullscreenEnabled && etat === 'pret' && (
          <button type="button" className="btn btn-secondaire btn-petit visionneuse-3d-plein-ecran" onClick={basculerPleinEcran}>
            <Icone nom={pleinEcran ? 'fermer' : 'photo'} taille={18} />
            {pleinEcran ? 'Quitter le plein écran' : 'Plein écran'}
          </button>
        )}
      </div>
      <figcaption>
        <p className="texte-doux visionneuse-3d-aide">Faites glisser pour tourner autour, molette ou deux doigts pour zoomer.</p>
        <CreditModele credit={modele.credit} />
      </figcaption>
    </figure>
  )
}
