// Rôle : photo d'un bien, ou motif de remplacement sans photo.
// Repris de Projet-devops/frontend/src/components/Visuel.jsx.
import { urlImage } from '../utils/format'
import Icone from './Icone'

const TONS = ['cobalt', 'ocre', 'sauge', 'brique']

// Affiche la photo du bien. Sans photo : un motif zellige dont la teinte dépend de l'id,
// pour que la grille reste belle même quand les annonces n'ont pas encore d'image.
export default function Visuel({ bien }) {
  const url = urlImage(bien.image)

  if (url) return <img className="visuel" src={url} alt={bien.title} loading="lazy" />

  const ton = TONS[Number(bien.id) % TONS.length] ?? TONS[0]

  return (
    <div className={`visuel visuel-vide ton-${ton}`} role="img" aria-label="Photo bientôt disponible">
      <Icone nom="maison" taille={34} />
      <span>Photo bientôt disponible</span>
    </div>
  )
}
