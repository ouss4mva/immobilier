// Rôle : section des plans de la fiche, avec les boutons « Voir en 3D » et « Vue extérieure » quand il y a de quoi les montrer.
// Tickets Jira : IMMO-19 (plan 2D), IMMO-20 (vues 3D et 360°)
// Sans modèle intérieur publié : pas de bouton « Voir en 3D ». Sans modèle extérieur publié ni photo 360° :
// pas de bouton « Vue extérieure » (les photos de la galerie restent la vue extérieure).
import { lazy, Suspense, useState } from 'react'
import Icone from '../../../shared/components/Icone'
import Plan2D from './Plan2D'
import './VuesDuBien.css'

// Chargés seulement au premier clic : model-viewer, three.js et Pannellum sont lourds.
const Visionneuse3D = lazy(() => import('./Visionneuse3D'))
const Panorama360 = lazy(() => import('./Panorama360'))

/** Le modèle publié de ce type, ou undefined. */
function modelePublie(modeles, type) {
  return modeles.find((modele) => modele.type === type && modele.statut === 'publie')
}

export default function VuesDuBien({ bien, modeles }) {
  const [vueOuverte, setVueOuverte] = useState(null) // null | 'interieur' | 'exterieur'

  const interieur = modelePublie(modeles, 'interieur')
  // Vue extérieure : le modèle 3D extérieur publié en priorité, sinon la photo 360°.
  const exterieur = modelePublie(modeles, 'exterieur')
  const photo360 = exterieur ? null : bien.photo_360
  const aUneVueExterieure = Boolean(exterieur || photo360)

  /** Ouvre la vue demandée, ou la referme si elle est déjà ouverte. */
  function basculer(vue) {
    setVueOuverte(vueOuverte === vue ? null : vue)
  }

  return (
    <section className="detail-bien-section vues-du-bien" aria-labelledby="titre-plan">
      <div className="vues-du-bien-entete">
        <h2 id="titre-plan">{interieur || aUneVueExterieure ? 'Plan et visite virtuelle' : 'Plan 2D'}</h2>
        {(interieur || aUneVueExterieure) && (
          <div className="vues-du-bien-boutons">
            {interieur && (
              <button type="button" className="btn btn-secondaire" aria-pressed={vueOuverte === 'interieur'} onClick={() => basculer('interieur')}>
                <Icone nom="cube" taille={18} /> Voir en 3D
              </button>
            )}
            {aUneVueExterieure && (
              <button type="button" className="btn btn-secondaire" aria-pressed={vueOuverte === 'exterieur'} onClick={() => basculer('exterieur')}>
                <Icone nom="maison" taille={18} /> Vue extérieure
              </button>
            )}
          </div>
        )}
      </div>

      {vueOuverte && (
        <Suspense fallback={<p className="texte-doux">Chargement…</p>}>
          {vueOuverte === 'interieur' && interieur && <Visionneuse3D key={interieur.id} modele={interieur} titre={bien.titre} />}
          {vueOuverte === 'exterieur' && exterieur && <Visionneuse3D key={exterieur.id} modele={exterieur} titre={bien.titre} />}
          {vueOuverte === 'exterieur' && photo360 && <Panorama360 key={photo360.id} url={photo360.url} titre={bien.titre} />}
        </Suspense>
      )}

      <Plan2D titre={bien.titre} plans={bien.plans ?? []} />
    </section>
  )
}
