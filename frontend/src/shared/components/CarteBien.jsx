// Rôle : carte d'un bien de l'ancienne API et cartes « fantômes » de chargement (CartesSquelettes).
// Repris de Projet-devops/frontend/src/components/CarteBien.jsx. Les features utilisent CartesSquelettes ;
// les annonces du service biens s'affichent avec features/biens/components/CarteAnnonce.jsx.
import { Link } from 'react-router-dom'
import { LIBELLES_ANNONCE, LIBELLES_STATUT, formaterPrix } from '../utils/format'
import Icone from './Icone'
import Visuel from './Visuel'

export function PrixBien({ bien }) {
  return (
    <p className="prix">
      {formaterPrix(bien.price)}
      {bien.type === 'rent' && <small> / mois</small>}
    </p>
  )
}

export default function CarteBien({ bien }) {
  const disponible = bien.status === 'available'

  return (
    <article className="carte-bien">
      <Link to={`/biens/${bien.id}`} className="carte-bien-lien">
        <div className="carte-bien-visuel">
          <Visuel bien={bien} />
          <span className="etiquette-annonce">{LIBELLES_ANNONCE[bien.type] ?? bien.type}</span>
          {!disponible && (
            <span className="carte-bien-indispo">{LIBELLES_STATUT[bien.status] ?? bien.status}</span>
          )}
        </div>

        <div className="carte-bien-corps">
          <PrixBien bien={bien} />
          <h3 className="carte-bien-titre">{bien.title}</h3>
          <span className="lieu">
            <Icone nom="pin" taille={16} />
            {bien.city}
          </span>
        </div>
      </Link>
    </article>
  )
}

// Cartes « fantômes » affichées pendant le chargement
export function CartesSquelettes({ nombre = 6 }) {
  return (
    <div className="grille-biens" aria-busy="true" aria-label="Chargement des biens">
      {Array.from({ length: nombre }, (_, i) => (
        <div className="carte-squelette" key={i}>
          <div className="squelette" />
          <div className="carte-squelette-corps">
            <div className="squelette ligne-squelette" style={{ width: '40%' }} />
            <div className="squelette ligne-squelette" style={{ width: '75%' }} />
            <div className="squelette ligne-squelette" style={{ width: '30%' }} />
          </div>
        </div>
      ))}
    </div>
  )
}
