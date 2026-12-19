// Rôle : résumé de la fiche d'un bien, toujours visible à côté du détail : prix, chiffres clés, lien vers la carte.
// Tickets Jira : IMMO-16 (le prix était dans InfosBien), IMMO-15 (voyageurs)
import Icone from '../../../shared/components/Icone'
import { formaterPrix } from '../../../shared/utils/format'
import { UNITES_PRIX } from '../libelles'
import './ResumeBien.css'

const nombre = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 })
const dateLongue = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'long' })

/** Surface, chambres, salles de bain ou voyageurs en une ligne courte (le détail est dans « Caractéristiques »). */
function chiffresCles(caracteristiques) {
  if (!caracteristiques) return []
  const { surface, nb_chambres: chambres, nb_salles_bain: sallesDeBain, nb_voyageurs_max: voyageurs } = caracteristiques
  return [
    surface != null && { icone: 'surface', texte: `${nombre.format(Number(surface))} m²` },
    chambres != null && { icone: 'lit', texte: `${chambres} ${chambres > 1 ? 'chambres' : 'chambre'}` },
    sallesDeBain != null && { icone: 'bain', texte: `${sallesDeBain} sdb` },
    voyageurs != null && { icone: 'personnes', texte: `${voyageurs} voyageurs` },
  ].filter(Boolean)
}

export default function ResumeBien({ bien }) {
  const chiffres = chiffresCles(bien.caracteristiques)
  const surLaCarte = bien.localisation?.latitude != null && bien.localisation?.longitude != null
  const publication = bien.cree_le ? new Date(bien.cree_le) : null

  return (
    <aside className="resume-bien" aria-label="Résumé de l’annonce">
      <p className="detail-prix">
        {formaterPrix(bien.prix)}
        {UNITES_PRIX[bien.transaction] && <small>{UNITES_PRIX[bien.transaction]}</small>}
      </p>

      {chiffres.length > 0 && (
        <ul className="resume-bien-chiffres">
          {chiffres.map(({ icone, texte }) => (
            <li key={icone}>
              <Icone nom={icone} taille={18} />
              {texte}
            </li>
          ))}
        </ul>
      )}

      {surLaCarte && (
        <a href="#localisation" className="btn btn-secondaire btn-bloc">
          <Icone nom="carte" taille={18} /> Voir sur la carte
        </a>
      )}

      {publication && !Number.isNaN(publication.getTime()) && (
        <p className="resume-bien-date">Annonce publiée le {dateLongue.format(publication)}</p>
      )}
    </aside>
  )
}
