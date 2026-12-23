import { defineConfig } from "vite";
import tailwindcss from "@tailwindcss/vite";

// Output ke assets/dist. Entry JS ditambah per tahap (landing, admin, customer).
export default defineConfig({
  publicDir: false, // jangan salin folder public/ (tidak dipakai lagi) ke assets/dist
  plugins: [tailwindcss()],
  build: {
    outDir: "assets/dist",
    emptyOutDir: true,
    rollupOptions: {
      input: {
        app: "assets/css/app.css",
        main: "assets/js/main.js",
        landing: "assets/js/landing.js",
        admin: "assets/js/admin.js",
        dashboard: "assets/js/dashboard.js",
        order: "assets/js/order.js",
      },
      output: {
        entryFileNames: "[name].js",
        chunkFileNames: "chunks/[name]-[hash].js",
        assetFileNames: "[name][extname]",
      },
    },
  },
});
