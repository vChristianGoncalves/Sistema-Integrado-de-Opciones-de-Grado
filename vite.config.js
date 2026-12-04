import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import { fileURLToPath, URL } from 'node:url'

export default defineConfig({
  plugins: [vue()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    port: 5173,
    // Si el puerto está ocupado, falla en vez de pasarse a otro (el backend solo permite 5173 en CORS).
    strictPort: true,
    watch: {
      // El backend Laravel vive en backend/: sus archivos temporales (vistas compiladas, logs, soportes)
      // hacían caer a Vite en Windows (EBUSY) y no son parte del frontend.
      ignored: ['**/backend/**'],
    },
  },
})
