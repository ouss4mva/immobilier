// Rôle : page du détail d'une annonce : galerie de photos, informations, plan 2D, gestion des médias.
// Tickets Jira : IMMO-16, IMMO-19, IMMO-20 (la vue 3D viendra avec IMMO-20)
import { useCallback, useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import Icone from '../../../shared/components/Icone'
import { useAuth } from '../../../shared/context/AuthContext'
import { formaterPrix } from '../../../shared/utils/format'
import { detailBien } from '../api/biensApi'
import GaleriePhotos from '../components/GaleriePhotos'
import GestionMedias from '../components/GestionMedias'
import Plan2D from '../components/Plan2D'
import { ETIQUETTES, UNITES_PRIX } from '../libelles'
import './DetailBienPage.css'

const EQUIPEMENTS = {
  ascenseur: 'Ascenseur',
  parking: 'Parking',
  piscine: 'Piscine',
  jardin: 'Jardin',
  securite: 'Sécurité',
}

const ROLES_AGENCE = ['agent', 'admin_agence']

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

export default function DetailBienPage() {
  const { id } = useParams()
  const { utilisateur } = useAuth()

  const [essai, setEssai] = useState(0)
  // `etat.cle` dit à quel bien correspondent les données : tant qu'elle diffère, on charge.
  const cle = `${id}|${essai}`
  const [etat, setEtat] = useState({ cle: null, bien: null, erreur: null })
  const chargement = etat.cle !== cle

  useEffect(() => {
    let actif = true
    detailBien(id)
      .then((bien) => actif && setEtat({ cle, bien, erreur: null }))
      .catch((erreur) => {
        if (actif) setEtat({ cle, bien: null, erreur: erreur.response?.status === 404 ? 'introuvable' : 'reseau' })
      })
    return () => {
      actif = false
    }
  }, [cle, id])

  // Après un envoi, un déplacement ou une suppression : on relit la fiche sans repasser par le squelette.
  const recharger = useCallback(async () => {
    try {
      const bien = await detailBien(id)
      setEtat({ cle, bien, erreur: null })
    } catch {
      // La fiche affichée reste celle d'avant ; GestionMedias a déjà montré l'erreur de l'action.
    }
  }, [cle, id])

  if (chargement) {
    return (
      <div className="conteneur page" aria-busy="true">
        <div className="squelette detail-squelette-galerie" />
        <div className="squelette detail-squelette-ligne" />
        <div className="squelette detail-squelette-ligne courte" />
      </div>
    )
  }

  if (etat.erreur) {
    const introuvable = etat.erreur === 'introuvable'
    return (
      <div className="conteneur page">
        <div className="etat-vide" role="alert">
          <Icone nom="alerte" taille={36} />
          <h1>{introuvable ? 'Ce bien est introuvable' : 'Impossible de charger ce bien'}</h1>
          <p>
            {introuvable
              ? 'L’annonce a peut-être été retirée. Les autres biens vous attendent.'
              : 'Vérifiez votre connexion, puis réessayez.'}
          </p>
          {introuvable ? (
            <Link to="/biens" className="btn">
              Voir les biens
            </Link>
          ) : (
            <button type="button" className="btn" onClick={() => setEssai(essai + 1)}>
              Réessayer
            </button>
          )}
        </div>
      </div>
    )
  }

  const { bien } = etat
  const { caracteristiques, localisation } = bien
  const lieu = [localisation?.adresse, localisation?.quartier, localisation?.ville].filter(Boolean).join(', ')
  const equipements = Object.entries(EQUIPEMENTS).filter(([champ]) => caracteristiques?.[champ])
  // Affichage seulement : c'est l'API qui décide (403 pour une autre agence). La connexion arrive avec IMMO-8.
  const estProprietaire =
    ROLES_AGENCE.includes(utilisateur?.role) && Number(utilisateur?.agence_id) === Number(bien.agence_id)

  return (
    <div className="conteneur page detail-bien">
      <Link to="/biens" className="retour">
        <Icone nom="gauche" taille={18} /> Retour aux biens
      </Link>

      <GaleriePhotos bienId={bien.id} titre={bien.titre} photos={bien.photos ?? []} />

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

        {caracteristiquesAffichees(caracteristiques).length > 0 && (
          <dl className="detail-bien-caracteristiques">
            {caracteristiquesAffichees(caracteristiques).map(([libelle, valeur]) => (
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

      <section className="detail-bien-section" aria-labelledby="titre-plan">
        <h2 id="titre-plan">Plan 2D</h2>
        <Plan2D titre={bien.titre} plans={bien.plans ?? []} />
      </section>

      {estProprietaire && <GestionMedias bien={bien} surChangement={recharger} />}
    </div>
  )
}
