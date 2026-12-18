// Rôle : logo et nom de la marque. Repris de Projet-devops/frontend/src/components/Marque.jsx.
import { Link } from 'react-router-dom'

// Logo : une arche (la porte) avec une lampe allumée à l'intérieur.
// Pour changer le nom de la marque, modifiez NOM_MARQUE (et le <title> de index.html).
export const NOM_MARQUE = 'Dari'

export default function Marque() {
  return (
    <Link to="/" className="marque" aria-label={`${NOM_MARQUE}, retour à l’accueil`}>
      <svg width="24" height="28" viewBox="0 0 28 32" aria-hidden="true">
        <path
          fill="currentColor"
          fillRule="evenodd"
          d="M2 30V13C2 7 8 3 14 0c6 3 12 7 12 13v17ZM8 30V15c0-3.500 3-6 6-8 3 2 6 4.500 6 8v15Z"
        />
        <circle cx="14" cy="19" r="2.200" fill="var(--ochre)" />
      </svg>
      {NOM_MARQUE}
    </Link>
  )
}
