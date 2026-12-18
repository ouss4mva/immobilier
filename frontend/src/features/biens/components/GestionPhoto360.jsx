// Rôle : photo 360° d'un bien pour son agence : aperçu, envoi (elle remplace l'ancienne), suppression.
// Ticket Jira : IMMO-20
// La photo 360° sert de vue extérieure quand le bien n'a pas de modèle 3D extérieur publié.
import { lazy, Suspense, useState } from 'react'
import { envoyerPhoto360, supprimerPhoto360 } from '../api/modeles3d'
import { messageErreur } from '../messagesErreur'

const Panorama360 = lazy(() => import('./Panorama360'))

export default function GestionPhoto360({ bien, surChangement }) {
  const photo = bien.photo_360
  const [apercu, setApercu] = useState(false)
  const [progression, setProgression] = useState(null) // pourcentage pendant l'envoi, null sinon
  const [erreur, setErreur] = useState('')

  /** Envoie la photo choisie, puis recharge la fiche ; affiche l'erreur de l'API s'il y en a une. */
  async function envoyer(evenement) {
    const fichier = evenement.target.files[0]
    evenement.target.value = '' // permet de choisir à nouveau le même fichier
    if (!fichier) return

    setErreur('')
    setProgression(0)
    try {
      await envoyerPhoto360(bien.id, fichier, setProgression)
      await surChangement()
    } catch (raison) {
      setErreur(messageErreur(raison))
    } finally {
      setProgression(null)
    }
  }

  /** Supprime la photo 360° après confirmation. */
  async function supprimer() {
    if (!window.confirm('Supprimer définitivement la photo 360° ?')) return
    setErreur('')
    try {
      await supprimerPhoto360(bien.id, photo.id)
      setApercu(false)
      await surChangement()
    } catch (raison) {
      setErreur(messageErreur(raison))
    }
  }

  return (
    <div className="gestion-3d-groupe">
      <h3>Photo 360°</h3>
      <p className="texte-doux">JPEG 2 fois plus large que haut (par exemple 4096 × 2048), 15 Mo maximum. Une nouvelle photo remplace l’ancienne.</p>

      {photo ? (
        <div className="gestion-3d-ligne">
          <img className="gestion-3d-miniature" src={photo.miniature} alt="" />
          <span>Photo 360° en ligne</span>
          <div className="gestion-3d-actions">
            <button type="button" className="btn btn-secondaire btn-petit" aria-expanded={apercu} onClick={() => setApercu(!apercu)}>
              {apercu ? 'Fermer l’aperçu' : 'Aperçu'}
            </button>
            <button type="button" className="btn btn-danger btn-petit" disabled={progression !== null} onClick={supprimer}>
              Supprimer
            </button>
          </div>
        </div>
      ) : (
        <p className="texte-doux">Aucune photo 360°.</p>
      )}

      {apercu && photo && (
        <Suspense fallback={<p className="texte-doux">Chargement…</p>}>
          <Panorama360 key={photo.id} url={photo.url} titre={bien.titre} />
        </Suspense>
      )}

      <label className="btn btn-secondaire gestion-3d-choisir">
        {photo ? 'Remplacer la photo 360°' : 'Ajouter une photo 360°'}
        <input type="file" accept="image/jpeg" disabled={progression !== null} onChange={envoyer} />
      </label>

      {progression !== null && <progress max="100" value={progression} aria-label="Envoi de la photo 360°" />}
      {erreur && (
        <p className="gestion-3d-erreur" role="alert">
          {erreur}
        </p>
      )}
    </div>
  )
}
