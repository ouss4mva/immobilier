// Rôle : gestion des photos d'un bien par son agence (envoi, ordre, suppression).
// Ticket Jira : IMMO-19 (messages d'erreur : messagesErreur.js)
// Affiché seulement pour l'agence propriétaire ; l'API vérifie de toute façon chaque action (403 sinon).
// Après chaque changement, surChangement() recharge la fiche : l'affichage suit toujours l'API.
import { useState } from 'react'
import { envoyerMedia, ordonnerMedias, supprimerMedia } from '../api/biensApi'
import { messageErreur } from '../messagesErreur'
import './GestionMedias.css'

const MAXIMUM_PHOTOS = 20

const ETATS_ENVOI = {
  attente: 'En attente',
  envoi: 'Envoi en cours…',
  fini: 'Ajouté',
  erreur: 'Refusé',
}

export default function GestionMedias({ bien, surChangement }) {
  const [envois, setEnvois] = useState([]) // un élément par fichier choisi : { cle, nom, progression, etat, message }
  const [occupe, setOccupe] = useState(false) // une action est en cours : les boutons attendent
  const [erreur, setErreur] = useState('')

  const photos = bien.photos ?? []

  function modifierEnvoi(cle, changements) {
    setEnvois((liste) => liste.map((envoi) => (envoi.cle === cle ? { ...envoi, ...changements } : envoi)))
  }

  async function envoyerLesFichiers(evenement) {
    const fichiers = [...evenement.target.files]
    evenement.target.value = '' // permet de choisir à nouveau le même fichier
    if (fichiers.length === 0) return

    const lot = fichiers.map((fichier, index) => ({
      cle: `${Date.now()}-${index}`,
      nom: fichier.name,
      progression: 0,
      etat: 'attente',
      message: '',
    }))
    setEnvois(lot)
    setErreur('')
    setOccupe(true)

    // Un fichier après l'autre : chaque barre de progression reste lisible et la limite par bien reste juste.
    for (const [index, fichier] of fichiers.entries()) {
      const { cle } = lot[index]
      modifierEnvoi(cle, { etat: 'envoi' })
      try {
        await envoyerMedia(bien.id, fichier, (progression) => modifierEnvoi(cle, { progression }))
        modifierEnvoi(cle, { etat: 'fini', progression: 100 })
      } catch (raison) {
        modifierEnvoi(cle, { etat: 'erreur', progression: 0, message: messageErreur(raison) })
      }
    }

    await surChangement()
    setOccupe(false)
  }

  /** Lance une action (déplacer, supprimer), puis recharge la fiche ; affiche l'erreur de l'API s'il y en a une. */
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

  /** Échange une photo avec sa voisine (sens : -1 = monter, +1 = descendre), puis envoie l'ordre complet. */
  function deplacer(index, sens) {
    const nouvelle = [...photos]
    ;[nouvelle[index], nouvelle[index + sens]] = [nouvelle[index + sens], nouvelle[index]]
    executer(() => ordonnerMedias(bien.id, nouvelle.map((photo) => photo.id)))
  }

  function supprimer(photo) {
    if (window.confirm('Supprimer définitivement cette photo ?')) executer(() => supprimerMedia(bien.id, photo.id))
  }

  /** Liste des photos dans leur ordre : la première est la photo principale. */
  function listeDesPhotos() {
    const liste = photos
    return (
      <div className="gestion-medias-groupe">
        <h3>
          Photos <span className="texte-doux">({liste.length} / {MAXIMUM_PHOTOS})</span>
        </h3>
        {liste.length === 0 ? (
          <p className="texte-doux">Aucun pour l’instant.</p>
        ) : (
          <ol className="gestion-medias-liste">
            {liste.map((media, index) => (
              <li key={media.id}>
                <img src={media.miniature} alt="" />
                <span className="gestion-medias-rang">
                  {index === 0 ? 'Photo principale' : `N° ${index + 1}`}
                </span>
                <div className="gestion-medias-actions">
                  <button type="button" className="btn btn-secondaire btn-petit" disabled={occupe || index === 0} onClick={() => deplacer(index, -1)}>
                    ↑ Monter
                  </button>
                  <button type="button" className="btn btn-secondaire btn-petit" disabled={occupe || index === liste.length - 1} onClick={() => deplacer(index, 1)}>
                    ↓ Descendre
                  </button>
                  <button type="button" className="btn btn-danger btn-petit" disabled={occupe} onClick={() => supprimer(media)}>
                    Supprimer
                  </button>
                </div>
              </li>
            ))}
          </ol>
        )}
      </div>
    )
  }

  return (
    <section className="panneau gestion-medias" aria-labelledby="titre-gestion-medias">
      <h2 id="titre-gestion-medias">Photos de l’annonce</h2>

      <fieldset className="gestion-medias-envoi" disabled={occupe}>
        <legend>Ajouter des photos (JPEG, PNG ou WebP, 5 Mo maximum chacune)</legend>
        <label className="btn gestion-medias-choisir">
          Choisir des photos…
          <input type="file" accept="image/jpeg,image/png,image/webp" multiple onChange={envoyerLesFichiers} />
        </label>
      </fieldset>

      {envois.length > 0 && (
        <ul className="gestion-medias-envois" aria-live="polite">
          {envois.map((envoi) => (
            <li key={envoi.cle} className={`envoi-${envoi.etat}`}>
              <span className="gestion-medias-nom">{envoi.nom}</span>
              <progress max="100" value={envoi.progression} aria-label={`Envoi de ${envoi.nom}`} />
              <span>{envoi.etat === 'erreur' ? envoi.message : ETATS_ENVOI[envoi.etat]}</span>
            </li>
          ))}
        </ul>
      )}

      {erreur && (
        <p className="gestion-medias-erreur" role="alert">
          {erreur}
        </p>
      )}

      {listeDesPhotos()}
    </section>
  )
}
