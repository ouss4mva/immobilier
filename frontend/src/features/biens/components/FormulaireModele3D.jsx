// Rôle : formulaire d'envoi d'un modèle 3D (.glb) avec le crédit de son auteur (nom, licence, lien).
// Ticket Jira : IMMO-20
// Le modèle envoyé attend sa publication : l'agence vérifie l'aperçu, puis clique sur « Publier ».
import { useState } from 'react'
import { envoyerModele3d } from '../api/modeles3d'
import { LICENCES, TYPES_MODELE } from '../libelles'
import { messageErreur } from '../messagesErreur'
import './FormulaireModele3D.css'

const POIDS_MAX_OCTETS = 30 * 1024 * 1024

export default function FormulaireModele3D({ bienId, typeInitial, surEnvoi }) {
  const [champs, setChamps] = useState({ type: typeInitial, creditAuteur: '', creditLicence: 'CC-BY', creditUrl: '' })
  const [fichier, setFichier] = useState(null)
  const [progression, setProgression] = useState(null) // pourcentage pendant l'envoi, null sinon
  const [erreur, setErreur] = useState('')
  const [reussite, setReussite] = useState('')

  /** Recopie la saisie d'un champ (son attribut name) dans l'état du formulaire. */
  function modifier(evenement) {
    const { name, value } = evenement.target
    setChamps((precedents) => ({ ...precedents, [name]: value }))
  }

  /** Envoie le modèle et son crédit, vide le formulaire, puis recharge la fiche. */
  async function envoyer(evenement) {
    evenement.preventDefault()
    const formulaire = evenement.currentTarget
    setErreur('')
    setReussite('')

    // Vérifié aussi par l'API ; ici, on évite d'envoyer 100 Mo pour rien.
    if (fichier.size > POIDS_MAX_OCTETS) {
      setErreur('Le fichier dépasse 30 Mo.')
      return
    }

    setProgression(0)
    try {
      await envoyerModele3d(bienId, { fichier, ...champs }, setProgression)
      formulaire.reset()
      setFichier(null)
      setChamps({ type: champs.type, creditAuteur: '', creditLicence: 'CC-BY', creditUrl: '' })
      setReussite('Modèle envoyé : regardez l’aperçu, puis publiez-le.')
      await surEnvoi()
    } catch (raison) {
      setErreur(messageErreur(raison))
    } finally {
      setProgression(null)
    }
  }

  return (
    <form className="gestion-3d-formulaire" onSubmit={envoyer}>
      <fieldset disabled={progression !== null}>
        <legend>Ajouter un modèle 3D (.glb, 30 Mo maximum)</legend>

        <label>
          Type de vue
          <select name="type" value={champs.type} onChange={modifier}>
            {Object.entries(TYPES_MODELE).map(([valeur, libelle]) => (
              <option key={valeur} value={valeur}>
                {libelle}
              </option>
            ))}
          </select>
        </label>

        <label>
          Fichier .glb
          <input type="file" accept=".glb,model/gltf-binary" required onChange={(e) => setFichier(e.target.files[0] ?? null)} />
        </label>

        <label>
          Auteur du modèle
          <input type="text" name="creditAuteur" value={champs.creditAuteur} onChange={modifier} required maxLength={255} />
        </label>

        <label>
          Licence
          <select name="creditLicence" value={champs.creditLicence} onChange={modifier}>
            {Object.entries(LICENCES).map(([valeur, libelle]) => (
              <option key={valeur} value={valeur}>
                {libelle}
              </option>
            ))}
          </select>
        </label>

        <label>
          Lien vers le modèle (facultatif)
          <input type="url" name="creditUrl" value={champs.creditUrl} onChange={modifier} placeholder="https://sketchfab.com/…" maxLength={500} />
        </label>

        <button type="submit" className="btn">
          Envoyer le modèle
        </button>
      </fieldset>

      {progression !== null && <progress max="100" value={progression} aria-label="Envoi du modèle 3D" />}
      {erreur && (
        <p className="gestion-3d-erreur" role="alert">
          {erreur}
        </p>
      )}
      {reussite && (
        <p className="gestion-3d-reussite" role="status">
          {reussite}
        </p>
      )}
    </form>
  )
}
