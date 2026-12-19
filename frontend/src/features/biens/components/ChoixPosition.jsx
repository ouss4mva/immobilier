// Rôle : petite carte du formulaire de création : un clic place le bien et remplit latitude et longitude.
// Ticket Jira : IMMO-15 (coordonnées obligatoires, comme pour les biens de démonstration)
import { CircleMarker, MapContainer, TileLayer, useMapEvents } from 'react-leaflet'
import { ATTRIBUTION_OSM, TUILES_OSM } from '../../../shared/leaflet'

// Vue de départ : tout le Maroc. La carte dessine sur un canvas : couleur du jeton --accent écrite ici.
const CENTRE_MAROC = [31.8, -7.1]
const ZOOM_MAROC = 5
const STYLE_POSITION = { color: '#ffffff', weight: 3, fillColor: '#1f4ec9', fillOpacity: 1 }

/** Écoute les clics sur la carte et renvoie la position cliquée, arrondie au mètre près. */
function ClicSurLaCarte({ surClic }) {
  useMapEvents({
    click: (evenement) => surClic(evenement.latlng.lat.toFixed(6), evenement.latlng.lng.toFixed(6)),
  })
  return null
}

export default function ChoixPosition({ latitude, longitude, surChoix }) {
  const lat = Number.parseFloat(latitude)
  const lng = Number.parseFloat(longitude)
  const position = Number.isFinite(lat) && Number.isFinite(lng) ? [lat, lng] : null

  return (
    <div className="choix-position">
      <MapContainer center={CENTRE_MAROC} zoom={ZOOM_MAROC} scrollWheelZoom={false} preferCanvas className="choix-position-carte">
        <TileLayer url={TUILES_OSM} attribution={ATTRIBUTION_OSM} />
        <ClicSurLaCarte surClic={surChoix} />
        {position && <CircleMarker center={position} radius={10} pathOptions={STYLE_POSITION} />}
      </MapContainer>
      <p className="aide">Cliquez sur la carte pour placer le bien, ou saisissez les coordonnées.</p>
    </div>
  )
}
