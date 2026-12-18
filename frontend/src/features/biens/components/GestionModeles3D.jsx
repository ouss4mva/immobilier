// Rôle : panneau de l'agence pour les vues 3D d'un bien : modèles .glb (envoi, aperçu, publication) et photo 360°.
// Ticket Jira : IMMO-20
// Affiché seulement pour l'agence propriétaire ; l'API vérifie de toute façon chaque action (403 sinon).
// Après chaque changement, surChangement() recharge la fiche : l'affichage suit toujours l'API.
import { useRef, useState } from 'react'
import FormulaireModele3D from './FormulaireModele3D'
import GestionPhoto360 from './GestionPhoto360'
import ListeModeles3D from './ListeModeles3D'
import './GestionModeles3D.css'

export default function GestionModeles3D({ bien, modeles, surChangement }) {
  const formulaire = useRef(null)
  const [typePropose, setTypePropose] = useState('interieur') // type choisi d'avance dans le formulaire d'envoi

  const sansVueExterieure = !bien.photo_360 && !modeles.some((modele) => modele.type === 'exterieur')

  /** Prépare le formulaire pour une vue extérieure et le fait défiler jusqu'à l'écran. */
  function ajouterVueExterieure() {
    setTypePropose('exterieur')
    formulaire.current.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }

  return (
    <section className="panneau gestion-3d" aria-labelledby="titre-gestion-3d">
      <h2 id="titre-gestion-3d">Vues 3D et photo 360°</h2>

      {sansVueExterieure && (
        <div className="gestion-3d-vide">
          <p>Aucune vue extérieure ajoutée.</p>
          <button type="button" className="btn btn-secondaire btn-petit" onClick={ajouterVueExterieure}>
            Ajouter une vue extérieure
          </button>
        </div>
      )}

      <ListeModeles3D bien={bien} modeles={modeles} surChangement={surChangement} />

      <div ref={formulaire}>
        {/* key : quand le type proposé change, le formulaire repart à zéro avec ce type. */}
        <FormulaireModele3D key={typePropose} bienId={bien.id} typeInitial={typePropose} surEnvoi={surChangement} />
      </div>

      <GestionPhoto360 bien={bien} surChangement={surChangement} />
    </section>
  )
}
