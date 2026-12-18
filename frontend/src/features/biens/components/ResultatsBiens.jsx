// Rôle : résultats de la recherche : cartes des annonces et pagination, ou l'état qui les remplace
// (chargement, filtre non valide, erreur réseau, aucun résultat).
// Tickets Jira : IMMO-16, IMMO-17 (sorti de ListeBiensPage pour garder des fichiers courts)
import { CartesSquelettes } from '../../../shared/components/CarteBien'
import Icone from '../../../shared/components/Icone'
import CarteAnnonce from './CarteAnnonce'

/** Bloc centré avec une icône, un titre, un texte et un bouton facultatif. */
function EtatVide({ icone, titre, children, role }) {
  return (
    <div className="etat-vide" role={role}>
      <Icone nom={icone} taille={36} />
      <h2>{titre}</h2>
      {children}
    </div>
  )
}

/** « Précédente · Page 2 sur 6 · Suivante ». */
function Pagination({ page, derniere, onPage }) {
  if (derniere <= 1) return null
  return (
    <nav className="pagination" aria-label="Pages de résultats">
      <button type="button" className="btn btn-secondaire" disabled={page <= 1} onClick={() => onPage(page - 1)}>
        <Icone nom="gauche" taille={18} /> Précédente
      </button>
      <span aria-current="page">
        Page {page} sur {derniere}
      </span>
      <button type="button" className="btn btn-secondaire" disabled={page >= derniere} onClick={() => onPage(page + 1)}>
        Suivante <Icone nom="droite" taille={18} />
      </button>
    </nav>
  )
}

/**
 * etat : { chargement, biens, echec, filtresInvalides, messagesSansChamp, aDesFiltres, page, derniere }
 * onEffacer() efface les filtres, onReessayer() relance la recherche, onPage(n) change de page.
 */
export default function ResultatsBiens({ etat, onEffacer, onReessayer, onPage }) {
  const { chargement, biens, echec, filtresInvalides, messagesSansChamp, aDesFiltres, page, derniere } = etat

  if (chargement) return <CartesSquelettes />

  // Aucun champ du formulaire ne peut signaler ces erreurs : on montre le message de l'API.
  if (messagesSansChamp.length > 0) {
    return (
      <EtatVide icone="alerte" titre="Filtre non valide" role="alert">
        {messagesSansChamp.map(({ champ, texte }) => (
          <p key={champ}>{texte}</p>
        ))}
        <button type="button" className="btn btn-secondaire" onClick={onEffacer}>
          Effacer les filtres
        </button>
      </EtatVide>
    )
  }

  if (filtresInvalides) {
    return (
      <EtatVide icone="alerte" titre="Vérifiez les filtres">
        <p>Certains filtres ne sont pas valides : corrigez les champs signalés.</p>
      </EtatVide>
    )
  }

  if (echec) {
    return (
      <EtatVide icone="alerte" titre="Impossible de charger les biens">
        <p>Vérifiez votre connexion, puis réessayez.</p>
        <button type="button" className="btn" onClick={onReessayer}>
          Réessayer
        </button>
      </EtatVide>
    )
  }

  if (biens.length === 0) {
    return (
      <EtatVide icone="recherche" titre="Aucun bien ne correspond">
        <p>Élargissez la recherche : moins de filtres, un prix plus large ou une autre ville.</p>
        {aDesFiltres && (
          <button type="button" className="btn btn-secondaire" onClick={onEffacer}>
            Effacer les filtres
          </button>
        )}
      </EtatVide>
    )
  }

  return (
    <>
      <div className="grille-biens">
        {biens.map((bien) => (
          <CarteAnnonce key={bien.id} bien={bien} />
        ))}
      </div>
      <Pagination page={page} derniere={derniere} onPage={onPage} />
    </>
  )
}
