// Rôle : détail d'une annonce sur sa fiche : caractéristiques, équipements et description, chacun dans sa section.
// Tickets Jira : IMMO-16, IMMO-19 (le titre est dans EnteteBien, le prix dans ResumeBien)
import Icone from '../../../shared/components/Icone'
import './InfosBien.css'

const EQUIPEMENTS = {
  ascenseur: 'Ascenseur',
  parking: 'Parking',
  piscine: 'Piscine',
  jardin: 'Jardin',
  securite: 'Sécurité',
}

const nombre = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 })

/** Les cases « Surface : 80 m² »… de la fiche (seulement celles qui ont une valeur). */
function caracteristiquesAffichees(caracteristiques) {
  if (!caracteristiques) return []
  const { surface, nb_chambres: chambres, nb_salles_bain: sallesDeBain, etage } = caracteristiques
  return [
    ['surface', 'Surface', surface != null && `${nombre.format(Number(surface))} m²`],
    ['lit', 'Chambres', chambres != null && String(chambres)],
    ['bain', 'Salles de bain', sallesDeBain != null && String(sallesDeBain)],
    ['etage', 'Étage', etage != null && (etage === 0 ? 'Rez-de-chaussée' : String(etage))],
  ].filter(([, , valeur]) => valeur)
}

export default function InfosBien({ bien }) {
  const { caracteristiques } = bien
  const cases = caracteristiquesAffichees(caracteristiques)
  const equipements = Object.entries(EQUIPEMENTS).filter(([champ]) => caracteristiques?.[champ])

  return (
    <>
      {cases.length > 0 && (
        <section className="detail-bien-section" aria-labelledby="titre-caracteristiques">
          <h2 id="titre-caracteristiques">Caractéristiques</h2>
          <dl className="detail-bien-caracteristiques">
            {cases.map(([icone, libelle, valeur]) => (
              <div key={libelle}>
                <Icone nom={icone} taille={22} />
                <dt>{libelle}</dt>
                <dd>{valeur}</dd>
              </div>
            ))}
          </dl>
        </section>
      )}

      {equipements.length > 0 && (
        <section className="detail-bien-section" aria-labelledby="titre-equipements">
          <h2 id="titre-equipements">Équipements</h2>
          <ul className="detail-bien-equipements">
            {equipements.map(([champ, libelle]) => (
              <li key={champ}>
                <Icone nom="check" taille={16} /> {libelle}
              </li>
            ))}
          </ul>
        </section>
      )}

      {bien.description && (
        <section className="detail-bien-section" aria-labelledby="titre-description">
          <h2 id="titre-description">Description</h2>
          <p className="description">{bien.description}</p>
        </section>
      )}
    </>
  )
}
