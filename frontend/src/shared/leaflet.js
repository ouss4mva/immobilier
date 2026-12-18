// Rôle : prépare Leaflet pour toute l'application (feuille de style, icônes des marqueurs, tuiles OpenStreetMap partagées par les cartes). Importé par main.jsx.
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import iconeRetina from 'leaflet/dist/images/marker-icon-2x.png'
import icone from 'leaflet/dist/images/marker-icon.png'
import ombre from 'leaflet/dist/images/marker-shadow.png'

// Leaflet devine l'adresse des images de ses marqueurs (L.Marker) d'après sa feuille de style. Après
// « npm run build », Vite a déplacé ces images et Leaflet se trompe : les marqueurs s'affichent cassés.
// On lui donne donc les adresses calculées par Vite.
// La carte des annonces (CarteInteractive) dessine des cercles et n'en dépend pas ; une future carte
// avec L.Marker (fiche d'un bien, par exemple) en a besoin.
delete L.Icon.Default.prototype._getIconUrl
L.Icon.Default.mergeOptions({ iconRetinaUrl: iconeRetina, iconUrl: icone, shadowUrl: ombre })

// Fond de carte OpenStreetMap, partagé par la carte des annonces et la carte de la fiche.
// L'attribution est obligatoire (licence ODbL) : elle reste visible en bas de chaque carte.
export const TUILES_OSM = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'
export const ATTRIBUTION_OSM = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
