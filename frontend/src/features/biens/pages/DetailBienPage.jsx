// Rôle : page du détail d'une annonce : en-tête, galerie, puis le détail à gauche (caractéristiques, plans et
// vues 3D, localisation) et le résumé à droite (prix, chiffres clés) ; enfin les panneaux de l'agence.
// Tickets Jira : IMMO-16, IMMO-19, IMMO-20
import { useCallback, useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import Icone from '../../../shared/components/Icone'
import { useAuth } from '../../../shared/context/AuthContext'
import { detailBien } from '../api/biensApi'
import { listerModeles3d } from '../api/modeles3d'
import GaleriePhotos from '../components/GaleriePhotos'
import GestionMedias from '../components/GestionMedias'
import EnteteBien from '../components/EnteteBien'
import GestionModeles3D from '../components/GestionModeles3D'
import InfosBien from '../components/InfosBien'
import LocalisationBien from '../components/LocalisationBien'
import ResumeBien from '../components/ResumeBien'
import VuesDuBien from '../components/VuesDuBien'
import './DetailBienPage.css'

const ROLES_AGENCE = ['agent', 'admin_agence']

/**
 * Charge la fiche du bien et ses modèles 3D. Les vues 3D sont un plus : si leur liste ne répond pas,
 * la fiche s'affiche quand même, sans boutons 3D.
 */
async function chargerFiche(id) {
  const [bien, modeles] = await Promise.all([detailBien(id), listerModeles3d(id).catch(() => [])])
  return { bien, modeles }
}

export default function DetailBienPage() {
  const { id } = useParams()
  const { utilisateur } = useAuth()

  const [essai, setEssai] = useState(0)
  // `etat.cle` dit à quel bien correspondent les données : tant qu'elle diffère, on charge.
  const cle = `${id}|${essai}`
  const [etat, setEtat] = useState({ cle: null, bien: null, modeles: [], erreur: null })
  const chargement = etat.cle !== cle

  useEffect(() => {
    let actif = true
    chargerFiche(id)
      .then((fiche) => actif && setEtat({ cle, ...fiche, erreur: null }))
      .catch((erreur) => {
        if (actif) setEtat({ cle, bien: null, modeles: [], erreur: erreur.response?.status === 404 ? 'introuvable' : 'reseau' })
      })
    return () => {
      actif = false
    }
  }, [cle, id])

  // Après une action de l'agence (envoi, publication, suppression…) : on relit la fiche sans repasser par le squelette.
  const recharger = useCallback(async () => {
    try {
      setEtat({ cle, ...(await chargerFiche(id)), erreur: null })
    } catch {
      // La fiche affichée reste celle d'avant ; le panneau de l'agence a déjà montré l'erreur de l'action.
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

  const { bien, modeles } = etat
  // Affichage seulement : c'est l'API qui décide (403 pour une autre agence). La connexion arrive avec IMMO-8.
  const estProprietaire =
    ROLES_AGENCE.includes(utilisateur?.role) && Number(utilisateur?.agence_id) === Number(bien.agence_id)

  return (
    <div className="conteneur page detail-bien">
      <Link to="/biens" className="retour">
        <Icone nom="gauche" taille={18} /> Retour aux biens
      </Link>

      <EnteteBien bien={bien} />

      {/* Mobile : galerie, résumé, détail. Ordinateur : galerie et détail à gauche, résumé à droite (CSS). */}
      <div className="detail-bien-colonnes">
        <GaleriePhotos bienId={bien.id} titre={bien.titre} photos={bien.photos ?? []} />
        <ResumeBien bien={bien} />
        <div className="detail-bien-principal">
          <InfosBien bien={bien} />
          <VuesDuBien bien={bien} modeles={modeles} />
          <LocalisationBien localisation={bien.localisation} />
        </div>
      </div>

      {estProprietaire && <GestionMedias bien={bien} surChangement={recharger} />}
      {estProprietaire && <GestionModeles3D bien={bien} modeles={modeles} surChangement={recharger} />}
    </div>
  )
}
