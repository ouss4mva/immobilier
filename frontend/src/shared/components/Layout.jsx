// Rôle : mise en page commune (barre de navigation, puis le contenu de la page).
// Repris de Projet-devops/frontend/src/components/Layout.jsx, sans le pied de page.
import Navbar from './Navbar'

export default function Layout({ children }) {
  return (
    <div className="app">
      <Navbar />
      <main>{children}</main>
    </div>
  )
}
