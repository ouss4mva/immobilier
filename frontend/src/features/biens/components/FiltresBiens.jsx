// Rôle : barre des filtres de recherche. Sur une ligne : type d'annonce, ville, quartier, prix et
// « Rechercher » ; surface, chambres et équipements sont dans « Plus de filtres », replié par défaut.
// Tickets Jira : IMMO-17, IMMO-15 (un prix n'a de sens qu'avec une seule unité : vente, mois ou nuit)
import { useState } from 'react'
import Icone from '../../../shared/components/Icone'
import ChampFiltre from './ChampFiltre'
import { CHAMPS_FILTRES, CHAMPS_PRIX, EQUIPEMENTS, estCoche, sansPrix, TRANSACTIONS, UNITES_PRIX } from './champsFiltres'
import './FiltresBiens.css'

const CHAMPS_PRINCIPAUX = CHAMPS_FILTRES.filter((champ) => !champ.avance)
const CHAMPS_AVANCES = CHAMPS_FILTRES.filter((champ) => champ.avance)

/** Nombre de filtres avancés remplis : affiché sur le bouton « Plus de filtres ». */
function nombreFiltresAvances(valeurs) {
  const champs = CHAMPS_AVANCES.filter(({ nom }) => String(valeurs[nom] ?? '').trim() !== '').length
  const equipements = EQUIPEMENTS.filter(({ nom }) => estCoche(valeurs[nom])).length
  return champs + equipements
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

  const unitePrix = UNITES_PRIX[brouillon.transaction]

  /** Le type d'annonce s'applique tout de suite ; changer de type vide les prix (autre unité). */
  function choisirTransaction(transaction) {
    const base = transaction === (brouillon.transaction ?? '') ? brouillon : sansPrix(brouillon)
    const suivant = { ...base, transaction }
    setBrouillon(suivant)
    onAppliquer(suivant)
  }

  /** Sans unité de prix, un prix resté dans un ancien lien n'est pas envoyé (l'API le refuserait). */
  function appliquer(evenement) {
    evenement.preventDefault()
    onAppliquer(unitePrix ? brouillon : sansPrix(brouillon))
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

        {CHAMPS_PRINCIPAUX.map((champ) => {
          const estPrix = CHAMPS_PRIX.includes(champ.nom)
          return (
            <ChampFiltre
              key={champ.nom}
              champ={champ}
              valeur={brouillon[champ.nom]}
              erreur={erreurs[champ.nom]}
              onChange={changer}
              libelle={estPrix ? champ.libelle.replace('DH', unitePrix ?? 'DH') : champ.libelle}
              desactive={estPrix && !unitePrix}
              aide={estPrix && !unitePrix ? 'aide-prix' : undefined}
            />
          )
        })}

        <button type="button" className="btn btn-secondaire filtres-biens-plus" aria-expanded={plusOuvert} aria-controls="filtres-avances" onClick={() => setPlusOuvert(!plusOuvert)}>
          <Icone nom="filtres" taille={18} /> Plus de filtres
          {nombreAvances > 0 && <span className="filtres-biens-pastille">{nombreAvances}</span>}
        </button>
        <button type="submit" className="btn filtres-biens-chercher">
          <Icone nom="recherche" taille={18} /> Rechercher
        </button>
      </div>

      {!unitePrix && (
        <p className="filtres-biens-aide" id="aide-prix">
          Pour filtrer par prix, choisissez Acheter, Au mois ou À la nuit.
        </p>
      )}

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
