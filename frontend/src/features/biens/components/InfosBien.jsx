// Rôle : informations d'une annonce sur sa fiche : étiquette, lieu, titre, prix, caractéristiques, équipements, description.
// Tickets Jira : IMMO-16, IMMO-19 (sorti de DetailBienPage avec IMMO-20, pour garder des fichiers courts)
import Icone from '../../../shared/components/Icone'
import { formaterPrix } from '../../../shared/utils/format'
import { ETIQUETTES, UNITES_PRIX } from '../libelles'
import './InfosBien.css'

const EQUIPEMENTS = {
  ascenseur: 'Ascenseur',
  parking: 'Parking',
  piscine: 'Piscine',
  jardin: 'Jardin',
  securite: 'Sécurité',
}

const nombre = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 })

/** Les lignes « Surface : 80 m² »… de la fiche (seulement celles qui ont une valeur). */
function caracteristiquesAffichees(caracteristiques) {
  if (!caracteristiques) return []
  const { surface, nb_chambres: chambres, nb_salles_bain: sallesDeBain, etage } = caracteristiques
  return [
    ['Surface', surface != null && `${nombre.format(Number(surface))} m²`],
    ['Chambres', chambres != null && String(chambres)],
    ['Salles de bain', sallesDeBain != null && String(sallesDeBain)],
    ['Étage', etage != null && (etage === 0 ? 'Rez-de-chaussée' : String(etage))],
  ].filter(([, valeur]) => valeur)
}

export default function InfosBien({ bien }) {
  const { caracteristiques, localisation } = bien
  const lieu = [localisation?.adresse, localisation?.quartier, localisation?.ville].filter(Boolean).join(', ')
  const lignes = caracteristiquesAffichees(caracteristiques)
  const equipements = Object.entries(EQUIPEMENTS).filter(([champ]) => caracteristiques?.[champ])

  return (
    <div className="detail-bien-info">
      <div className="detail-info-tete">
        <span className="etiquette-annonce">{ETIQUETTES[bien.transaction] ?? bien.transaction}</span>
        {lieu && (
          <span className="lieu">
            <Icone nom="pin" taille={16} />
            {lieu}
          </span>
        )}
      </div>
      <h1>{bien.titre}</h1>
      <p className="detail-prix">
        {formaterPrix(bien.prix)}
        {UNITES_PRIX[bien.transaction] && <small>{UNITES_PRIX[bien.transaction]}</small>}
      </p>

      {lignes.length > 0 && (
        <dl className="detail-bien-caracteristiques">
          {lignes.map(([libelle, valeur]) => (
            <div key={libelle}>
              <dt>{libelle}</dt>
              <dd>{valeur}</dd>
            </div>
          ))}
        </dl>
      )}

      {equipements.length > 0 && (
        <ul className="detail-bien-equipements" aria-label="Équipements">
          {equipements.map(([champ, libelle]) => (
            <li key={champ}>
              <Icone nom="check" taille={16} /> {libelle}
            </li>
          ))}
        </ul>
      )}

      {bien.description && <p className="description">{bien.description}</p>}
    </div>
  )
}
