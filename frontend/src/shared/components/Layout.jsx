// Rôle : mise en page commune (barre de navigation, contenu, pied de page).
// Repris de Projet-devops/frontend/src/components/Layout.jsx.
import Footer from './Footer'
import Navbar from './Navbar'

export default function Layout({ children }) {
  return (
    <div className="app">
      <Navbar />
      <main>{children}</main>
      <Footer />
    </div>
  )
}
