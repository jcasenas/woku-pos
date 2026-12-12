{{-- Bell + dropdown. Polls /notifications every 30s while open, and
     on first paint so the badge is correct on page load. --}}
<div x-data="notificationBell()"
     x-init="start()"
     @click.outside="open = false"
     class="relative">

    <button type="button" @click="toggle()"
            class="relative w-9 h-9 flex items-center justify-center rounded-lg
                   border border-black/15 dark:border-white/20
                   text-woku-ink dark:text-white
                   hover:border-woku-red/40 hover:text-woku-red transition"
            :aria-label="pendingCount > 0 ? 'Notifications (' + pendingCount + ')' : 'Notifications'">

        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
            <path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
        </svg>

        <span x-show="pendingCount > 0"
              x-cloak
              x-text="pendingCount > 9 ? '9+' : pendingCount"
              class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1
                     flex items-center justify-center rounded-full
                     bg-woku-red text-white text-[10px] font-semibold
                     leading-none">
        </span>
    </button>

    {{-- Dropdown --}}
    <div x-show="open" x-cloak x-transition.origin.top.right
         class="absolute right-0 mt-2 w-96 max-w-[calc(100vw-2rem)] z-50
                rounded-xl border border-black/10 dark:border-white/10
                bg-white dark:bg-woku-surface-dark shadow-lg overflow-hidden">

        <div class="px-4 py-3 border-b border-black/5 dark:border-white/5 flex items-center justify-between gap-3">
            <p class="text-sm font-medium">Notifications</p>
            <button type="button" @click="refresh()" class="text-xs text-woku-muted hover:text-woku-red">Refresh</button>
        </div>

        <div class="max-h-[60vh] overflow-y-auto">
            <template x-if="items.length === 0">
                <p class="px-4 py-8 text-center text-sm text-woku-muted">Nothing yet.</p>
            </template>

            <template x-for="item in items" :key="item.id">
                <div class="px-4 py-3 border-b border-black/5 dark:border-white/5 last:border-0">
                    <div class="flex items-start justify-between gap-3 mb-1">
                        <p class="text-sm font-medium min-w-0 break-words" x-text="item.title"></p>
                        <span class="text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded shrink-0"
                              :class="statusClass(item.status)"
                              x-text="item.status_label"></span>
                    </div>

                    <p class="text-xs text-woku-muted break-words" x-text="item.message"></p>

                    <p class="text-xs text-woku-muted mt-1.5">
                        <span x-text="item.requested_by_name"></span>
                        &middot; <span x-text="item.created_at"></span>
                    </p>

                    <div class="flex items-center gap-2 mt-2" x-show="item.can_resolve || item.can_cancel">
                        <template x-if="item.can_resolve">
                            <div class="flex gap-2">
                                <button type="button" @click="resolve(item.id, 'approve')"
                                        class="px-2.5 py-1 rounded-md text-xs font-medium
                                               bg-emerald-600 hover:bg-emerald-700 text-white transition">
                                    Approve
                                </button>
                                <button type="button" @click="resolve(item.id, 'deny')"
                                        class="px-2.5 py-1 rounded-md text-xs font-medium
                                               border border-woku-red/40 hover:border-woku-red
                                               text-woku-red hover:bg-woku-red/5 transition">
                                    Deny
                                </button>
                            </div>
                        </template>

                        <template x-if="item.can_cancel && ! item.can_resolve">
                            <button type="button" @click="resolve(item.id, 'cancel')"
                                    class="px-2.5 py-1 rounded-md text-xs font-medium
                                           border border-black/25 dark:border-white/30
                                           text-woku-muted hover:text-woku-red transition">
                                Cancel
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('notificationBell', () => ({
        open: false,
        items: [],
        pendingCount: 0,
        pollTimer: null,

        start() {
            // Delay the initial fetch by 1.5 seconds so the main page
            // (Dashboard, POS, etc.) finishes loading first without
            // competing for the PHP worker/DB connection.
            setTimeout(() => {
                this.refresh();
                this.pollTimer = setInterval(() => this.refresh(), 30000);
            }, 1500);
        },

        toggle() {
            this.open = ! this.open;
            if (this.open) this.refresh();
        },

        async refresh() {
            try {
                const r = await fetch('/notifications', {
                    headers: { 'Accept': 'application/json' },
                });
                if (! r.ok) return;
                const data = await r.json();
                this.items = data.items;
                this.pendingCount = data.pending_count;
            } catch (e) {
                // Network dropped — retry on next tick.
            }
        },

        async resolve(id, action) {
            try {
                const r = await fetch(`/notifications/${id}/${action}`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                });
                if (! r.ok) {
                    const err = await r.json().catch(() => ({}));
                    alert(err.error || 'Something went wrong.');
                    return;
                }
                await this.refresh();
            } catch (e) {
                alert('Could not reach the server.');
            }
        },

        statusClass(status) {
            return {
                pending:   'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
                approved:  'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
                denied:    'bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300',
                cancelled: 'bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-gray-300',
            }[status] || '';
        },
    }));
});
</script>