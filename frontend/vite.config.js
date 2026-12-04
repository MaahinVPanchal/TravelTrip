import { defineConfig, loadEnv } from 'vite';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const backend = new URL(env.TRAVELTRIP_BACKEND_URL || 'http://127.0.0.1/roamwell/backend/');
    const projectPath = backend.pathname.replace(/\/$/, '');

    return {
        base: './',
        server: {
            proxy: {
                '/api.php': {
                    target: backend.origin,
                    rewrite: path => projectPath + path,
                    changeOrigin: true,
                    cookiePathRewrite: '/',
                },
            },
        },
    };
});
