// Rôle : première partie du formulaire de création : l'annonce (titre, type, prix, agent responsable, description).
// Ticket Jira : IMMO-15
import { estAdminDAgence } from '../../../shared/utils/roles'
import { AGENTS_DEMO } from '../agentsDemo'
import { ETIQUETTES, TYPES_BIEN } from '../libelles'
import ChampSaisie from './ChampSaisie'
import './FormulaireBien.css'
import { UNITES_PRIX } from './champsFiltres'

const OPTIONS_TYPES = Object.entries(TYPES_BIEN).map(([valeur, libelle]) => ({ valeur, libelle }))
const OPTIONS_TRANSACTIONS = Object.entries(ETIQUETTES).map(([valeur, libelle]) => ({ valeur, libelle }))
const LIBELLES_PRIX = { vente: 'Prix de vente', location_longue: 'Loyer mensuel', location_courte: 'Prix par nuit' }

/** Agents proposés à l'admin : lui-même d'abord, puis l'équipe (liste provisoire, IMMO-11). */
function optionsAgents(utilisateur) {
  const equipe = AGENTS_DEMO.filter((agent) => agent.id !== Number(utilisateur.id))
  return [
    { valeur: String(utilisateur.id), libelle: 'Moi' },
    ...equipe.map((agent) => ({ valeur: String(agent.id), libelle: agent.nom })),
  ]
}

export default function SectionAnnonce({ utilisateur, ...champ }) {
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
        {estAdminDAgence(utilisateur) ? (
          <ChampSaisie
            nom="agent_id"
            libelle="Agent responsable"
            type="select"
            options={optionsAgents(utilisateur)}
            aide="Liste provisoire, en attendant la gestion des agents."
            {...champ}
          />
        ) : (
          <div className="champ-form">
            <span className="libelle">Agent responsable</span>
            <p className="champ-fixe">Vous</p>
          </div>
        )}
        <ChampSaisie
          nom="description"
          libelle="Description"
          type="textarea"
          maxLength={5000}
          aide="Facultative : sans description, elle sera rédigée automatiquement plus tard."
          {...champ}
        />
      </div>
    </fieldset>
  )
}
