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
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            hotFile: nativephpHotFile(),
        }),
        nativephpMobile(),
    ],
});