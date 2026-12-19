// Rôle : page « Ajouter un bien » de l'agence : formulaire en trois parties, puis ouverture de la fiche créée.
// Ticket Jira : IMMO-15 (un bien saisi par l'agence a les mêmes attributs que les biens de démonstration)
import { Link, useNavigate } from 'react-router-dom'
import Icone from '../../../shared/components/Icone'
import { useAuth } from '../../../shared/context/AuthContext'
import { estDeLAgence } from '../../../shared/utils/roles'
import { creerBien } from '../api/biensApi'
import FormulaireBien from '../components/FormulaireBien'
import PageReserveeAgence from '../components/PageReserveeAgence'
import { valeursInitiales, versApi } from '../formulaireBien'

export default function NouveauBienPage() {
  const { utilisateur } = useAuth()
  const naviguer = useNavigate()

  if (!estDeLAgence(utilisateur)) return <PageReserveeAgence action="ajouter un bien" />

  // Le bouton cliqué choisit le statut : brouillon (invisible des visiteurs) ou annonce publiée.
  async function enregistrer(valeurs, statut) {
    const bien = await creerBien(versApi(valeurs, statut ?? 'brouillon'))
    naviguer(`/biens/${bien.id}`)
  }

  return (
    <div className="conteneur page page-formulaire">
      <Link to="/biens" className="retour">
        <Icone nom="gauche" taille={18} /> Retour aux biens
      </Link>

      <header className="page-formulaire-entete">
        <h1>Ajouter un bien</h1>
        <p className="texte-doux">
          Les champs marqués d’une étoile sont obligatoires. Une information inconnue peut rester vide : elle sera
          affichée « non renseigné ».
        </p>
      </header>

      <FormulaireBien
        utilisateur={utilisateur}
        valeursDepart={valeursInitiales(utilisateur)}
        enregistrer={enregistrer}
        boutons={(envoi) => (
          <>
            <button type="submit" name="statut" value="brouillon" className="btn btn-secondaire" disabled={envoi}>
              Enregistrer en brouillon
            </button>
            <button type="submit" name="statut" value="disponible" className="btn" disabled={envoi}>
              {envoi ? 'Enregistrement…' : 'Publier l’annonce'}
            </button>
          </>
        )}
      />
    </div>
  )
}
