import { defineConfig } from 'vite';

export default defineConfig({
    publicDir: false,
    define: { 'process.env.NODE_ENV': JSON.stringify('production') },
    build: {
        minify: true,
        lib: {
            entry: 'resources/ts/line-v5.ts',
            name: 'DataplexLineV5',
            formats: ['iife'],
            fileName: () => 'line-v5.js',
        },
        outDir: 'public/renderers',
        emptyOutDir: false,
    },
});
