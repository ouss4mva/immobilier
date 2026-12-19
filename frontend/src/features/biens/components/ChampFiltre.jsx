// Rôle : un champ de la barre de filtres, avec son libellé et le message d'erreur renvoyé par l'API.
// Tickets Jira : IMMO-17, IMMO-15 (champ désactivé avec un texte d'aide : prix sans unité)

/**
 * champ : définition venant de CHAMPS_FILTRES (nom, libelle, type, exemple).
 * libelle : remplace celui de la définition (ex. « Prix max (DH / nuit) »).
 * aide : id d'un texte d'aide lié au champ, lu par les lecteurs d'écran.
 */
export default function ChampFiltre({ champ, valeur, erreur, onChange, libelle = champ.libelle, desactive = false, aide }) {
  const { nom, type, exemple } = champ
  const decritPar = [erreur && `erreur-${nom}`, aide].filter(Boolean).join(' ') || undefined

  return (
    <div className="filtre-champ">
      <label htmlFor={`filtre-${nom}`}>{libelle}</label>
      <input
        id={`filtre-${nom}`}
        type={type}
        min={type === 'number' ? 0 : undefined}
        inputMode={type === 'number' ? 'numeric' : undefined}
        placeholder={exemple}
        value={valeur ?? ''}
        disabled={desactive}
        onChange={(e) => onChange(nom, e.target.value)}
        aria-invalid={erreur ? 'true' : undefined}
        aria-describedby={decritPar}
      />
      {erreur && (
        <p className="erreur" id={`erreur-${nom}`}>
          {erreur}
        </p>
      )}
    </div>
  )
}
