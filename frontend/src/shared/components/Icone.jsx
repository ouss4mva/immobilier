// Rôle : icônes SVG de l'application. Repris de Projet-devops/frontend/src/components/Icone.jsx.
// Petite bibliothèque d'icônes SVG (une seule famille, trait de 2px).
// Usage : <Icone nom="pin" taille={18} />
const CHEMINS = {
  recherche: (
    <>
      <circle cx="11" cy="11" r="7" />
      <path d="m20 20-3.5-3.5" />
    </>
  ),
  pin: (
    <>
      <path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.800 7 12 7 12Z" />
      <circle cx="12" cy="9" r="2.500" />
    </>
  ),
  calendrier: (
    <>
      <rect x="3" y="4" width="18" height="18" rx="2" />
      <path d="M16 2v4M8 2v4M3 10h18" />
    </>
  ),
  gauche: <path d="m15 18-6-6 6-6" />,
  droite: <path d="m9 18 6-6-6-6" />,
  menu: <path d="M4 7h16M4 12h16M4 17h16" />,
  fermer: <path d="M18 6 6 18M6 6l12 12" />,
  plus: <path d="M12 5v14M5 12h14" />,
  check: <path d="M20 6 9 17l-5-5" />,
  alerte: (
    <>
      <circle cx="12" cy="12" r="9" />
      <path d="M12 8v4.500M12 16h.01" />
    </>
  ),
  photo: (
    <>
      <rect x="3" y="4" width="18" height="16" rx="2" />
      <circle cx="9" cy="10" r="2" />
      <path d="m21 16-5-5-9 9" />
    </>
  ),
  maison: (
    <>
      <path d="M3 11.500 12 4l9 7.500" />
      <path d="M5 10v10h14V10" />
      <path d="M10 20v-6h4v6" />
    </>
  ),
  cle: (
    <>
      <circle cx="8" cy="15" r="4" />
      <path d="m10.800 12.200 9-9M16 7l3 3" />
    </>
  ),
}

export default function Icone({ nom, taille = 20, ...reste }) {
  return (
    <svg
      viewBox="0 0 24 24"
      width={taille}
      height={taille}
      fill="none"
      stroke="currentColor"
      strokeWidth="2"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
      focusable="false"
      {...reste}
    >
      {CHEMINS[nom]}
    </svg>
  )
}
