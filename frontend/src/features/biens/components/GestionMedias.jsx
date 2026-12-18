// Rôle : gestion des photos et plans d'un bien par son agence (envoi, ordre, suppression).
// Ticket Jira : IMMO-19
// Affiché seulement pour l'agence propriétaire ; l'API vérifie de toute façon chaque action (403 sinon).
// Après chaque changement, surChangement() recharge la fiche : l'affichage suit toujours l'API.
import { useState } from 'react'
import { envoyerMedia, ordonnerMedias, supprimerMedia } from '../api/biensApi'
import './GestionMedias.css'

const MAXIMUM = { photo: 20, plan_2d: 5 }

const ETATS_ENVOI = {
  attente: 'En attente',
  envoi: 'Envoi en cours…',
  fini: 'Ajouté',
  erreur: 'Refusé',
}

/** Message lisible pour une erreur de l'API (422 : le premier message de validation). */
function messageErreur(erreur) {
  const statut = erreur.response?.status
  if (statut === 422) {
    const erreurs = erreur.response.data.errors ?? {}
    return Object.values(erreurs)[0]?.[0] ?? 'Ce fichier a été refusé.'
  }
  if (statut === 401) return 'Votre session a expiré : reconnectez-vous.'
  if (statut === 403) return 'Vous ne pouvez pas modifier ce bien.'
  if (statut === 413) return 'Le fichier est trop lourd : 5 Mo au maximum.'
  return 'Le serveur n’a pas répondu. Vérifiez votre connexion, puis réessayez.'
}

export default function GestionMedias({ bien, surChangement }) {
  const [type, setType] = useState('photo')
  const [envois, setEnvois] = useState([]) // un élément par fichier choisi : { cle, nom, progression, etat, message }
  const [occupe, setOccupe] = useState(false) // une action est en cours : les boutons attendent
  const [erreur, setErreur] = useState('')

  const photos = bien.photos ?? []
  const plans = bien.plans ?? []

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
        await envoyerMedia(bien.id, { fichier, type }, (progression) => modifierEnvoi(cle, { progression }))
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

  /** Échange un média avec son voisin (sens : -1 = monter, +1 = descendre), puis envoie l'ordre complet. */
  function deplacer(liste, index, sens) {
    const nouvelle = [...liste]
    ;[nouvelle[index], nouvelle[index + sens]] = [nouvelle[index + sens], nouvelle[index]]
    // L'API attend tous les médias du bien : la liste modifiée, puis l'autre (photos ou plans) inchangée.
    const autre = liste === photos ? plans : photos
    executer(() => ordonnerMedias(bien.id, [...nouvelle, ...autre].map((media) => media.id)))
  }

  function supprimer(media) {
    const question = media.type === 'photo' ? 'Supprimer définitivement cette photo ?' : 'Supprimer définitivement ce plan ?'
    if (window.confirm(question)) executer(() => supprimerMedia(bien.id, media.id))
  }

  function listeDesMedias(titre, liste, maximum) {
    return (
      <div className="gestion-medias-groupe">
        <h3>
          {titre} <span className="texte-doux">({liste.length} / {maximum})</span>
        </h3>
        {liste.length === 0 ? (
          <p className="texte-doux">Aucun pour l’instant.</p>
        ) : (
          <ol className="gestion-medias-liste">
            {liste.map((media, index) => (
              <li key={media.id}>
                <img src={media.miniature} alt="" />
                <span className="gestion-medias-rang">
                  {media.type === 'photo' && index === 0 ? 'Photo principale' : `N° ${index + 1}`}
                </span>
                <div className="gestion-medias-actions">
                  <button type="button" className="btn btn-secondaire btn-petit" disabled={occupe || index === 0} onClick={() => deplacer(liste, index, -1)}>
                    ↑ Monter
                  </button>
                  <button type="button" className="btn btn-secondaire btn-petit" disabled={occupe || index === liste.length - 1} onClick={() => deplacer(liste, index, 1)}>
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
      <h2 id="titre-gestion-medias">Photos et plans de l’annonce</h2>

      <fieldset className="gestion-medias-envoi" disabled={occupe}>
        <legend>Ajouter des fichiers (JPEG, PNG ou WebP, 5 Mo maximum chacun)</legend>
        <div className="gestion-medias-type">
          <label className="case">
            <input type="radio" name="type-media" value="photo" checked={type === 'photo'} onChange={() => setType('photo')} /> Photos
          </label>
          <label className="case">
            <input type="radio" name="type-media" value="plan_2d" checked={type === 'plan_2d'} onChange={() => setType('plan_2d')} /> Plans 2D
          </label>
        </div>
        <label className="btn gestion-medias-choisir">
          Choisir des fichiers…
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

      {listeDesMedias('Photos', photos, MAXIMUM.photo)}
      {listeDesMedias('Plans 2D', plans, MAXIMUM.plan_2d)}
    </section>
  )
}
