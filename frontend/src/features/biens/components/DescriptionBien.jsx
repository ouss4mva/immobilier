// Rôle : description sur la fiche d'un bien : en cours de génération, ou rédigée.
// Ticket Jira : IMMO-21
// En attente, la fiche est relue toutes les 3 secondes pendant 30 secondes au plus. Pour l'agence, en mode
// automatique : « Régénérer » relance la génération, « Retoucher » ouvre le texte généré pour le modifier
// (le bien passe alors en description manuelle).
import { useEffect, useState } from 'react'
import { genererDescription } from '../api/biensApi'
import { messageErreur } from '../messagesErreur'
import RedactionDescription from './RedactionDescription'
import './DescriptionBien.css'

const INTERVALLE_MS = 3000
const ATTENTE_MAX_MS = 30000

export default function DescriptionBien({ bien, gereLeBien, surChangement }) {
  const enAttente = bien.statut_description === 'a_generer'
  const automatique = bien.mode_description === 'auto'
  const [attenteFinie, setAttenteFinie] = useState(false)
  const [retouche, setRetouche] = useState(false)
  const [occupe, setOccupe] = useState(false)
  const [erreur, setErreur] = useState('')

  // Pendant la génération : relit la fiche toutes les 3 secondes, et s'arrête au bout de 30 secondes.
  useEffect(() => {
    if (!enAttente || attenteFinie) return undefined
    const relecture = setInterval(() => surChangement(), INTERVALLE_MS)
    const fin = setTimeout(() => setAttenteFinie(true), ATTENTE_MAX_MS)
    return () => {
      clearInterval(relecture)
      clearTimeout(fin)
    }
  }, [enAttente, attenteFinie, surChangement])

  /** « Régénérer » : l'API repasse la description en attente et relance la génération. */
  async function regenerer() {
    setOccupe(true)
    setErreur('')
    try {
      await genererDescription(bien.id)
      setAttenteFinie(false)
      await surChangement()
    } catch (raison) {
      setErreur(messageErreur(raison))
    } finally {
      setOccupe(false)
    }
  }

  if (!enAttente && !bien.description) return null

  return (
    <section className="detail-bien-section" aria-labelledby="titre-description">
      <h2 id="titre-description">Description</h2>

      {enAttente && (
        <p className="description-bien-attente" role="status">
          {attenteFinie ? 'La description sera bientôt disponible.' : 'Description en cours de génération…'}
        </p>
      )}

      {!enAttente && retouche && (
        <RedactionDescription
          bienId={bien.id}
          texteInitial={bien.description}
          surFin={() => setRetouche(false)}
          surChangement={surChangement}
        />
      )}

      {!enAttente && !retouche && (
        <>
          <p className="description">{bien.description}</p>
          {automatique && <p className="description-bien-mention">Description générée automatiquement</p>}
        </>
      )}

      {gereLeBien && automatique && !enAttente && !retouche && (
        <div className="description-bien-actions">
          <button type="button" className="btn btn-secondaire btn-petit" disabled={occupe} onClick={regenerer}>
            Régénérer
          </button>
          <button type="button" className="btn btn-secondaire btn-petit" disabled={occupe} onClick={() => setRetouche(true)}>
            Retoucher
          </button>
        </div>
      )}

      {erreur && (
        <p className="description-bien-erreur" role="alert">
          {erreur}
        </p>
      )}
    </section>
  )
}
