// Rôle : page « Modifier le bien » de l'agence : formulaire prérempli avec la fiche, puis retour à la fiche.
// Ticket Jira : IMMO-16 (modification d'une annonce)
import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import Icone from '../../../shared/components/Icone'
import { useAuth } from '../../../shared/context/AuthContext'
import { estDeLAgence } from '../../../shared/utils/roles'
import { detailBien, modifierBien } from '../api/biensApi'
import FormulaireBien from '../components/FormulaireBien'
import PageReserveeAgence from '../components/PageReserveeAgence'
import { modificationsVersApi, valeursDepuisBien } from '../modificationBien'

export default function ModifierBienPage() {
  const { id } = useParams()
  const { utilisateur } = useAuth()
  const naviguer = useNavigate()
  const agence = estDeLAgence(utilisateur)
  // `etat.id` dit à quel bien correspondent les données : tant qu'il diffère de l'adresse, on charge.
  const [etat, setEtat] = useState({ id: null, bien: null, erreur: null })

  useEffect(() => {
    if (!agence) return undefined
    let actif = true
    detailBien(id)
      .then((bien) => actif && setEtat({ id, bien, erreur: null }))
      .catch((erreur) => actif && setEtat({ id, bien: null, erreur: erreur.response?.status === 404 ? 'introuvable' : 'reseau' }))
    return () => {
      actif = false
    }
  }, [agence, id])

  if (!agence) return <PageReserveeAgence action="modifier un bien" />

  if (etat.id !== id) {
    return (
      <div className="conteneur page page-formulaire" aria-busy="true">
        <div className="squelette detail-squelette-ligne" />
        <div className="squelette detail-squelette-galerie" />
      </div>
    )
  }

  if (etat.erreur) {
    return (
      <div className="conteneur page">
        <div className="etat-vide" role="alert">
          <Icone nom="alerte" taille={36} />
          <h1>{etat.erreur === 'introuvable' ? 'Ce bien est introuvable' : 'Impossible de charger ce bien'}</h1>
          <p>{etat.erreur === 'introuvable' ? 'Il a peut-être été supprimé.' : 'Vérifiez votre connexion, puis rechargez la page.'}</p>
          <Link to="/biens" className="btn">
            Voir les biens
          </Link>
        </div>
      </div>
    )
  }

  const depart = valeursDepuisBien(etat.bien)
  const fiche = `/biens/${id}`

  // Rien de changé : on revient simplement à la fiche, sans appeler l'API.
  async function enregistrer(valeurs) {
    const corps = modificationsVersApi(depart, valeurs)
    if (Object.keys(corps).length > 0) await modifierBien(id, corps)
    naviguer(fiche)
  }

  return (
    <div className="conteneur page page-formulaire">
      <Link to={fiche} className="retour">
        <Icone nom="gauche" taille={18} /> Retour à la fiche
      </Link>

      <header className="page-formulaire-entete">
        <h1>Modifier le bien</h1>
        <p className="texte-doux">
          {etat.bien.titre}. Vider un champ facultatif le remet à « non renseigné ».
        </p>
      </header>

      <FormulaireBien
        key={id}
        utilisateur={utilisateur}
        valeursDepart={depart}
        modification
        enregistrer={enregistrer}
        boutons={(envoi) => (
          <>
            <Link to={fiche} className="btn btn-secondaire">
              Annuler
            </Link>
            <button type="submit" className="btn" disabled={envoi}>
              {envoi ? 'Enregistrement…' : 'Enregistrer les modifications'}
            </button>
          </>
        )}
      />
    </div>
  )
}
