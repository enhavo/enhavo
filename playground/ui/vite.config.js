import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import path from 'node:path'
import containerDIPlugin from '@enhavo/framework/vite/rollup-plugin-container-di'
import blockCompose from './vite/block-compose.js'
import {fantasticon} from "@enhavo/framework/vite/fantasticon-plugin/plugin.js";
import {fantasticonSetting} from "@enhavo/ui/icon/fantasticon-settings.js";

const port = 5173;

export default defineConfig({
    plugins: [
        vue(),
        containerDIPlugin(),
        blockCompose(),
        fantasticon(fantasticonSetting({
            outputDir: path.resolve(import.meta.dirname, 'dist'),
        })),
    ],
    publicDir: 'public',
    base: '/',
    server: {
        port,
        strictPort: true,
        origin: `http://localhost:${port}`,
    },
});