{{--
    Void order modal. Include once per page that has a Void button.

    Any button on the page can trigger it by dispatching an Alpine event:

        @click="$dispatch('open-void', {
            id: {{ $order->order_id }},
            number: '{{ $order->order_number }}',
            total: '₱{{ number_format((float) $order->total, 2) }}',
        })"

    Voiding requires admin credentials, entered here.

    On a failed POST the controller flashes `void_modal_order_id`. This
    modal reads it on page load so it reopens automatically with the
    error message shown inside.
--}}
@php
    $reopenId = session('void_modal_order_id');
    $reopenOrder = $reopenId ? \App\Models\Order::find($reopenId) : null;
@endphp

<div x-data="{
        open: {{ $reopenId ? 'true' : 'false' }},
        id: {{ $reopenId ?? 'null' }},
        number: '{{ $reopenOrder?->order_number ?? '' }}',
        total: '₱{{ $reopenOrder ? number_format((float) $reopenOrder->total, 2) : '0.00' }}',
        get action() {
            return '{{ route('orders.void', ['order' => '__ID__']) }}'.replace('__ID__', this.id);
        },
    }"
     @open-void.window="
        open = true;
        id = $event.detail.id;
        number = $event.detail.number;
        total = $event.detail.total;
     "
     x-show="open"
     x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
     @click.self="open = false"
     @keydown.escape.window="open = false">

    <form method="POST" :action="action"
          class="bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/10 shadow-xl w-full max-w-md p-5 max-h-[90vh] overflow-y-auto"
          autocomplete="off">
        @csrf
        @method('PATCH')

        <h3 class="font-semibold mb-1">Void order <span x-text="'#' + number"></span>?</h3>
        <p class="text-sm text-woku-muted mb-4">
            This will cancel <span class="font-medium" x-text="total"></span> from the period's
            sales. Canned drinks are put back in stock while food is not restored. If a cup wasn't
            actually made, the next stock count will catch it.
        </p>

        @if ($errors->any())
            <p class="mb-3 text-sm text-woku-red bg-red-50 dark:bg-red-500/10 rounded-lg px-3 py-2 border border-red-200 dark:border-red-500/20">
                {{ $errors->first() }}
            </p>
        @endif

        <div class="space-y-3">
            <div>
                <label for="void_reason" class="block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5">Reason</label>
                <select id="void_reason" name="reason" required
                        class="w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark text-woku-ink dark:text-white text-sm focus:border-woku-red focus:ring-woku-red dark:[color-scheme:dark]">
                    <option value="wrong_item"    {{ old('reason') === 'wrong_item'    ? 'selected' : '' }}>Wrong item</option>
                    <option value="changed_mind"  {{ old('reason') === 'changed_mind'  ? 'selected' : '' }}>Customer changed mind</option>
                    <option value="walked_away"   {{ old('reason') === 'walked_away'   ? 'selected' : '' }}>Customer walked away</option>
                    <option value="duplicate"     {{ old('reason') === 'duplicate'     ? 'selected' : '' }}>Rang up twice by mistake</option>
                    <option value="other"         {{ old('reason') === 'other'         ? 'selected' : '' }}>Other</option>
                </select>
            </div>

            <div>
                <label for="void_note" class="block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5">Note (optional)</label>
                <input id="void_note" type="text" name="note" maxlength="255"
                       value="{{ old('note') }}"
                       placeholder="Add context for the record"
                       class="w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 text-woku-ink dark:text-white placeholder:text-woku-muted text-sm focus:border-woku-red focus:ring-woku-red">
            </div>

            {{-- Admin credentials — the fraud control. --}}
            <div class="pt-2 border-t border-black/10 dark:border-white/10">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-2 mt-2">
                    Owner approval required
                </p>

                {{-- Decoy fields. Chrome heuristically autofills forms shaped
                     like "username + password"; these absorb that fill so the
                     real fields stay empty. Do not remove. --}}
                <input type="text" name="decoy_username" autocomplete="username"
                       class="hidden" tabindex="-1" aria-hidden="true">
                <input type="password" name="decoy_password" autocomplete="new-password"
                       class="hidden" tabindex="-1" aria-hidden="true">

                <div class="space-y-3">
                    <div>
                        <label for="void_admin_username" class="block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5">Admin username</label>
                        <input id="void_admin_username" type="text" name="admin_username" required
                               autocomplete="off" autocapitalize="none" spellcheck="false"
                               placeholder="Owner username"
                               class="w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 text-woku-ink dark:text-white placeholder:text-woku-muted text-sm focus:border-woku-red focus:ring-woku-red">
                    </div>

                    <div>
                        <label for="void_admin_password" class="block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5">Admin password</label>
                        <input id="void_admin_password" type="password" name="admin_password" required
                               autocomplete="new-password"
                               placeholder="Owner password"
                               class="w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 text-woku-ink dark:text-white placeholder:text-woku-muted text-sm focus:border-woku-red focus:ring-woku-red">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-2 mt-5">
            <button type="button" @click="open = false"
                    class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">
                Cancel
            </button>
            <button type="submit"
                    class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">
                Void Order
            </button>
        </div>
    </form>
</div>