// Rôle : première partie du formulaire d'un bien : l'annonce (titre, type, prix, puis agent et description
// à la création, ou statut à la modification).
// Tickets Jira : IMMO-15, IMMO-16 (modification), IMMO-21 (choix de la description : ChoixDescription)
import { estAdminDAgence } from '../../../shared/utils/roles'
import { AGENTS_DEMO } from '../agentsDemo'
import { ETIQUETTES, STATUTS, TYPES_BIEN } from '../libelles'
import ChampSaisie from './ChampSaisie'
import ChoixDescription from './ChoixDescription'
import './FormulaireBien.css'
import { UNITES_PRIX } from './champsFiltres'

const OPTIONS_TYPES = Object.entries(TYPES_BIEN).map(([valeur, libelle]) => ({ valeur, libelle }))
const OPTIONS_TRANSACTIONS = Object.entries(ETIQUETTES).map(([valeur, libelle]) => ({ valeur, libelle }))
const OPTIONS_STATUTS = Object.entries(STATUTS).map(([valeur, libelle]) => ({ valeur, libelle }))
const LIBELLES_PRIX = { vente: 'Prix de vente', location_longue: 'Loyer mensuel', location_courte: 'Prix par nuit' }

/** Agents proposés à l'admin : lui-même d'abord, puis l'équipe (liste provisoire, IMMO-11). */
function optionsAgents(utilisateur) {
  const equipe = AGENTS_DEMO.filter((agent) => agent.id !== Number(utilisateur.id))
  return [
    { valeur: String(utilisateur.id), libelle: 'Moi' },
    ...equipe.map((agent) => ({ valeur: String(agent.id), libelle: agent.nom })),
  ]
}

/** Création : l'admin choisit l'agent responsable ; pour un agent, c'est lui-même. */
function ChampAgent({ utilisateur, ...champ }) {
  if (!estAdminDAgence(utilisateur)) {
    return (
      <div className="champ-form">
        <span className="libelle">Agent responsable</span>
        <p className="champ-fixe">Vous</p>
      </div>
    )
  }
  return (
    <ChampSaisie
      nom="agent_id"
      libelle="Agent responsable"
      type="select"
      options={optionsAgents(utilisateur)}
      aide="Liste provisoire, en attendant la gestion des agents."
      {...champ}
    />
  )
}

export default function SectionAnnonce({ utilisateur, modification = false, ...champ }) {
  const { valeurs } = champ

  return (
    <fieldset className="formulaire-section">
      <legend>
        <span className="formulaire-etape">1</span> L’annonce
      </legend>
      <div className="formulaire-grille">
        <div className="pleine-largeur">
          <ChampSaisie nom="titre" libelle="Titre de l’annonce" requis maxLength={150} placeholder="Appartement lumineux avec terrasse" {...champ} />
        </div>
        <ChampSaisie nom="type_bien" libelle="Type de bien" type="select" options={OPTIONS_TYPES} {...champ} />
        <ChampSaisie nom="transaction" libelle="Type d’annonce" type="select" options={OPTIONS_TRANSACTIONS} {...champ} />
        <ChampSaisie
          nom="prix"
          libelle={LIBELLES_PRIX[valeurs.transaction]}
          type="number"
          unite={UNITES_PRIX[valeurs.transaction]}
          requis
          min="1"
          step="any"
          inputMode="decimal"
          {...champ}
        />
        {modification ? (
          <>
            <ChampSaisie nom="statut" libelle="Statut de l’annonce" type="select" options={OPTIONS_STATUTS} {...champ} />
            <p className="aide pleine-largeur">La description et les photos se modifient sur la fiche du bien.</p>
          </>
        ) : (
          <>
            <ChampAgent utilisateur={utilisateur} {...champ} />
            <ChoixDescription {...champ} />
          </>
        )}
      </div>
    </fieldset>
  )
}
