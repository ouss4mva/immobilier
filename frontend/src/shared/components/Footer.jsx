// Rôle : pied de page. Repris de Projet-devops/frontend/src/components/Footer.jsx,
// sans le lien « Espace client », qui reviendra avec le service auth.
import { Link } from 'react-router-dom'
import { NOM_MARQUE } from './Marque'

const ANNEE = new Date().getFullYear()

export default function Footer() {
  return (
    <footer className="pied">
      <div className="conteneur pied-contenu">
        <p>
          © {ANNEE} {NOM_MARQUE}. Louer et acheter au Maroc.
        </p>
        <nav className="pied-liens" aria-label="Liens utiles">
          <Link to="/biens?transaction=location">Biens à louer</Link>
          <Link to="/biens?transaction=vente">Biens à vendre</Link>
        </nav>
      </div>
    </footer>
  )
}
