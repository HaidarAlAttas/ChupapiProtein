/**
 * vite.config.js – React dev server settings.
 *
 * The dev server forwards every request that starts with /api to the Laravel API
 * (php artisan serve). The browser then only talks to one address
 * (http://localhost:5173), so there are no cross-origin (CORS) problems and it works
 * in every browser. Change the target with API_PROXY_TARGET in frontend/.env.
 *
 * Author: Syed Muhammad Haidar
 */
import react from '@vitejs/plugin-react'
import { defineConfig, loadEnv } from 'vite'

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  return {
    plugins: [react()],
    server: {
      proxy: {
        '/api': {
          target: env.API_PROXY_TARGET || 'http://127.0.0.1:8000',
          changeOrigin: true,
        },
      },
    },
  }
})
