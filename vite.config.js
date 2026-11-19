import { defineConfig } from "vite";
import laravel, { refreshPaths } from "laravel-vite-plugin";

export default defineConfig({
    plugins: [
        laravel({
            input: ["resources/css/app.css", "resources/js/app.js"],
            refresh: [...refreshPaths, "app/Livewire/**"],
        }),
    ],
    build: {
        cssCodeSplit: true,
        chunkSizeWarningLimit: 1000,
        minify: "terser",
        terserOptions: {
            compress: {
                drop_console: true,   // Loại bỏ console.log trong production build
                drop_debugger: true,
            },
        },
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes("node_modules/axios")) {
                        return "vendor-axios";
                    }
                },
            },
        },
    },
    server: {
        host: 'localhost',
    },
});