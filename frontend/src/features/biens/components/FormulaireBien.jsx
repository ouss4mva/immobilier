// Rôle : formulaire d'un bien, partagé par la création et la modification : les trois parties,
// les erreurs de l'API sous chaque champ, et la barre des boutons collée en bas de l'écran.
// Tickets Jira : IMMO-15, IMMO-16 (modification)
import { useState } from 'react'
import Icone from '../../../shared/components/Icone'
import { erreursParChamp } from '../formulaireBien'
import { messageErreur } from '../messagesErreur'
import '../pages/PageFormulaireBien.css'
import SectionAnnonce from './SectionAnnonce'
import SectionCaracteristiques from './SectionCaracteristiques'
import SectionLocalisation from './SectionLocalisation'

/**
 * valeursDepart : valeurs des champs au départ. modification : affiche le statut au lieu de l'agent et de la description.
 * enregistrer(valeurs, bouton) : envoie à l'API puis change de page ; bouton = value du bouton cliqué.
 * boutons(envoi) : les boutons de la barre (envoi vaut true pendant l'enregistrement).
 */
export default function FormulaireBien({ utilisateur, valeursDepart, modification = false, enregistrer, boutons }) {
  const [valeurs, setValeurs] = useState(valeursDepart)
  const [erreurs, setErreurs] = useState({})
  const [message, setMessage] = useState(null)
  const [envoi, setEnvoi] = useState(false)

  // Une saisie efface l'erreur du champ : le message de l'API ne concerne plus la nouvelle valeur.
  function changer(nom, valeur) {
    setValeurs((avant) => ({ ...avant, [nom]: valeur }))
    setErreurs((avant) => ({ ...avant, [nom]: undefined }))
  }

  // Envoie le formulaire ; en cas de refus, chaque message de l'API s'affiche sous son champ.
  async function envoyer(evenement) {
    evenement.preventDefault()
    setEnvoi(true)
    setMessage(null)
    try {
      await enregistrer(valeurs, evenement.nativeEvent.submitter?.value)
    } catch (erreur) {
      const parChamp = erreursParChamp(erreur)
      setErreurs(parChamp)
      setMessage(Object.keys(parChamp).length > 0 ? 'Certains champs sont à corriger : voir les messages en rouge.' : messageErreur(erreur))
      setEnvoi(false)
    }
  }

  const champ = { valeurs, erreurs, surChange: changer }

  return (
    <form className="formulaire-bien" onSubmit={envoyer} noValidate>
      <SectionAnnonce utilisateur={utilisateur} modification={modification} {...champ} />
      <SectionCaracteristiques modification={modification} {...champ} />
      <SectionLocalisation {...champ} />

      <div className="formulaire-actions">
        {message && (
          <p className="message message-erreur" role="alert">
            <Icone nom="alerte" taille={18} />
            {message}
          </p>
        )}
        <div className="formulaire-boutons">{boutons(envoi)}</div>
      </div>
    </form>
  )
}
