// Rôle : point d'entrée React (Leaflet, routeur, utilisateur connecté, styles, puis l'application).
// Leaflet est préparé en premier : sa feuille de style doit précéder celles des composants qui la complètent.
import './shared/leaflet.js'
import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router-dom'
import App from './App.jsx'
import { AuthProvider } from './shared/context/AuthContext.jsx'
import './shared/styles/index.css'

createRoot(document.getElementById('root')).render(
  <StrictMode>
    <BrowserRouter>
      <AuthProvider>
        <App />
      </AuthProvider>
    </BrowserRouter>
  </StrictMode>,
)
