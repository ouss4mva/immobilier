// Rôle : galerie des photos d'un bien (grande photo, miniatures, flèches, clavier, plein écran).
// Ticket Jira : IMMO-19
// Sans photo, ou si une photo ne charge pas, on montre l'image par défaut (Visuel) : jamais de cadre vide.
// Le crédit de la photo affichée (photos de démonstration) est écrit sous la galerie.
import { useEffect, useRef, useState } from 'react'
import { A11y, Keyboard, Navigation, Thumbs } from 'swiper/modules'
import { Swiper, SwiperSlide } from 'swiper/react'
import 'swiper/css'
import 'swiper/css/navigation'
import 'swiper/css/thumbs'
import Icone from '../../../shared/components/Icone'
import Photo from '../../../shared/components/Photo'
import Visuel from '../../../shared/components/Visuel'
import './GaleriePhotos.css'

export default function GaleriePhotos({ bienId, titre, typeBien, photos }) {
  const galerie = useRef(null)
  const [bandeau, setBandeau] = useState(null) // le Swiper des miniatures, relié à la grande photo
  const [pleinEcran, setPleinEcran] = useState(false)
  const [actuelle, setActuelle] = useState(0) // numéro de la photo affichée, pour son crédit

  // Suit l'entrée et la sortie du plein écran (bouton, touche Échap…).
  useEffect(() => {
    const suivre = () => setPleinEcran(document.fullscreenElement === galerie.current)
    document.addEventListener('fullscreenchange', suivre)
    return () => document.removeEventListener('fullscreenchange', suivre)
  }, [])

  // Image par défaut : même teinte et même icône (selon le type de bien) que dans la liste.
  const parDefaut = { id: bienId, title: titre, type: typeBien }

  if (photos.length === 0) {
    return (
      <div className="galerie galerie-vide">
        <Visuel bien={{ ...parDefaut, image: null }} />
      </div>
    )
  }

  function basculerPleinEcran() {
    if (document.fullscreenElement) document.exitFullscreen()
    else galerie.current.requestFullscreen()
  }

  const credit = photos[actuelle]?.credit

  return (
    <div ref={galerie} className={`galerie${pleinEcran ? ' galerie-plein-ecran' : ''}`}>
      <Swiper
        className="galerie-principale"
        modules={[Navigation, Thumbs, Keyboard, A11y]}
        navigation
        keyboard={{ enabled: true }}
        // Swiper détruit et recrée le bandeau au rechargement : on ne relie qu'un bandeau encore vivant.
        thumbs={{ swiper: bandeau && !bandeau.destroyed ? bandeau : null }}
        a11y={{ prevSlideMessage: 'Photo précédente', nextSlideMessage: 'Photo suivante' }}
        onSlideChange={(swiper) => setActuelle(swiper.activeIndex)}
      >
        {photos.map((photo, index) => (
          <SwiperSlide key={photo.id}>
            <Photo
              src={photo.url}
              alt={`${titre} — photo ${index + 1} sur ${photos.length}`}
              bien={parDefaut}
              className=""
              loading={index === 0 ? 'eager' : 'lazy'}
            />
          </SwiperSlide>
        ))}
      </Swiper>

      {document.fullscreenEnabled && (
        <button type="button" className="btn btn-secondaire btn-petit galerie-bouton-plein-ecran" onClick={basculerPleinEcran}>
          <Icone nom={pleinEcran ? 'fermer' : 'photo'} taille={18} />
          {pleinEcran ? 'Quitter le plein écran' : 'Plein écran'}
        </button>
      )}

      {photos.length > 1 && (
        <Swiper
          className="galerie-miniatures"
          modules={[Thumbs]}
          onSwiper={setBandeau}
          slidesPerView="auto"
          spaceBetween={8}
          watchSlidesProgress
        >
          {photos.map((photo, index) => (
            <SwiperSlide key={photo.id}>
              <Photo src={photo.miniature} alt={`Miniature ${index + 1}`} bien={parDefaut} className="" />
            </SwiperSlide>
          ))}
        </Swiper>
      )}

      {credit && <p className="galerie-credit">Photo : {credit}</p>}
    </div>
  )
}
