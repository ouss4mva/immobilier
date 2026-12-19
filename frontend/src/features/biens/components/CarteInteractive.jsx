// Rôle : carte interactive des annonces et « autour de moi ».
// Tickets Jira : IMMO-18, IMMO-19 (photo principale dans la bulle)
//
// Deux modes, sur la même carte :
// - résultats : les biens des filtres de recherche (GET /api/biens/carte), resynchronisés à chaque changement ;
// - autour de moi : les biens en location autour d'une position (navigateur ou ville choisie), dans un cercle
//   dont le rayon se règle de 1 à 50 km. Changer les filtres ramène au mode résultats.
// La carte reste toujours affichée : chargement, erreur ou absence de résultat sont dits au-dessus.
import { useEffect, useMemo, useState } from 'react'
import { Circle, CircleMarker, MapContainer, Popup, TileLayer, useMap } from 'react-leaflet'
import { Link } from 'react-router-dom'
import Icone from '../../../shared/components/Icone'
import Photo from '../../../shared/components/Photo'
import { ATTRIBUTION_OSM, TUILES_OSM } from '../../../shared/leaflet'
import { formaterPrix } from '../../../shared/utils/format'
import { autourDeMoi, pointsCarte } from '../api/biensApi'
import { UNITES_PRIX } from '../libelles'
import './CarteInteractive.css'

const CENTRE_MAROC = [31.8, -7.1]
const ZOOM_MAROC = 5

const RAYON_MIN_KM = 1
const RAYON_MAX_KM = 50
const RAYON_DEFAUT_KM = 5

// L'API « autour de moi » renvoie 20 biens par page : au-delà de 10 pages, on garde les 200 plus proches.
const PAGES_MAX = 10

// Repli quand la géolocalisation est refusée ou indisponible : centre de quelques grandes villes.
const VILLES = [
  { nom: 'Casablanca', lat: 33.5731, lng: -7.5898 },
  { nom: 'Rabat', lat: 34.0209, lng: -6.8416 },
  { nom: 'Marrakech', lat: 31.6295, lng: -7.9811 },
  { nom: 'Tanger', lat: 35.7595, lng: -5.834 },
  { nom: 'Fès', lat: 34.0331, lng: -5.0003 },
  { nom: 'Agadir', lat: 30.4278, lng: -9.5981 },
]

// Codes de GeolocationPositionError.
const MESSAGES_GEOLOCALISATION = {
  1: 'Vous avez refusé l’accès à votre position.',
  2: 'Votre position est introuvable pour le moment.',
  3: 'La géolocalisation a mis trop de temps à répondre.',
}

const KM_PAR_DEGRE = 111.32

// La carte dessine sur un canvas (preferCanvas, plus léger pour 500 points) : les classes CSS ne s'y
// appliquent pas, d'où les couleurs écrites ici. Ce sont celles des jetons --accent et --ochre.
const ACCENT = '#1f4ec9'
const OCRE = '#c48a2c'
const STYLE_BIEN = { color: '#ffffff', weight: 2, fillColor: ACCENT, fillOpacity: 0.9 }
const STYLE_POSITION = { color: '#ffffff', weight: 3, fillColor: OCRE, fillOpacity: 1 }
const STYLE_CERCLE = { color: ACCENT, weight: 2, fillColor: ACCENT, fillOpacity: 0.08 }

function messageErreur(erreur, parDefaut) {
  const erreurs = erreur.response?.status === 422 ? erreur.response.data?.errors : null
  const premier = erreurs && Object.values(erreurs)[0]?.[0]
  return premier ?? parDefaut
}

// Toutes les pages « autour de moi », jusqu'à PAGES_MAX.
async function chargerAutourDeMoi({ lat, lng, rayonKm }) {
  const biens = []
  let page = 1
  let derniere = 1
  let total = 0

  do {
    const reponse = await autourDeMoi({ lat, lng, rayonKm, page })
    biens.push(...reponse.data)
    derniere = reponse.meta?.last_page ?? 1
    total = reponse.meta?.total ?? biens.length
    page += 1
  } while (page <= derniere && page <= PAGES_MAX)

  return { biens, total, tronque: derniere > PAGES_MAX }
}

// Rectangle qui contient le cercle, pour y recadrer la carte.
function limitesDuCercle({ lat, lng }, rayonKm) {
  const ecartLat = rayonKm / KM_PAR_DEGRE
  const ecartLng = rayonKm / (KM_PAR_DEGRE * Math.cos((lat * Math.PI) / 180))
  return [
    [lat - ecartLat, lng - ecartLng],
    [lat + ecartLat, lng + ecartLng],
  ]
}

function limitesDesPoints(points) {
  const lats = points.map((p) => p.latitude)
  const lngs = points.map((p) => p.longitude)
  return [
    [Math.min(...lats), Math.min(...lngs)],
    [Math.max(...lats), Math.max(...lngs)],
  ]
}

// Recadre la carte quand les limites changent (sans limites : vue du Maroc).
function Recadrer({ limites }) {
  const carte = useMap()

  useEffect(() => {
    if (limites) carte.fitBounds(limites, { padding: [24, 24], maxZoom: 15 })
    else carte.setView(CENTRE_MAROC, ZOOM_MAROC)
  }, [carte, limites])

  return null
}

export default function CarteInteractive({ filtres = {} }) {
  // Les filtres arrivent de l'URL : leur forme texte sert de clé de synchronisation.
  const cleFiltres = new URLSearchParams(filtres).toString()
  const [essai, setEssai] = useState(0)

  // ---- Mode résultats : points des filtres de recherche.
  const cleCarte = `${cleFiltres}|${essai}`
  const [carte, setCarte] = useState({ cle: null, points: [], meta: null, erreur: null })
  const chargementCarte = carte.cle !== cleCarte

  useEffect(() => {
    let actif = true
    pointsCarte(Object.fromEntries(new URLSearchParams(cleFiltres)))
      .then((reponse) => {
        if (actif) setCarte({ cle: cleCarte, points: reponse.data, meta: reponse.meta, erreur: null })
      })
      .catch((erreur) => {
        if (actif) setCarte({ cle: cleCarte, points: [], meta: null, erreur: messageErreur(erreur, 'Impossible de charger la carte. Vérifiez votre connexion, puis réessayez.') })
      })
    return () => {
      actif = false
    }
  }, [cleCarte, cleFiltres])

  // ---- Mode autour de moi : position choisie pour ces filtres-là, rayon réglable.
  const [position, setPosition] = useState(null)
  const [geolocalisation, setGeolocalisation] = useState({ etat: 'inactive', message: null })
  const [rayon, setRayon] = useState(RAYON_DEFAUT_KM)
  const [rayonApplique, setRayonApplique] = useState(RAYON_DEFAUT_KM)
  const enAutour = position !== null && position.cleFiltres === cleFiltres

  // Le curseur redessine le cercle tout de suite, mais n'interroge l'API qu'une fois immobile.
  useEffect(() => {
    const minuteur = setTimeout(() => setRayonApplique(rayon), 300)
    return () => clearTimeout(minuteur)
  }, [rayon])

  const cleAutour = enAutour ? `${position.lat}|${position.lng}|${rayonApplique}|${essai}` : null
  const [autour, setAutour] = useState({ cle: null, biens: [], total: 0, tronque: false, erreur: null })
  const chargementAutour = cleAutour !== null && autour.cle !== cleAutour

  useEffect(() => {
    if (cleAutour === null) return undefined
    let actif = true
    const [lat, lng, rayonKm] = cleAutour.split('|').map(Number)
    chargerAutourDeMoi({ lat, lng, rayonKm })
      .then((resultat) => {
        if (actif) setAutour({ cle: cleAutour, ...resultat, erreur: null })
      })
      .catch((erreur) => {
        if (actif) setAutour({ cle: cleAutour, biens: [], total: 0, tronque: false, erreur: messageErreur(erreur, 'Impossible de chercher autour de cette position. Vérifiez votre connexion, puis réessayez.') })
      })
    return () => {
      actif = false
    }
  }, [cleAutour])

  function choisirPosition(lat, lng, libelle) {
    setPosition({ lat, lng, libelle, cleFiltres })
  }

  function demanderPosition() {
    if (!('geolocation' in navigator)) {
      setGeolocalisation({ etat: 'echec', message: 'Votre navigateur ne permet pas la géolocalisation.' })
      return
    }
    setGeolocalisation({ etat: 'demande', message: null })
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => {
        setGeolocalisation({ etat: 'inactive', message: null })
        choisirPosition(coords.latitude, coords.longitude, 'votre position')
      },
      (erreur) => {
        setGeolocalisation({ etat: 'echec', message: MESSAGES_GEOLOCALISATION[erreur.code] ?? 'La géolocalisation est indisponible.' })
      },
      { timeout: 10000, maximumAge: 60000 },
    )
  }

  function choisirVille(nom) {
    const ville = VILLES.find((v) => v.nom === nom)
    if (ville) choisirPosition(ville.lat, ville.lng, ville.nom)
  }

  // ---- Ce que montre la carte.
  const marqueurs = useMemo(
    () =>
      enAutour
        ? autour.biens
            .filter((bien) => bien.localisation)
            .map((bien) => ({
              id: bien.id,
              titre: bien.titre,
              prix: bien.prix,
              transaction: bien.transaction,
              distance: bien.distance_km,
              miniature: bien.photo_principale?.miniature ?? null,
              latitude: bien.localisation.latitude,
              longitude: bien.localisation.longitude,
            }))
        : carte.points,
    [enAutour, autour.biens, carte.points],
  )

  const limites = useMemo(() => {
    if (enAutour) return limitesDuCercle(position, rayon)
    return marqueurs.length > 0 ? limitesDesPoints(marqueurs) : null
  }, [enAutour, position, rayon, marqueurs])

  const villeChoisie = enAutour && VILLES.some((v) => v.nom === position.libelle) ? position.libelle : ''
  const erreur = enAutour ? autour.erreur : carte.erreur
  const chargement = enAutour ? chargementAutour : chargementCarte

  let etat
  if (chargement) {
    etat = enAutour ? `Recherche des biens en location autour de ${position.libelle}…` : 'Chargement de la carte…'
  } else if (erreur) {
    etat = erreur
  } else if (enAutour) {
    etat =
      autour.total === 0
        ? `Aucun bien en location à moins de ${rayonApplique} km de ${position.libelle}. Élargissez le rayon.`
        : `${autour.total} ${autour.total > 1 ? 'biens' : 'bien'} en location à moins de ${rayonApplique} km de ${position.libelle}` +
          (autour.tronque ? ` (les ${autour.biens.length} plus proches sont affichés).` : '.')
  } else {
    const nombre = carte.points.length
    etat =
      nombre === 0
        ? 'Aucun bien à placer sur la carte avec ces filtres.'
        : `${nombre} ${nombre > 1 ? 'biens' : 'bien'} sur la carte` +
          (carte.meta?.tronque ? ` (les ${carte.meta.max} plus récents : précisez les filtres pour voir les autres).` : '.')
  }

  return (
    <section className="carte-interactive" aria-label="Carte des biens">
      <div className="carte-interactive-barre">
        <button type="button" className="btn btn-secondaire" onClick={demanderPosition} disabled={geolocalisation.etat === 'demande'}>
          <Icone nom="pin" taille={18} /> {geolocalisation.etat === 'demande' ? 'Localisation…' : 'Autour de moi'}
        </button>

        {enAutour && (
          <>
            <label className="carte-interactive-rayon">
              Rayon : <strong>{rayon} km</strong>
              <input
                type="range"
                min={RAYON_MIN_KM}
                max={RAYON_MAX_KM}
                step={1}
                value={rayon}
                onChange={(e) => setRayon(Number(e.target.value))}
                aria-valuetext={`${rayon} kilomètres`}
              />
            </label>
            <button type="button" className="btn btn-discret" onClick={() => setPosition(null)}>
              Revenir aux résultats filtrés
            </button>
          </>
        )}
      </div>

      {geolocalisation.etat === 'echec' && (
        <div className="carte-interactive-repli" role="alert">
          <p>
            <Icone nom="alerte" taille={18} /> {geolocalisation.message} Choisissez une ville pour chercher autour d’elle.
          </p>
          <label htmlFor="carte-ville">Ville</label>
          <select id="carte-ville" value={villeChoisie} onChange={(e) => choisirVille(e.target.value)}>
            <option value="">Choisir une ville</option>
            {VILLES.map(({ nom }) => (
              <option key={nom} value={nom}>
                {nom}
              </option>
            ))}
          </select>
        </div>
      )}

      <div className="carte-interactive-etat" aria-live="polite">
        <p className={erreur && !chargement ? 'erreur' : undefined}>{etat}</p>
        {enAutour && !chargement && !erreur && <p className="aide">« Autour de moi » montre tous les biens en location : les autres filtres ne s’y appliquent pas.</p>}
        {erreur && !chargement && (
          <button type="button" className="btn btn-discret" onClick={() => setEssai(essai + 1)}>
            Réessayer
          </button>
        )}
      </div>

      <MapContainer center={CENTRE_MAROC} zoom={ZOOM_MAROC} scrollWheelZoom={false} preferCanvas className="carte-interactive-carte">
        <TileLayer url={TUILES_OSM} attribution={ATTRIBUTION_OSM} />
        <Recadrer limites={limites} />

        {enAutour && (
          <>
            <Circle center={[position.lat, position.lng]} radius={rayon * 1000} pathOptions={STYLE_CERCLE} />
            <CircleMarker center={[position.lat, position.lng]} radius={8} pathOptions={STYLE_POSITION}>
              <Popup>{position.libelle === 'votre position' ? 'Votre position' : `Centre de ${position.libelle}`}</Popup>
            </CircleMarker>
          </>
        )}

        {marqueurs.map((bien) => (
          <CircleMarker key={bien.id} center={[bien.latitude, bien.longitude]} radius={7} pathOptions={STYLE_BIEN}>
            <Popup>
              <div className="carte-interactive-bulle">
                {/* Sans photo, ou si elle ne charge pas, la bulle n'a simplement pas d'image. */}
                <Photo src={bien.miniature} className="carte-interactive-bulle-photo" loading="eager" />
                <strong>{bien.titre}</strong>
                <span>
                  {formaterPrix(bien.prix)}
                  {UNITES_PRIX[bien.transaction] ?? ''}
                </span>
                {bien.distance !== undefined && <span>à {bien.distance.toLocaleString('fr-FR')} km</span>}
                <Link to={`/biens/${bien.id}`}>Voir la fiche</Link>
              </div>
            </Popup>
          </CircleMarker>
        ))}
      </MapContainer>
    </section>
  )
}
