import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// NativePHP Mobile's Vite plugin only exists on the tablet build.
// On Clever Cloud, nativephp/mobile is a dev dependency and isn't
// installed, so this import would crash `npm run build`. Load it
// defensively and fall back to no-ops when it's absent.
let nativephpMobile = () => {};
let nativephpHotFile = () => undefined;

try {
    const mod = await import('./vendor/nativephp/mobile/resources/js/vite-plugin.js');
    nativephpMobile = mod.nativephpMobile;
    nativephpHotFile = mod.nativephpHotFile;
} catch {
    // Not the tablet build — standard Laravel Vite is all we need.
}

export default defineConfig({
    // Relative asset paths. NativePHP Mobile serves the app over HTTPS
    // but builds asset URLs as http://127.0.0.1/_assets/..., which
    // Chromium blocks as mixed content/CORS. Relative paths resolve
    // against the page's own origin, so https://127.0.0.1/_assets/...
    // is used instead and the block disappears.
    base: './',

    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            hotFile: nativephpHotFile(),
        }),
        nativephpMobile(),
    ],
});