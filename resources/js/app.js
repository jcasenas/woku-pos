import './bootstrap';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

Alpine.plugin(collapse);

window.Alpine = Alpine;

Alpine.start();

// Run a sync cycle every 60 seconds while the WebView is open.
// This is the tablet's only periodic sync trigger — it does NOT
// depend on the queue worker, which was unreliable on Android
// (jobs piled up in the `jobs` table and never drained).
//
// The endpoint is a no-op on the cloud, so this is safe to ship
// everywhere. On the tablet, `boot()` in NativeAppServiceProvider
// also runs a full sync on launch; this interval keeps it going
// while the app stays open.
if (document.querySelector('meta[name="csrf-token"]')) {
    setInterval(async () => {
        try {
            await fetch('/internal/sync-now', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
            });
        } catch {
            // Offline is expected — the next tick will retry.
        }
    }, 60_000);
}