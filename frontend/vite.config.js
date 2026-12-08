import { defineConfig, loadEnv } from 'vite';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const backend = new URL(env.TRAVELTRIP_BACKEND_URL || 'http://127.0.0.1/roamwell/backend/');
    const projectPath = backend.pathname.replace(/\/$/, '');
    const phpProxy = {
        target: backend.origin,
        rewrite: path => projectPath + path,
        changeOrigin: true,
        cookiePathRewrite: '/',
    };

    return {
        base: './',
        server: {
            proxy: {
                '/api.php': phpProxy,
                '/index.php': phpProxy,
                '/assets/checkout.js': phpProxy,
                '/assets/weather.js': phpProxy,
                '/assets/style.css': phpProxy,
            },
        },
    };
});
