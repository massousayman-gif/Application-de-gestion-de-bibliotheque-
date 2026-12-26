import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  // En production le build est copié DANS backend/public :
  // Symfony sert alors l'app React ET l'API /api depuis la même origine.
  build: {
    outDir: '../backend/public',
    emptyOutDir: false, // ne pas supprimer index.php de Symfony
  },
})
