import { defineConfig, loadEnv } from 'vite';
import vue from '@vitejs/plugin-vue'
// import jsconfigPaths from 'vite-jsconfig-paths'

export default defineConfig(({ mode }) => {

    // Load env file based on `mode` in the current working directory.
    // Set the third parameter to '' to load all env regardless of the `VITE_` prefix.
    const env = loadEnv(mode, process.cwd(), '')

    return {
        plugins: [
            vue({
                template: {
                    transformAssetUrls: {
                        base: null,
                        includeAbsolute: false,
                    },
                },
            }),
            // jsconfigPaths()
        ],
        css: {
            preprocessorOptions: {
                scss: {
                    includePaths: ["node_modules"]
                }
            }
        },
        resolve: {
            alias: {
                vue: 'vue/dist/vue.esm-bundler.js',
                // 'ziggy': path.resolve(__dirname, 'vendor/tightenco/ziggy/dist'),
            },
        },
    }

})