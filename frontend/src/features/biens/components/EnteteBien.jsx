// Rôle : en-tête de la fiche d'un bien : type d'annonce, titre et lieu.
// Ticket Jira : IMMO-16 (sorti de InfosBien pour placer le titre au-dessus de la galerie)
import Icone from '../../../shared/components/Icone'
import { ETIQUETTES } from '../libelles'
import './EnteteBien.css'

export default function EnteteBien({ bien }) {
  const { localisation } = bien
  const lieu = [localisation?.adresse, localisation?.quartier, localisation?.ville].filter(Boolean).join(', ')

  return (
    <header className="entete-bien">
      <span className="etiquette-annonce">{ETIQUETTES[bien.transaction] ?? bien.transaction}</span>
      <h1>{bien.titre}</h1>
      {lieu && (
        <p className="lieu">
          <Icone nom="pin" taille={18} />
          {lieu}
        </p>
      )}
    </header>
  )
}
