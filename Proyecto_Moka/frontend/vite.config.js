import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import path from 'path'

const esDespliegueVercel = Boolean(process.env.VERCEL || process.env.BUILD_TARGET === 'vercel')

export default defineConfig({
  base: esDespliegueVercel ? '/' : './',
  plugins: [vue()],
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src')
    }
  },
  server: {
    port: 5173,
    proxy: {
      '/api': {
        target: 'http://localhost:8080',
        changeOrigin: true
      },
      '/uploads': {
        target: 'http://localhost:8080',
        changeOrigin: true
      }
    }
  },
  build: {
    outDir: esDespliegueVercel ? 'dist' : '../backend/public/assets',
    emptyOutDir: true,
    cssCodeSplit: false,
    rollupOptions: {
      output: {
        entryFileNames: 'moka-app.js',
        chunkFileNames: 'moka-[name].js',
        assetFileNames: (assetInfo) => {
          if (assetInfo.name && assetInfo.name.endsWith('.css')) {
            return 'moka-app.css'
          }
          return 'media/[name].[ext]'
        }
      }
    }
  }
})
