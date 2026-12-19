// Rôle : routes de l'application.
// Seules les pages dont le service existe ont une route (service biens). Connexion, visites et paiements
// seront ajoutés avec les services auth, visites et paiements : aucun lien ne mène vers eux d'ici là.
import { Navigate, Route, Routes } from 'react-router-dom'
import DetailBienPage from './features/biens/pages/DetailBienPage'
import ListeBiensPage from './features/biens/pages/ListeBiensPage'
import ModifierBienPage from './features/biens/pages/ModifierBienPage'
import NouveauBienPage from './features/biens/pages/NouveauBienPage'
import Layout from './shared/components/Layout'

export default function App() {
  return (
    <Routes>
      {/* Pas encore de page d'accueil : on arrive directement sur la liste des annonces. */}
      <Route path="/" element={<Navigate to="/biens" replace />} />

      <Route
        path="/biens"
        element={
          <Layout>
            <ListeBiensPage />
          </Layout>
        }
      />
      {/* Réservées à l'agence : chaque page affiche elle-même un message aux autres visiteurs. */}
      <Route
        path="/biens/nouveau"
        element={
          <Layout>
            <NouveauBienPage />
          </Layout>
        }
      />
      <Route
        path="/biens/:id/modifier"
        element={
          <Layout>
            <ModifierBienPage />
          </Layout>
        }
      />
      <Route
        path="/biens/:id"
        element={
          <Layout>
            <DetailBienPage />
          </Layout>
        }
      />

      <Route path="*" element={<Navigate to="/biens" replace />} />
    </Routes>
  )
}
