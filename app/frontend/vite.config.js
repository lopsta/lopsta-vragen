import { defineConfig } from 'vite';
import { resolve } from 'node:path';

export default defineConfig({
  build: {
    outDir: resolve(process.cwd(), '../public'),
    emptyOutDir: true,
    sourcemap: false,
    target: 'es2022'
  },
  server: {
    proxy: {
      '/api': 'http://127.0.0.1:8080'
    }
  }
});
