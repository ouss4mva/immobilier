// Rôle : un champ du formulaire de création d'un bien : libellé, saisie (texte, nombre, liste ou zone de texte),
// unité éventuelle, aide et message d'erreur de l'API juste en dessous.
// Ticket Jira : IMMO-15

/**
 * nom : chemin du champ dans l'API (« caracteristiques.surface »), qui sert aussi de clé dans valeurs et erreurs.
 * options : [{ valeur, libelle }] pour une liste ; unite : texte affiché à droite de la saisie (« m² »).
 */
export default function ChampSaisie({ nom, libelle, type = 'text', valeurs, erreurs, surChange, options, unite, aide, requis, ...attributs }) {
  const id = `champ-${nom.replace('.', '-')}`
  const erreur = erreurs[nom]
  const decrit = [aide && `${id}-aide`, erreur && `${id}-erreur`].filter(Boolean).join(' ') || undefined
  const proprietes = {
    id,
    name: nom,
    value: valeurs[nom] ?? '',
    onChange: (evenement) => surChange(nom, evenement.target.value),
    required: requis,
    'aria-invalid': erreur ? true : undefined,
    'aria-describedby': decrit,
    ...attributs,
  }

  return (
    <div className={`champ-form${type === 'textarea' ? ' pleine-largeur' : ''}`}>
      <label htmlFor={id}>
        {libelle}
        {requis && <span className="champ-requis" aria-hidden="true"> *</span>}
      </label>
      <div className={unite ? 'saisie-unite' : undefined}>
        {type === 'select' && (
          <select {...proprietes}>
            {options.map((option) => (
              <option key={option.valeur} value={option.valeur}>
                {option.libelle}
              </option>
            ))}
          </select>
        )}
        {type === 'textarea' && <textarea {...proprietes} />}
        {type !== 'select' && type !== 'textarea' && <input type={type} {...proprietes} />}
        {unite && <span className="saisie-unite-texte">{unite}</span>}
      </div>
      {aide && (
        <p id={`${id}-aide`} className="aide">
          {aide}
        </p>
      )}
      {erreur && (
        <p id={`${id}-erreur`} className="erreur">
          {erreur}
        </p>
      )}
    </div>
  )
}
