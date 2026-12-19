// Rôle : page de la liste des annonces : filtres en haut, résultats à gauche, carte interactive à droite.
// Sur un écran étroit, un bouton « Liste / Carte » montre l'un ou l'autre.
// Tickets Jira : IMMO-16, IMMO-17, IMMO-18
import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import Icone from '../../../shared/components/Icone'
import { useEcranLarge } from '../../../shared/utils/useEcranLarge'
import { rechercherBiens } from '../api/biensApi'
import CarteInteractive from '../components/CarteInteractive'
import FiltresBiens from '../components/FiltresBiens'
import ResultatsBiens from '../components/ResultatsBiens'
import {
  erreursSansChamp,
  filtresDepuisUrl,
  pageDepuisUrl,
  premiersMessages,
  urlDepuisFiltres,
} from '../rechercheUrl'
import './ListeBiensPage.css'

// Titre de la page selon le type d'annonce recherché.
const TITRES = {
  location: 'Biens à louer',
  location_courte: 'Locations à la nuit',
  location_longue: 'Biens à louer au mois',
  vente: 'Biens à vendre',
}

export default function ListeBiensPage() {
  const [params, setParams] = useSearchParams()
  const recherche = params.toString()
  const filtres = filtresDepuisUrl(params)
  const page = pageDepuisUrl(params)

  const ecranLarge = useEcranLarge()
  const [vueEtroite, setVueEtroite] = useState('liste') // écran étroit : 'liste' ou 'carte'

  const [essai, setEssai] = useState(0)
  // `resultat.cle` dit à quelle recherche correspondent les données : tant qu'elle diffère, on charge.
  const cle = `${recherche}|${essai}`
  const [resultat, setResultat] = useState({ cle: null, biens: [], meta: null, erreurs: {}, echec: false })
  const chargement = resultat.cle !== cle

  useEffect(() => {
    let actif = true
    const courants = new URLSearchParams(recherche)

    rechercherBiens(filtresDepuisUrl(courants), pageDepuisUrl(courants))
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

  /** Applique de nouveaux filtres : on repart de la page 1. */
  function appliquerFiltres(nouveaux) {
    setParams(urlDepuisFiltres(nouveaux))
  }

  /** Change de page et remonte en haut des résultats. */
  function allerPage(numero) {
    const suivant = new URLSearchParams(params)
    suivant.set('page', String(numero))
    setParams(suivant)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  const total = resultat.meta?.total ?? 0
  const titre = TITRES[filtres.transaction] ?? 'Tous les biens'
  const montrerListe = ecranLarge || vueEtroite === 'liste'
  const montrerCarte = ecranLarge || vueEtroite === 'carte'

  return (
    <div className="conteneur page liste-biens">
      <div className="entete-liste">
        <h1>
          {titre}
          {filtres.ville && ` à ${filtres.ville}`}
        </h1>
        {!chargement && !resultat.echec && (
          <p aria-live="polite">
            {total} {total > 1 ? 'biens trouvés' : 'bien trouvé'}
          </p>
        )}
      </div>

      <FiltresBiens key={recherche} valeurs={filtres} onAppliquer={appliquerFiltres} erreurs={resultat.erreurs} />

      {!ecranLarge && (
        <div className="segmente liste-biens-bascule" role="group" aria-label="Affichage des résultats">
          <button type="button" aria-pressed={vueEtroite === 'liste'} onClick={() => setVueEtroite('liste')}>
            <Icone nom="liste" taille={18} /> Liste
          </button>
          <button type="button" aria-pressed={vueEtroite === 'carte'} onClick={() => setVueEtroite('carte')}>
            <Icone nom="carte" taille={18} /> Carte
          </button>
        </div>
      )}

      <div className="liste-biens-corps">
        {montrerListe && (
          <section className="liste-biens-resultats" aria-label="Résultats">
            <ResultatsBiens
              etat={{
                chargement,
                biens: resultat.biens,
                echec: resultat.echec,
                filtresInvalides: Object.keys(resultat.erreurs).length > 0,
                messagesSansChamp: erreursSansChamp(resultat.erreurs),
                aDesFiltres: params.size > 0,
                page,
                derniere: resultat.meta?.last_page ?? 1,
              }}
              onEffacer={() => appliquerFiltres({})}
              onReessayer={() => setEssai(essai + 1)}
              onPage={allerPage}
            />
          </section>
        )}

        {/* Mêmes filtres que la liste (lus dans l'URL) : la carte se met à jour avec eux. */}
        {montrerCarte && (
          <aside className="liste-biens-carte">
            <CarteInteractive filtres={filtres} />
          </aside>
        )}
      </div>
    </div>
  )
}
