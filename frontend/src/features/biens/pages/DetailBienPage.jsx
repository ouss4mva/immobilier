// Rôle : page du détail d'une annonce : en-tête, galerie, puis le détail à gauche (caractéristiques,
// description, localisation) et le résumé à droite (prix, chiffres clés) ; enfin le panneau des photos pour l'agence.
// Tickets Jira : IMMO-16 (boutons Modifier et Supprimer pour l'agence), IMMO-19, IMMO-21 (description)
import { useCallback, useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import Icone from '../../../shared/components/Icone'
import { useAuth } from '../../../shared/context/AuthContext'
import { estDeLAgence } from '../../../shared/utils/roles'
import { detailBien } from '../api/biensApi'
import ActionsBien from '../components/ActionsBien'
import GaleriePhotos from '../components/GaleriePhotos'
import GestionMedias from '../components/GestionMedias'
import DescriptionBien from '../components/DescriptionBien'
import EnteteBien from '../components/EnteteBien'
import InfosBien from '../components/InfosBien'
import LocalisationBien from '../components/LocalisationBien'
import ResumeBien from '../components/ResumeBien'
import './DetailBienPage.css'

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

  // Après une action de l'agence (envoi, ordre, suppression) : on relit la fiche sans repasser par le squelette.
  const recharger = useCallback(async () => {
    try {
      setEtat({ cle, bien: await detailBien(id), erreur: null })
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

  const { bien } = etat
  // Une seule agence : ses agents et ses admins gèrent tous les biens et leurs photos (l'API vérifie aussi).
  const gereLeBien = estDeLAgence(utilisateur)

  return (
    <div className="conteneur page detail-bien">
      <div className="detail-bien-haut">
        <Link to="/biens" className="retour">
          <Icone nom="gauche" taille={18} /> Retour aux biens
        </Link>
        {gereLeBien && <ActionsBien bien={bien} />}
      </div>

      <EnteteBien bien={bien} />

      {/* Mobile : galerie, résumé, détail. Ordinateur : galerie et détail à gauche, résumé à droite (CSS). */}
      <div className="detail-bien-colonnes">
        <GaleriePhotos bienId={bien.id} titre={bien.titre} typeBien={bien.type_bien} photos={bien.photos ?? []} />
        <ResumeBien bien={bien} />
        <div className="detail-bien-principal">
          <InfosBien bien={bien} />
          <DescriptionBien bien={bien} gereLeBien={gereLeBien} surChangement={recharger} />
          <LocalisationBien localisation={bien.localisation} />
        </div>
      </div>

      {gereLeBien && <GestionMedias bien={bien} surChangement={recharger} />}
    </div>
  )
}
