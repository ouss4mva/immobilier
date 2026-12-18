// Rôle : liste des modèles 3D d'un bien pour son agence : statut, crédit, aperçu, publier / dépublier / supprimer.
// Ticket Jira : IMMO-20
import { lazy, Suspense, useState } from 'react'
import { depublierModele3d, publierModele3d, supprimerModele3d } from '../api/modeles3d'
import { STATUTS_MODELE, TYPES_MODELE } from '../libelles'
import { messageErreur } from '../messagesErreur'

const Visionneuse3D = lazy(() => import('./Visionneuse3D'))

export default function ListeModeles3D({ bien, modeles, surChangement }) {
  const [apercu, setApercu] = useState(null) // id du modèle affiché en aperçu, ou null
  const [occupe, setOccupe] = useState(false) // une action est en cours : les boutons attendent
  const [erreur, setErreur] = useState('')

  /** Lance une action (publier, dépublier, supprimer), puis recharge la fiche ; affiche l'erreur de l'API s'il y en a une. */
  async function executer(action) {
    setOccupe(true)
    setErreur('')
    try {
      await action()
      await surChangement()
    } catch (raison) {
      setErreur(messageErreur(raison))
    } finally {
      setOccupe(false)
    }
  }

  function supprimer(modele) {
    if (window.confirm('Supprimer définitivement ce modèle 3D ?')) executer(() => supprimerModele3d(bien.id, modele.id))
  }

  if (modeles.length === 0) {
    return <p className="texte-doux">Aucun modèle 3D pour l’instant.</p>
  }

  return (
    <div className="gestion-3d-groupe">
      <h3>Modèles 3D</h3>
      {erreur && (
        <p className="gestion-3d-erreur" role="alert">
          {erreur}
        </p>
      )}
      <ul className="gestion-3d-liste">
        {modeles.map((modele) => (
          <li key={modele.id}>
            <div className="gestion-3d-ligne">
              <strong>{TYPES_MODELE[modele.type]}</strong>
              <span className={`gestion-3d-statut gestion-3d-statut-${modele.statut}`}>{STATUTS_MODELE[modele.statut] ?? modele.statut}</span>
              <span className="texte-doux">
                {modele.credit.auteur} ({modele.credit.licence})
              </span>
              <div className="gestion-3d-actions">
                <button type="button" className="btn btn-secondaire btn-petit" aria-expanded={apercu === modele.id} onClick={() => setApercu(apercu === modele.id ? null : modele.id)}>
                  {apercu === modele.id ? 'Fermer l’aperçu' : 'Aperçu'}
                </button>
                {modele.statut === 'publie' ? (
                  <button type="button" className="btn btn-secondaire btn-petit" disabled={occupe} onClick={() => executer(() => depublierModele3d(bien.id, modele.id))}>
                    Dépublier
                  </button>
                ) : (
                  <button type="button" className="btn btn-petit" disabled={occupe} onClick={() => executer(() => publierModele3d(bien.id, modele.id))}>
                    Publier
                  </button>
                )}
                <button type="button" className="btn btn-danger btn-petit" disabled={occupe} onClick={() => supprimer(modele)}>
                  Supprimer
                </button>
              </div>
            </div>
            {apercu === modele.id && (
              <Suspense fallback={<p className="texte-doux">Chargement…</p>}>
                <Visionneuse3D key={modele.id} modele={modele} titre={bien.titre} />
              </Suspense>
            )}
          </li>
        ))}
      </ul>
    </div>
  )
}
