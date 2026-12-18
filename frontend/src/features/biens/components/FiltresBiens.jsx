// Rôle : formulaire des filtres de recherche (transaction, ville, quartier, prix, surface, chambres, équipements).
// Ticket Jira : IMMO-17
import { useState } from 'react'
import './FiltresBiens.css'

const TRANSACTIONS = [
  { valeur: '', libelle: 'Tout' },
  { valeur: 'location', libelle: 'Louer' },
  { valeur: 'vente', libelle: 'Acheter' },
]

const CHAMPS = [
  { nom: 'ville', libelle: 'Ville', type: 'text', exemple: 'Casablanca' },
  { nom: 'quartier', libelle: 'Quartier', type: 'text', exemple: 'Maârif' },
  { nom: 'prix_min', libelle: 'Prix min (DH)', type: 'number' },
  { nom: 'prix_max', libelle: 'Prix max (DH)', type: 'number' },
  { nom: 'surface_min', libelle: 'Surface min (m²)', type: 'number' },
  { nom: 'surface_max', libelle: 'Surface max (m²)', type: 'number' },
  { nom: 'chambres_min', libelle: 'Chambres min', type: 'number' },
]

const EQUIPEMENTS = [
  { nom: 'ascenseur', libelle: 'Ascenseur' },
  { nom: 'parking', libelle: 'Parking' },
  { nom: 'piscine', libelle: 'Piscine' },
]

// Valeurs qu'accepte l'API comme « oui » (FILTER_VALIDATE_BOOLEAN) : un lien partagé ?ascenseur=true
// doit cocher la case, sinon l'API filtrerait alors que la case paraît décochée.
const VALEURS_COCHEES = ['1', 'true', 'on', 'yes']

function estCoche(valeur) {
  return VALEURS_COCHEES.includes(String(valeur ?? '').trim().toLowerCase())
}

/**
 * valeurs : filtres actuels (chaînes, lus dans l'URL).
 * onAppliquer(filtres) : appelé avec les nouveaux filtres.
 * erreurs : messages de validation renvoyés par l'API, par nom de champ.
 * Le parent remonte ce composant (prop key) quand l'URL change, pour repartir des bonnes valeurs.
 */
export default function FiltresBiens({ valeurs, onAppliquer, erreurs = {} }) {
  const [brouillon, setBrouillon] = useState(valeurs)

  function changer(nom, valeur) {
    setBrouillon((precedent) => ({ ...precedent, [nom]: valeur }))
  }

  function choisirTransaction(transaction) {
    // Louer / Acheter s'applique tout de suite, comme sur l'ancienne page.
    const suivant = { ...brouillon, transaction }
    setBrouillon(suivant)
    onAppliquer(suivant)
  }

  function appliquer(evenement) {
    evenement.preventDefault()
    onAppliquer(brouillon)
  }

  function reinitialiser() {
    setBrouillon({})
    onAppliquer({})
  }

  return (
    <form className="filtres-biens" onSubmit={appliquer} role="search" aria-label="Filtres de recherche">
      <div className="segmente" role="group" aria-label="Type de transaction">
        {TRANSACTIONS.map(({ valeur, libelle }) => (
          <button
            key={libelle}
            type="button"
            aria-pressed={(brouillon.transaction ?? '') === valeur}
            onClick={() => choisirTransaction(valeur)}
          >
            {libelle}
          </button>
        ))}
      </div>

      <div className="filtres-biens-grille">
        {CHAMPS.map(({ nom, libelle, type, exemple }) => (
          <div key={nom}>
            <label htmlFor={`filtre-${nom}`}>{libelle}</label>
            <input
              id={`filtre-${nom}`}
              type={type}
              min={type === 'number' ? 0 : undefined}
              inputMode={type === 'number' ? 'numeric' : undefined}
              placeholder={exemple}
              value={brouillon[nom] ?? ''}
              onChange={(e) => changer(nom, e.target.value)}
              aria-invalid={erreurs[nom] ? 'true' : undefined}
              aria-describedby={erreurs[nom] ? `erreur-${nom}` : undefined}
            />
            {erreurs[nom] && (
              <p className="erreur" id={`erreur-${nom}`}>
                {erreurs[nom]}
              </p>
            )}
          </div>
        ))}
      </div>

      <div className="filtres-biens-pied">
        <div className="filtres-biens-equipements" role="group" aria-label="Équipements">
          {EQUIPEMENTS.map(({ nom, libelle }) => (
            <label key={nom} className="case">
              <input
                type="checkbox"
                checked={estCoche(brouillon[nom])}
                onChange={(e) => changer(nom, e.target.checked ? '1' : '')}
              />
              {libelle}
            </label>
          ))}
        </div>

        <div className="filtres-biens-actions">
          <button type="button" className="btn btn-discret" onClick={reinitialiser}>
            Réinitialiser
          </button>
          <button type="submit" className="btn">
            Rechercher
          </button>
        </div>
      </div>
    </form>
  )
}
