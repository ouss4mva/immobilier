// Rôle : choix de la description dans le formulaire d'un bien : rédigée par l'agence, ou générée automatiquement.
// Ticket Jira : IMMO-21
// Les boutons radio partagent le même nom : flèches du clavier pour passer de l'un à l'autre.
import ChampSaisie from './ChampSaisie'
import './ChoixDescription.css'

const MODES = [
  { valeur: 'manuel', libelle: 'Je la rédige' },
  { valeur: 'auto', libelle: 'Générée automatiquement' },
]

export default function ChoixDescription(champ) {
  const { valeurs, erreurs, surChange } = champ
  const erreurMode = erreurs.mode_description

  return (
    <div className="pleine-largeur choix-description">
      <fieldset aria-describedby={erreurMode ? 'choix-description-erreur' : undefined}>
        <legend>Description</legend>
        <div className="choix-description-options">
          {MODES.map((mode) => (
            <label key={mode.valeur} className="case">
              <input
                type="radio"
                name="mode_description"
                value={mode.valeur}
                checked={valeurs.mode_description === mode.valeur}
                onChange={() => surChange('mode_description', mode.valeur)}
              />
              {mode.libelle}
            </label>
          ))}
        </div>
        {erreurMode && (
          <p id="choix-description-erreur" className="erreur">
            {erreurMode}
          </p>
        )}
      </fieldset>

      {valeurs.mode_description === 'manuel' ? (
        <ChampSaisie
          nom="description"
          libelle="Texte de la description"
          type="textarea"
          requis
          minLength={30}
          maxLength={5000}
          aide="Au moins 30 caractères."
          {...champ}
        />
      ) : (
        <p className="choix-description-auto">La description sera générée à l’enregistrement à partir des caractéristiques.</p>
      )}
    </div>
  )
}
