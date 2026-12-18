// Rôle : section « Plan 2D » de la fiche : vignettes des plans, agrandissement et zoom au clic.
// Ticket Jira : IMMO-19
// Un clic sur une vignette ouvre le plan en grand ; un clic sur le plan zoome à l'endroit cliqué,
// un second clic revient à la vue entière. Échap, le bouton « Fermer » ou un clic à côté referment.
import { useRef, useState } from 'react'
import './Plan2D.css'

const ZOOM = 2.5

export default function Plan2D({ titre, plans }) {
  const fenetre = useRef(null)
  const [planOuvert, setPlanOuvert] = useState(null)
  const [pointZoome, setPointZoome] = useState(null) // { x, y } en % de l'image, ou null

  if (plans.length === 0) {
    return <p className="texte-doux">Aucun plan n’a encore été ajouté pour ce bien.</p>
  }

  function ouvrir(plan) {
    setPlanOuvert(plan)
    setPointZoome(null)
    fenetre.current.showModal()
  }

  function basculerZoom(evenement) {
    if (pointZoome) {
      setPointZoome(null)
      return
    }
    const cadre = evenement.currentTarget.getBoundingClientRect()
    setPointZoome({
      x: ((evenement.clientX - cadre.left) / cadre.width) * 100,
      y: ((evenement.clientY - cadre.top) / cadre.height) * 100,
    })
  }

  // Un clic sur le fond sombre, en dehors du contenu, referme la fenêtre.
  function fermerSiClicDehors(evenement) {
    if (evenement.target === fenetre.current) fenetre.current.close()
  }

  return (
    <>
      <ul className="plans-liste">
        {plans.map((plan, index) => (
          <li key={plan.id}>
            <button type="button" className="plan-vignette" onClick={() => ouvrir(plan)}>
              <img src={plan.miniature} alt="" loading="lazy" />
              <span>Agrandir le plan{plans.length > 1 ? ` ${index + 1}` : ''}</span>
            </button>
          </li>
        ))}
      </ul>

      <dialog ref={fenetre} className="plan-fenetre" onClose={() => setPlanOuvert(null)} onClick={fermerSiClicDehors}>
        <div className="plan-fenetre-tete">
          <p>{pointZoome ? 'Cliquez à nouveau pour voir le plan entier.' : 'Cliquez sur le plan pour zoomer.'}</p>
          <button type="button" className="btn btn-secondaire btn-petit" onClick={() => fenetre.current.close()}>
            Fermer
          </button>
        </div>
        {planOuvert && (
          <div className="plan-zone">
            <img
              src={planOuvert.url}
              alt={`Plan 2D — ${titre}`}
              className={pointZoome ? 'plan-zoome' : ''}
              style={pointZoome ? { transform: `scale(${ZOOM})`, transformOrigin: `${pointZoome.x}% ${pointZoome.y}%` } : undefined}
              onClick={basculerZoom}
            />
          </div>
        )}
      </dialog>
    </>
  )
}
