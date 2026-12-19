// Rôle : message affiché à la place d'une page de l'agence quand le visiteur n'est ni agent ni admin.
// Tickets Jira : IMMO-15, IMMO-16
import { Link } from 'react-router-dom'
import Icone from '../../../shared/components/Icone'

/** action : ce que la page permet, par exemple « ajouter un bien ». */
export default function PageReserveeAgence({ action }) {
  return (
    <div className="conteneur page">
      <div className="etat-vide" role="alert">
        <Icone nom="alerte" taille={36} />
        <h1>Page réservée à l’agence</h1>
        <p>Connectez-vous avec un compte d’agent pour {action}.</p>
        <Link to="/biens" className="btn">
          Voir les biens
        </Link>
      </div>
    </div>
  )
}
