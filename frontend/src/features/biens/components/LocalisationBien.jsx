// Rôle : section « Localisation » de la fiche : adresse et petite carte centrée sur le bien.
// Ticket Jira : IMMO-18 (coordonnées des biens)
// Sans coordonnées, la section n'apparaît pas : le lieu reste écrit dans l'en-tête de la fiche.
import { CircleMarker, MapContainer, TileLayer } from 'react-leaflet'
import Icone from '../../../shared/components/Icone'
import { ATTRIBUTION_OSM, TUILES_OSM } from '../../../shared/leaflet'
import './LocalisationBien.css'

// La carte dessine sur un canvas : les classes CSS ne s'y appliquent pas. Couleur du jeton --accent.
const STYLE_BIEN = { color: '#ffffff', weight: 3, fillColor: '#1f4ec9', fillOpacity: 1 }
const ZOOM_QUARTIER = 15

export default function LocalisationBien({ localisation }) {
  if (localisation?.latitude == null || localisation?.longitude == null) return null

  const centre = [localisation.latitude, localisation.longitude]
  const lieu = [localisation.adresse, localisation.quartier, localisation.ville].filter(Boolean).join(', ')

  return (
    <section id="localisation" className="detail-bien-section" aria-labelledby="titre-localisation">
      <h2 id="titre-localisation">Localisation</h2>
      {lieu && (
        <p className="lieu">
          <Icone nom="pin" taille={16} />
          {lieu}
        </p>
      )}
      <MapContainer center={centre} zoom={ZOOM_QUARTIER} scrollWheelZoom={false} preferCanvas className="localisation-bien-carte">
        <TileLayer url={TUILES_OSM} attribution={ATTRIBUTION_OSM} />
        <CircleMarker center={centre} radius={10} pathOptions={STYLE_BIEN} />
      </MapContainer>
    </section>
  )
}
