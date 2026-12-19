// Rôle : page « Ajouter un bien » de l'agence : formulaire en trois parties, puis ouverture de la fiche créée.
// Ticket Jira : IMMO-15 (un bien saisi par l'agence a les mêmes attributs que les biens de démonstration)
import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import Icone from '../../../shared/components/Icone'
import { useAuth } from '../../../shared/context/AuthContext'
import { estDeLAgence } from '../../../shared/utils/roles'
import { creerBien } from '../api/biensApi'
import SectionAnnonce from '../components/SectionAnnonce'
import SectionCaracteristiques from '../components/SectionCaracteristiques'
import SectionLocalisation from '../components/SectionLocalisation'
import { erreursParChamp, valeursInitiales, versApi } from '../formulaireBien'
import { messageErreur } from '../messagesErreur'
import './NouveauBienPage.css'

export default function NouveauBienPage() {
  const { utilisateur } = useAuth()
  const naviguer = useNavigate()
  const [valeurs, setValeurs] = useState(() => valeursInitiales(utilisateur))
  const [erreurs, setErreurs] = useState({})
  const [message, setMessage] = useState(null)
  const [envoi, setEnvoi] = useState(false)

  if (!estDeLAgence(utilisateur)) {
    return (
      <div className="conteneur page">
        <div className="etat-vide" role="alert">
          <Icone nom="alerte" taille={36} />
          <h1>Page réservée à l’agence</h1>
          <p>Connectez-vous avec un compte d’agent pour ajouter un bien.</p>
          <Link to="/biens" className="btn">
            Voir les biens
          </Link>
        </div>
      </div>
    )
  }

  // Une saisie efface l'erreur du champ : le message de l'API ne concerne plus la nouvelle valeur.
  function changer(nom, valeur) {
    setValeurs((avant) => ({ ...avant, [nom]: valeur }))
    setErreurs((avant) => ({ ...avant, [nom]: undefined }))
  }

  // Le bouton cliqué choisit le statut : brouillon (invisible des visiteurs) ou annonce publiée.
  async function envoyer(evenement) {
    evenement.preventDefault()
    const statut = evenement.nativeEvent.submitter?.value ?? 'brouillon'
    setEnvoi(true)
    setMessage(null)
    try {
      const bien = await creerBien(versApi(valeurs, statut))
      naviguer(`/biens/${bien.id}`)
    } catch (erreur) {
      const parChamp = erreursParChamp(erreur)
      setErreurs(parChamp)
      setMessage(Object.keys(parChamp).length > 0 ? 'Certains champs sont à corriger : voir les messages en rouge.' : messageErreur(erreur))
      setEnvoi(false)
    }
  }

  const champ = { valeurs, erreurs, surChange: changer }

  return (
    <div className="conteneur page nouveau-bien">
      <Link to="/biens" className="retour">
        <Icone nom="gauche" taille={18} /> Retour aux biens
      </Link>

      <header className="nouveau-bien-entete">
        <h1>Ajouter un bien</h1>
        <p className="texte-doux">
          Les champs marqués d’une étoile sont obligatoires. Une information inconnue peut rester vide : elle sera
          affichée « non renseigné ».
        </p>
      </header>

      <form className="nouveau-bien-formulaire" onSubmit={envoyer} noValidate>
        <SectionAnnonce utilisateur={utilisateur} {...champ} />
        <SectionCaracteristiques {...champ} />
        <SectionLocalisation {...champ} />

        <div className="nouveau-bien-actions">
          {message && (
            <p className="message message-erreur" role="alert">
              <Icone nom="alerte" taille={18} />
              {message}
            </p>
          )}
          <div className="nouveau-bien-boutons">
            <button type="submit" name="statut" value="brouillon" className="btn btn-secondaire" disabled={envoi}>
              Enregistrer en brouillon
            </button>
            <button type="submit" name="statut" value="disponible" className="btn" disabled={envoi}>
              {envoi ? 'Enregistrement…' : 'Publier l’annonce'}
            </button>
          </div>
        </div>
      </form>
    </div>
  )
}
