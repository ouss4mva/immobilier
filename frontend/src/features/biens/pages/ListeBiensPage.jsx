// Rôle : page de la liste des annonces avec filtres de recherche et carte interactive (IMMO-18).
// Tickets Jira : IMMO-16, IMMO-17, IMMO-18
import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { CartesSquelettes } from '../../../shared/components/CarteBien'
import Icone from '../../../shared/components/Icone'
import { rechercherBiens } from '../api/biensApi'
import CarteAnnonce from '../components/CarteAnnonce'
import CarteInteractive from '../components/CarteInteractive'
import { CHAMPS_FILTRES } from '../components/champsFiltres'
import FiltresBiens from '../components/FiltresBiens'
import './ListeBiensPage.css'

// Champs dont FiltresBiens affiche lui-même l'erreur, sous la saisie.
const CHAMPS_AVEC_ERREUR_AFFICHEE = new Set(CHAMPS_FILTRES.map(({ nom }) => nom))

// Filtres sans champ de saisie : leur erreur s'affiche dans la page, précédée de ce libellé.
const LIBELLES_SANS_CHAMP = {
  transaction: 'Louer / Acheter',
  ascenseur: 'Ascenseur',
  parking: 'Parking',
  piscine: 'Piscine',
}

const TITRES = {
  location: 'Biens à louer',
  location_courte: 'Locations courte durée',
  location_longue: 'Biens à louer',
  vente: 'Biens à vendre',
}

// Les filtres vivent dans l'URL (/biens?transaction=location&ascenseur=1) : une recherche se partage,
// et le bouton « retour » revient à la recherche précédente.
function filtresDepuisUrl(params) {
  return Object.fromEntries([...params].filter(([nom]) => nom !== 'page'))
}

// Messages de validation de l'API (422) : le premier message de chaque champ.
function premiersMessages(erreurs = {}) {
  return Object.fromEntries(Object.entries(erreurs).map(([champ, messages]) => [champ, messages[0]]))
}

// Erreurs qu'aucun champ du formulaire n'affiche (transaction, équipements, paramètre d'un lien partagé…).
function erreursSansChamp(erreurs) {
  return Object.entries(erreurs)
    .filter(([champ]) => !CHAMPS_AVEC_ERREUR_AFFICHEE.has(champ))
    .map(([champ, message]) => ({ champ, texte: `${LIBELLES_SANS_CHAMP[champ] ?? champ} : ${message}` }))
}

export default function ListeBiensPage() {
  const [params, setParams] = useSearchParams()
  const recherche = params.toString()
  const filtres = filtresDepuisUrl(params)
  const page = Math.max(1, Number(params.get('page')) || 1)

  const [essai, setEssai] = useState(0)
  // `resultat.cle` dit à quelle recherche correspondent les données : tant qu'elle diffère, on charge.
  const cle = `${recherche}|${essai}`
  const [resultat, setResultat] = useState({ cle: null, biens: [], meta: null, erreurs: {}, echec: false })
  const chargement = resultat.cle !== cle

  useEffect(() => {
    let actif = true
    const courants = new URLSearchParams(recherche)

    rechercherBiens(filtresDepuisUrl(courants), Math.max(1, Number(courants.get('page')) || 1))
      .then((reponse) => {
        if (actif) setResultat({ cle, biens: reponse.data, meta: reponse.meta, erreurs: {}, echec: false })
      })
      .catch((erreur) => {
        if (!actif) return
        const erreurs = erreur.response?.status === 422 ? premiersMessages(erreur.response.data.errors) : {}
        setResultat({ cle, biens: [], meta: null, erreurs, echec: true })
      })

    return () => {
      actif = false
    }
  }, [cle, recherche])

  function appliquerFiltres(nouveaux) {
    // Nouveaux filtres : on repart de la page 1.
    const suivant = new URLSearchParams()
    Object.entries(nouveaux).forEach(([nom, valeur]) => {
      if (valeur !== undefined && valeur !== null && String(valeur).trim() !== '') suivant.set(nom, String(valeur).trim())
    })
    setParams(suivant)
  }

  function allerPage(numero) {
    const suivant = new URLSearchParams(params)
    suivant.set('page', String(numero))
    setParams(suivant)
  }

  const total = resultat.meta?.total ?? 0
  const derniere = resultat.meta?.last_page ?? 1
  const filtresInvalides = Object.keys(resultat.erreurs).length > 0
  const messagesSansChamp = erreursSansChamp(resultat.erreurs)
  const titre = TITRES[filtres.transaction] ?? 'Tous les biens'

  return (
    <div className="conteneur page">
      <div className="entete-liste">
        <h1>
          {titre}
          {filtres.ville && ` à ${filtres.ville}`}
        </h1>
        {!chargement && !resultat.echec && (
          <p aria-live="polite">
            {total} {total > 1 ? 'biens' : 'bien'}
          </p>
        )}
      </div>

      <FiltresBiens key={recherche} valeurs={filtres} onAppliquer={appliquerFiltres} erreurs={resultat.erreurs} />

      {/* Mêmes filtres que la liste (lus dans l'URL) : la carte se met à jour avec eux. */}
      <CarteInteractive filtres={filtres} />

      {chargement ? (
        <CartesSquelettes />
      ) : messagesSansChamp.length > 0 ? (
        // Aucun champ ne peut signaler ces erreurs : on montre le message de l'API.
        <div className="etat-vide" role="alert">
          <Icone nom="alerte" taille={36} />
          <h2>Filtre non valide</h2>
          {messagesSansChamp.map(({ champ, texte }) => (
            <p key={champ}>{texte}</p>
          ))}
          <button type="button" className="btn btn-secondaire" onClick={() => appliquerFiltres({})}>
            Effacer les filtres
          </button>
        </div>
      ) : filtresInvalides ? (
        <div className="etat-vide">
          <Icone nom="alerte" taille={36} />
          <h2>Vérifiez les filtres</h2>
          <p>Certains filtres ne sont pas valides : corrigez les champs signalés.</p>
        </div>
      ) : resultat.echec ? (
        <div className="etat-vide">
          <Icone nom="alerte" taille={36} />
          <h2>Impossible de charger les biens</h2>
          <p>Vérifiez votre connexion, puis réessayez.</p>
          <button type="button" className="btn" onClick={() => setEssai(essai + 1)}>
            Réessayer
          </button>
        </div>
      ) : resultat.biens.length === 0 ? (
        <div className="etat-vide">
          <Icone nom="recherche" taille={36} />
          <h2>Aucun bien ne correspond</h2>
          <p>Élargissez la recherche : moins de filtres, un prix plus large ou une autre ville.</p>
          {params.size > 0 && (
            <button type="button" className="btn btn-secondaire" onClick={() => appliquerFiltres({})}>
              Effacer les filtres
            </button>
          )}
        </div>
      ) : (
        <>
          <div className="grille-biens">
            {resultat.biens.map((bien) => (
              <CarteAnnonce key={bien.id} bien={bien} />
            ))}
          </div>

          {derniere > 1 && (
            <nav className="pagination" aria-label="Pages de résultats">
              <button type="button" className="btn btn-secondaire" disabled={page <= 1} onClick={() => allerPage(page - 1)}>
                <Icone nom="gauche" taille={18} /> Précédente
              </button>
              <span aria-current="page">
                Page {page} sur {derniere}
              </span>
              <button type="button" className="btn btn-secondaire" disabled={page >= derniere} onClick={() => allerPage(page + 1)}>
                Suivante <Icone nom="droite" taille={18} />
              </button>
            </nav>
          )}
        </>
      )}
    </div>
  )
}
