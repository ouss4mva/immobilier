// Rôle : carte d'une annonce dans les résultats de recherche (photo, prix, titre, lieu, surface, chambres).
// Tickets Jira : IMMO-16, IMMO-17, IMMO-19 (photo principale), IMMO-15 (voyageurs d'une location à la nuit)
import { Link } from 'react-router-dom'
import Icone from '../../../shared/components/Icone'
import Visuel from '../../../shared/components/Visuel'
import { formaterPrix } from '../../../shared/utils/format'
import { ETIQUETTES, UNITES_PRIX } from '../libelles'
import './CarteAnnonce.css'

const nombre = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 })

/** Surface, chambres, salles de bain et voyageurs, chacun avec son icône (seulement ceux qui sont connus). */
function DetailsAnnonce({ caracteristiques }) {
  if (!caracteristiques) return null
  const { surface, nb_chambres: chambres, nb_salles_bain: sallesDeBain, nb_voyageurs_max: voyageurs } = caracteristiques
  const details = [
    surface != null && { icone: 'surface', texte: `${nombre.format(Number(surface))} m²` },
    chambres != null && { icone: 'lit', texte: `${chambres} ch.`, titre: `${chambres} ${chambres > 1 ? 'chambres' : 'chambre'}` },
    sallesDeBain != null && { icone: 'bain', texte: `${sallesDeBain} sdb`, titre: `${sallesDeBain} ${sallesDeBain > 1 ? 'salles de bain' : 'salle de bain'}` },
    voyageurs != null && { icone: 'personnes', texte: `${voyageurs} voy.`, titre: `${voyageurs} voyageurs au plus` },
  ].filter(Boolean)

  return (
    <ul className="carte-annonce-details">
      {details.map(({ icone, texte, titre }) => (
        <li key={icone} title={titre}>
          <Icone nom={icone} taille={16} />
          {texte}
        </li>
      ))}
    </ul>
  )
}

export default function CarteAnnonce({ bien }) {
  const { caracteristiques, localisation } = bien
  const lieu = [localisation?.quartier, localisation?.ville].filter(Boolean).join(', ')

  return (
    <article className="carte-bien">
      <Link to={`/biens/${bien.id}`} className="carte-bien-lien">
        <div className="carte-bien-visuel">
          {/* La miniature de la photo principale ; sans photo, le motif de remplacement. */}
          {bien.photo_principale ? (
            <img className="visuel" src={bien.photo_principale.miniature} alt="" loading="lazy" />
          ) : (
            <Visuel bien={{ id: bien.id, title: bien.titre, image: null }} />
          )}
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
          <DetailsAnnonce caracteristiques={caracteristiques} />
        </div>
      </Link>
    </article>
  )
}
