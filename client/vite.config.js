import { defineConfig, loadEnv } from 'vite';
import vue from '@vitejs/plugin-vue'
import jsconfigPaths from 'vite-jsconfig-paths'
import tailwindcss from '@tailwindcss/vite'


export default defineConfig({
    plugins: [
        vue(),
        tailwindcss(),
        jsconfigPaths()
    ],
})