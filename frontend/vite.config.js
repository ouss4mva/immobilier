// Rôle : configuration de Vite (plugin React, proxy de l'API en développement).
import react from '@vitejs/plugin-react'
import { defineConfig, loadEnv } from 'vite'

// Point d'entrée de l'API : la gateway Traefik (docker-compose.microservices.yml, port 8088),
// qui envoie /api/biens au service biens. Pour viser un service lancé à la main, définir
// API_BIENS_URL dans frontend/.env.local (voir .env.example).
const API_PAR_DEFAUT = 'http://localhost:8088'

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  // Le préfixe '' lit aussi les variables sans VITE_ : API_BIENS_URL reste côté serveur de développement,
  // elle n'est jamais incluse dans le code envoyé au navigateur.
  const env = loadEnv(mode, process.cwd(), '')

  return {
    plugins: [react()],
    server: {
      // Le navigateur appelle /api/... sur le serveur de Vite, qui transmet à l'API : pas de CORS en développement.
      proxy: {
        '/api': {
          target: env.API_BIENS_URL || API_PAR_DEFAUT,
          changeOrigin: true,
        },
      },
    },
  }
})
