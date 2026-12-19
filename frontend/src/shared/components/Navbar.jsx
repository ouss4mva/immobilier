// Rôle : barre de navigation (marque, Louer / Acheter, « Ajouter un bien » pour l'agence, menu mobile).
// Reprise de Projet-devops/frontend/src/components/Navbar.jsx. Les liens de connexion, d'inscription
// et des espaces client et agence reviendront avec les services auth, visites et paiements.
import { useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { estDeLAgence } from '../utils/roles'
import Icone from './Icone'
import Marque from './Marque'

// Rappel visible de la connexion de démonstration (développement seulement, shared/auth/jetonDemo.js).
const LIBELLES_ROLES = { agent: 'Agent', admin_agence: 'Admin de l’agence' }

export default function Navbar() {
  const location = useLocation()
  const { utilisateur } = useAuth()

  // Le menu mobile se referme tout seul quand on change de page :
  // on mémorise la page où il a été ouvert au lieu de le fermer dans un effet.
  const [ouvertSur, setOuvertSur] = useState(null)
  const menuOuvert = ouvertSur === location.key

  // location, location_courte et location_longue relèvent tous de « Louer ».
  const transaction = location.pathname === '/biens' ? new URLSearchParams(location.search).get('transaction') : null
  const actif = transaction?.startsWith('location') ? 'location' : transaction

  return (
    <header className="barre-nav">
      <div className="conteneur barre-nav-contenu">
        <Marque />

        <button
          type="button"
          className="bouton-menu"
          aria-expanded={menuOuvert}
          aria-controls="menu-principal"
          onClick={() => setOuvertSur(menuOuvert ? null : location.key)}
        >
          <Icone nom={menuOuvert ? 'fermer' : 'menu'} />
          <span className="sr-only">{menuOuvert ? 'Fermer le menu' : 'Ouvrir le menu'}</span>
        </button>

        <div id="menu-principal" className={`barre-panneau${menuOuvert ? ' ouvert' : ''}`}>
          <nav className="barre-liens" aria-label="Navigation principale">
            <Link to="/biens?transaction=location" aria-current={actif === 'location' ? 'page' : undefined}>
              Louer
            </Link>
            <Link to="/biens?transaction=vente" aria-current={actif === 'vente' ? 'page' : undefined}>
              Acheter
            </Link>
          </nav>
          {estDeLAgence(utilisateur) && (
            <div className="barre-utilisateur">
              {utilisateur.demo && <span className="badge-demo">Démo · {LIBELLES_ROLES[utilisateur.role]}</span>}
              <Link to="/biens/nouveau" className="btn btn-petit">
                <Icone nom="plus" taille={18} /> Ajouter un bien
              </Link>
            </div>
          )}
        </div>
      </div>
    </header>
  )
}
