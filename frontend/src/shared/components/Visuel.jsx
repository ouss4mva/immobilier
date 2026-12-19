// Rôle : photo d'un bien, ou image par défaut sans photo.
// Repris de Projet-devops/frontend/src/components/Visuel.jsx. Ticket Jira : IMMO-19 (icône selon le type)
import { urlImage } from '../utils/format'
import Icone from './Icone'

const TONS = ['cobalt', 'ocre', 'sauge', 'brique']

// Icône de l'image par défaut selon le type de bien : un terrain ou un bureau n'est pas une maison.
const ICONES = { terrain: 'surface', bureau: 'cle', local_commercial: 'cle' }

// Affiche la photo du bien. Sans photo : un motif zellige dont la teinte dépend de l'id,
// pour que la grille reste belle même quand les annonces n'ont pas d'image (terrains, bureau…).
export default function Visuel({ bien }) {
  const url = urlImage(bien.image)

  if (url) return <img className="visuel" src={url} alt={bien.title} loading="lazy" />

  const ton = TONS[Number(bien.id) % TONS.length] ?? TONS[0]

  return (
    <div className={`visuel visuel-vide ton-${ton}`} role="img" aria-label="Pas de photo pour ce bien">
      <Icone nom={ICONES[bien.type] ?? 'maison'} taille={34} />
      <span>Pas de photo pour ce bien</span>
    </div>
  )
}
