import { defineConfig, loadEnv } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '');
  const api = env.EVENTHUB_API_TARGET || 'http://127.0.0.1:8000';
  const proxy = { '/api': api, '/sanctum': api };

  return {
    plugins: [react(), tailwindcss()],
    server: { proxy, host: '127.0.0.1' },
    preview: { proxy, host: '127.0.0.1' },
  };
});
