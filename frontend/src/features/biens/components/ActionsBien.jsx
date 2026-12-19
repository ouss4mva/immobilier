// Rôle : boutons de l'agence sur la fiche d'un bien : le modifier, ou le supprimer après confirmation.
// Ticket Jira : IMMO-16 (modification et suppression d'une annonce)
import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import Icone from '../../../shared/components/Icone'
import { supprimerBien } from '../api/biensApi'
import { messageErreur } from '../messagesErreur'

export default function ActionsBien({ bien }) {
  const naviguer = useNavigate()
  const [suppression, setSuppression] = useState(false)
  const [erreur, setErreur] = useState(null)

  // Suppression définitive (fiche, caractéristiques, photos) : on demande toujours confirmation.
  async function supprimer() {
    if (!window.confirm(`Supprimer définitivement « ${bien.titre} » et toutes ses photos ?`)) return
    setSuppression(true)
    setErreur(null)
    try {
      await supprimerBien(bien.id)
      naviguer('/biens', { replace: true })
    } catch (raison) {
      setErreur(messageErreur(raison))
      setSuppression(false)
    }
  }

  return (
    <div className="actions-bien">
      <div className="actions-bien-boutons">
        <Link to={`/biens/${bien.id}/modifier`} className="btn btn-secondaire btn-petit">
          <Icone nom="crayon" taille={16} /> Modifier
        </Link>
        <button type="button" className="btn btn-danger btn-petit" onClick={supprimer} disabled={suppression}>
          <Icone nom="corbeille" taille={16} /> {suppression ? 'Suppression…' : 'Supprimer'}
        </button>
      </div>
      {erreur && (
        <p className="message message-erreur" role="alert">
          <Icone nom="alerte" taille={18} />
          {erreur}
        </p>
      )}
    </div>
  )
}
