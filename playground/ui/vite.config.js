import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import containerDIPlugin from '@enhavo/framework/vite/rollup-plugin-container-di'
import blockCompose from './vite/block-compose.js'

export default defineConfig({
    plugins: [
        vue(),
        containerDIPlugin(),
        blockCompose(),
    ],
    publicDir: 'public',
    base: '/',
});
