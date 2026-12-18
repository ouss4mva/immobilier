// Rôle : prépare Leaflet pour toute l'application (feuille de style, icônes des marqueurs). Importé par main.jsx.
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
