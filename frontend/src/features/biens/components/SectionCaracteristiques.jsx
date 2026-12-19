// Rôle : deuxième partie du formulaire d'un bien (création ou modification) : surface, pièces, état, âge et équipements du bien.
// Ticket Jira : IMMO-15 (mêmes attributs que les biens de démonstration)
import { estAffiche, EQUIPEMENTS_BIEN } from '../formulaireBien'
import { ANCIENNETES, ETATS } from '../libelles'
import ChampSaisie from './ChampSaisie'
import './FormulaireBien.css'

const NON_RENSEIGNE = { valeur: '', libelle: 'Non renseigné' }
const OPTIONS_ETATS = [NON_RENSEIGNE, ...Object.entries(ETATS).map(([valeur, libelle]) => ({ valeur, libelle }))]
const OPTIONS_ANCIENNETES = [NON_RENSEIGNE, ...ANCIENNETES.map((valeur) => ({ valeur, libelle: valeur }))]
const ANNEE = new Date().getFullYear()

export default function SectionCaracteristiques({ modification = false, ...champ }) {
  const { valeurs, surChange } = champ
  // Les champs cachés (un terrain n'a pas de chambres…) ne sont ni affichés ni envoyés.
  const affiche = (nom) => estAffiche(nom, valeurs)

  return (
    <fieldset className="formulaire-section">
      <legend>
        <span className="formulaire-etape">2</span> Les caractéristiques
      </legend>
      <div className="formulaire-grille formulaire-grille-3">
        <ChampSaisie nom="caracteristiques.surface" libelle="Surface" type="number" unite="m²" requis min="1" step="any" {...champ} />
        {affiche('caracteristiques.nb_chambres') && (
          <ChampSaisie nom="caracteristiques.nb_chambres" libelle="Chambres" type="number" min="0" max="50" {...champ} />
        )}
        {affiche('caracteristiques.nb_salles_bain') && (
          <ChampSaisie nom="caracteristiques.nb_salles_bain" libelle="Salles de bain" type="number" min="0" max="50" {...champ} />
        )}
        {affiche('caracteristiques.nb_voyageurs_max') && (
          <ChampSaisie nom="caracteristiques.nb_voyageurs_max" libelle="Voyageurs maximum" type="number" min="1" max="50" {...champ} />
        )}
        {affiche('caracteristiques.etage') && (
          <ChampSaisie nom="caracteristiques.etage" libelle="Étage" type="number" min="-5" max="120" aide="0 pour le rez-de-chaussée." {...champ} />
        )}
        <ChampSaisie nom="caracteristiques.etat" libelle="État" type="select" options={OPTIONS_ETATS} {...champ} />
        <ChampSaisie nom="caracteristiques.anciennete" libelle="Âge du bâtiment" type="select" options={OPTIONS_ANCIENNETES} {...champ} />
        <ChampSaisie
          nom="caracteristiques.annee_construction"
          libelle="Année de construction"
          type="number"
          min="1800"
          max={ANNEE}
          {...champ}
        />
      </div>

      <div className="formulaire-equipements">
        <span className="libelle">Équipements</span>
        <p className="aide">
          {modification
            ? 'Cochez ce que le bien possède. Décocher un équipement le passe à « non ».'
            : 'Cochez ce que le bien possède. Une case non cochée reste « non renseigné ».'}
        </p>
        <div className="equipements-cases">
          {EQUIPEMENTS_BIEN.map(({ nom, libelle }) => {
            const cle = `caracteristiques.${nom}`
            return (
              <label key={nom} className="case case-pastille">
                <input type="checkbox" checked={valeurs[cle] === true} onChange={(evenement) => surChange(cle, evenement.target.checked)} />
                {libelle}
              </label>
            )
          })}
        </div>
      </div>
    </fieldset>
  )
}
