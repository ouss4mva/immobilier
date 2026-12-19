// Rôle : petit formulaire de la fiche pour retoucher à la main la description générée.
// Ticket Jira : IMMO-21
// Part du texte généré ; enregistre en mode « manuel » : la description automatique n'est plus utilisée pour ce bien.
import { useState } from 'react'
import { ecrireDescription } from '../api/biensApi'
import { messageErreur } from '../messagesErreur'

const MINIMUM = 30

export default function RedactionDescription({ bienId, texteInitial = '', surFin, surChangement }) {
  const [texte, setTexte] = useState(texteInitial)
  const [occupe, setOccupe] = useState(false)
  const [erreur, setErreur] = useState('')

  /** Envoie le texte (PATCH), relit la fiche, puis referme le formulaire. */
  async function enregistrer(evenement) {
    evenement.preventDefault()
    setOccupe(true)
    setErreur('')
    try {
      await ecrireDescription(bienId, texte)
      await surChangement()
      surFin()
    } catch (raison) {
      setErreur(messageErreur(raison))
      setOccupe(false)
    }
  }

  return (
    <form className="description-bien-redaction" onSubmit={enregistrer}>
      <label htmlFor="texte-description">Texte de la description</label>
      <textarea
        id="texte-description"
        value={texte}
        onChange={(evenement) => setTexte(evenement.target.value)}
        required
        minLength={MINIMUM}
        maxLength={5000}
        rows={6}
        aria-describedby="texte-description-aide"
        aria-invalid={erreur ? true : undefined}
      />
      <p id="texte-description-aide" className="aide">
        Au moins {MINIMUM} caractères ({texte.trim().length} pour l’instant).
      </p>
      {erreur && (
        <p className="description-bien-erreur" role="alert">
          {erreur}
        </p>
      )}
      <div className="description-bien-actions">
        <button type="submit" className="btn btn-petit" disabled={occupe}>
          Enregistrer
        </button>
        <button type="button" className="btn btn-secondaire btn-petit" disabled={occupe} onClick={surFin}>
          Annuler
        </button>
      </div>
    </form>
  )
}
