// Rôle : troisième partie du formulaire de création : ville, quartier, adresse et position du bien sur la carte.
// Ticket Jira : IMMO-15
import ChampSaisie from './ChampSaisie'
import './FormulaireBien.css'
import ChoixPosition from './ChoixPosition'

export default function SectionLocalisation(champ) {
  const { valeurs, surChange } = champ

  // Un clic sur la carte remplit les deux coordonnées d'un coup.
  function choisirPosition(latitude, longitude) {
    surChange('localisation.latitude', latitude)
    surChange('localisation.longitude', longitude)
  }

  return (
    <fieldset className="formulaire-section">
      <legend>
        <span className="formulaire-etape">3</span> La localisation
      </legend>
      <div className="formulaire-grille formulaire-grille-3">
        <ChampSaisie nom="localisation.ville" libelle="Ville" requis maxLength={100} placeholder="Casablanca" {...champ} />
        <ChampSaisie nom="localisation.quartier" libelle="Quartier" maxLength={100} placeholder="Maârif" {...champ} />
        <ChampSaisie nom="localisation.adresse" libelle="Adresse" maxLength={255} {...champ} />
      </div>

      <ChoixPosition latitude={valeurs['localisation.latitude']} longitude={valeurs['localisation.longitude']} surChoix={choisirPosition} />

      <div className="formulaire-grille">
        <ChampSaisie nom="localisation.latitude" libelle="Latitude" type="number" requis min="-90" max="90" step="any" {...champ} />
        <ChampSaisie nom="localisation.longitude" libelle="Longitude" type="number" requis min="-180" max="180" step="any" {...champ} />
      </div>
    </fieldset>
  )
}
