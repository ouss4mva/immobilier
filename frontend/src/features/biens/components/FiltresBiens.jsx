// Rôle : barre des filtres de recherche. Sur une ligne : Tout / Louer / Acheter, ville, quartier, prix et
// « Rechercher » ; surface, chambres et équipements sont dans « Plus de filtres », replié par défaut.
// Ticket Jira : IMMO-17
import { useState } from 'react'
import Icone from '../../../shared/components/Icone'
import { CHAMPS_FILTRES } from './champsFiltres'
import './FiltresBiens.css'

const TRANSACTIONS = [
  { valeur: '', libelle: 'Tout' },
  { valeur: 'location', libelle: 'Louer' },
  { valeur: 'vente', libelle: 'Acheter' },
]

const EQUIPEMENTS = [
  { nom: 'ascenseur', libelle: 'Ascenseur' },
  { nom: 'parking', libelle: 'Parking' },
  { nom: 'piscine', libelle: 'Piscine' },
]

const CHAMPS_PRINCIPAUX = CHAMPS_FILTRES.filter((champ) => !champ.avance)
const CHAMPS_AVANCES = CHAMPS_FILTRES.filter((champ) => champ.avance)

// Valeurs qu'accepte l'API comme « oui » (FILTER_VALIDATE_BOOLEAN) : un lien partagé ?ascenseur=true
// doit cocher la case, sinon l'API filtrerait alors que la case paraît décochée.
const VALEURS_COCHEES = ['1', 'true', 'on', 'yes']

function estCoche(valeur) {
  return VALEURS_COCHEES.includes(String(valeur ?? '').trim().toLowerCase())
}

/** Nombre de filtres avancés remplis : affiché sur le bouton « Plus de filtres ». */
function nombreFiltresAvances(valeurs) {
  const champs = CHAMPS_AVANCES.filter(({ nom }) => String(valeurs[nom] ?? '').trim() !== '').length
  const equipements = EQUIPEMENTS.filter(({ nom }) => estCoche(valeurs[nom])).length
  return champs + equipements
}

/** Un champ de saisie avec son libellé et, s'il y en a un, le message d'erreur de l'API. */
function ChampFiltre({ champ, valeur, erreur, onChange }) {
  const { nom, libelle, type, exemple } = champ
  return (
    <div className="filtre-champ">
      <label htmlFor={`filtre-${nom}`}>{libelle}</label>
      <input
        id={`filtre-${nom}`}
        type={type}
        min={type === 'number' ? 0 : undefined}
        inputMode={type === 'number' ? 'numeric' : undefined}
        placeholder={exemple}
        value={valeur ?? ''}
        onChange={(e) => onChange(nom, e.target.value)}
        aria-invalid={erreur ? 'true' : undefined}
        aria-describedby={erreur ? `erreur-${nom}` : undefined}
      />
      {erreur && (
        <p className="erreur" id={`erreur-${nom}`}>
          {erreur}
        </p>
      )}
    </div>
  )
}

/**
 * valeurs : filtres actuels (chaînes, lus dans l'URL).
 * onAppliquer(filtres) : appelé avec les nouveaux filtres.
 * erreurs : messages de validation renvoyés par l'API, par nom de champ. Seuls ceux des CHAMPS_FILTRES
 * s'affichent ici ; ListeBiensPage affiche les autres (transaction, équipements…).
 * Le parent remonte ce composant (prop key) quand l'URL change, pour repartir des bonnes valeurs.
 */
export default function FiltresBiens({ valeurs, onAppliquer, erreurs = {} }) {
  const [brouillon, setBrouillon] = useState(valeurs)
  const nombreAvances = nombreFiltresAvances(valeurs)
  // Ouvert d'emblée si un filtre avancé est déjà rempli ou refusé par l'API : on ne cache rien d'actif.
  const [plusOuvert, setPlusOuvert] = useState(nombreAvances > 0 || CHAMPS_AVANCES.some(({ nom }) => erreurs[nom]))

  function changer(nom, valeur) {
    setBrouillon((precedent) => ({ ...precedent, [nom]: valeur }))
  }

  /** Louer / Acheter s'applique tout de suite, sans cliquer sur « Rechercher ». */
  function choisirTransaction(transaction) {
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
      <div className="filtres-biens-ligne">
        <div className="segmente filtres-biens-transaction" role="group" aria-label="Type de transaction">
          {TRANSACTIONS.map(({ valeur, libelle }) => (
            <button key={libelle} type="button" aria-pressed={(brouillon.transaction ?? '') === valeur} onClick={() => choisirTransaction(valeur)}>
              {libelle}
            </button>
          ))}
        </div>

        {CHAMPS_PRINCIPAUX.map((champ) => (
          <ChampFiltre key={champ.nom} champ={champ} valeur={brouillon[champ.nom]} erreur={erreurs[champ.nom]} onChange={changer} />
        ))}

        <button type="button" className="btn btn-secondaire filtres-biens-plus" aria-expanded={plusOuvert} aria-controls="filtres-avances" onClick={() => setPlusOuvert(!plusOuvert)}>
          <Icone nom="filtres" taille={18} /> Plus de filtres
          {nombreAvances > 0 && <span className="filtres-biens-pastille">{nombreAvances}</span>}
        </button>
        <button type="submit" className="btn filtres-biens-chercher">
          <Icone nom="recherche" taille={18} /> Rechercher
        </button>
      </div>

      {plusOuvert && (
        <div id="filtres-avances" className="filtres-biens-avances">
          {CHAMPS_AVANCES.map((champ) => (
            <ChampFiltre key={champ.nom} champ={champ} valeur={brouillon[champ.nom]} erreur={erreurs[champ.nom]} onChange={changer} />
          ))}
          <div className="filtres-biens-equipements" role="group" aria-label="Équipements">
            {EQUIPEMENTS.map(({ nom, libelle }) => (
              <label key={nom} className="case">
                <input type="checkbox" checked={estCoche(brouillon[nom])} onChange={(e) => changer(nom, e.target.checked ? '1' : '')} />
                {libelle}
              </label>
            ))}
          </div>
          <button type="button" className="btn btn-discret filtres-biens-reinitialiser" onClick={reinitialiser}>
            Réinitialiser
          </button>
        </div>
      )}
    </form>
  )
}
