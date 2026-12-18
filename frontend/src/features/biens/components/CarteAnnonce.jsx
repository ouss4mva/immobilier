// Rôle : carte d'une annonce dans les résultats de recherche (prix, titre, lieu, surface, chambres).
// Tickets Jira : IMMO-16, IMMO-17
import { Link } from 'react-router-dom'
import Icone from '../../../shared/components/Icone'
import Visuel from '../../../shared/components/Visuel'
import { formaterPrix } from '../../../shared/utils/format'
import './CarteAnnonce.css'

const ETIQUETTES = {
  vente: 'À vendre',
  location_longue: 'À louer',
  location_courte: 'Location courte',
}

const UNITES_PRIX = {
  location_longue: ' / mois',
  location_courte: ' / nuit',
}

const nombre = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 })

export default function CarteAnnonce({ bien }) {
  const { caracteristiques, localisation } = bien
  const lieu = [localisation?.quartier, localisation?.ville].filter(Boolean).join(', ')
  const chambres = caracteristiques?.nb_chambres ?? 0

  return (
    <article className="carte-bien">
      <Link to={`/biens/${bien.id}`} className="carte-bien-lien">
        <div className="carte-bien-visuel">
          {/* Visuel attend la forme de l'ancienne API ; les vraies photos arrivent avec IMMO-19. */}
          <Visuel bien={{ id: bien.id, title: bien.titre, image: null }} />
          <span className="etiquette-annonce">{ETIQUETTES[bien.transaction] ?? bien.transaction}</span>
        </div>

        <div className="carte-bien-corps">
          <p className="prix">
            {formaterPrix(bien.prix)}
            {UNITES_PRIX[bien.transaction] && <small>{UNITES_PRIX[bien.transaction]}</small>}
          </p>
          <h3 className="carte-bien-titre">{bien.titre}</h3>
          {lieu && (
            <span className="lieu">
              <Icone nom="pin" taille={16} />
              {lieu}
            </span>
          )}
          {caracteristiques && (
            <p className="carte-annonce-details">
              {nombre.format(Number(caracteristiques.surface))} m² · {chambres} {chambres > 1 ? 'chambres' : 'chambre'}
            </p>
          )}
        </div>
      </Link>
    </article>
  )
}
