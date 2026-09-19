<x-app-layout>
    <x-slot name="header">Point of Sale</x-slot>

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 text-sm text-woku-red bg-red-50 rounded-lg px-4 py-2.5">
            {{ $errors->first() }}
        </div>
    @endif

    <div x-data="posApp()" class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

        {{-- Item grid --}}
        <div class="lg:col-span-2">
            <div class="flex gap-2 mb-4 overflow-x-auto pb-1">
                <template x-for="tab in categories" :key="tab.value">
                    <button type="button" @click="activeCategory = tab.value"
                            class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition"
                            :class="activeCategory === tab.value
                                ? 'bg-woku-red text-woku-cream'
                                : 'bg-white dark:bg-woku-black/40 text-woku-muted border border-black/5 dark:border-white/5'"
                            x-text="tab.label"></button>
                </template>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <template x-for="item in filteredItems" :key="item.id">
                    <button type="button" @click="addItem(item)"
                            class="text-left bg-white dark:bg-woku-black/40 rounded-2xl p-4 border border-black/5 dark:border-white/5 hover:border-woku-red transition">
                        <p class="font-medium text-sm leading-snug" x-text="item.name"></p>
                        <p class="text-xs text-woku-muted mt-1">From ₱<span x-text="item.base_price"></span></p>
                        <template x-if="item.has_toppings">
                            <span class="inline-block mt-2 text-[10px] uppercase tracking-wide text-woku-red">+ toppings</span>
                        </template>
                    </button>
                </template>

                <template x-if="filteredItems.length === 0">
                    <p class="col-span-full text-sm text-woku-muted py-8 text-center">No items in this category.</p>
                </template>
            </div>
        </div>

        {{-- Current order panel --}}
        <form method="POST" action="{{ route('pos.store') }}" class="bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5 p-5 sticky top-6">
            @csrf

            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-woku-muted uppercase tracking-wide">Order No.</span>
                <span class="text-sm font-semibold">#{{ $nextOrderNumber }}</span>
            </div>

            <div class="space-y-3 max-h-[40vh] overflow-y-auto -mx-1 px-1">
                <template x-for="(line, index) in cart" :key="line.uid">
                    <div class="border-b border-black/5 dark:border-white/5 pb-3">
                        <input type="hidden" :name="'items['+index+'][menu_item_id]'" :value="line.menu_item_id">
                        <input type="hidden" :name="'items['+index+'][topping_id]'" :value="line.topping_id ?? ''">
                        <input type="hidden" :name="'items['+index+'][quantity]'" :value="line.quantity">

                        <div class="flex items-start justify-between gap-2">
                            <p class="text-sm font-medium leading-snug" x-text="line.name"></p>
                            <button type="button" @click="removeLine(index)" class="text-woku-muted hover:text-woku-red text-xs shrink-0">Remove</button>
                        </div>

                        <template x-if="line.has_toppings">
                            <select x-model="line.topping_id" @change="recomputeLine(line)"
                                class="mt-1.5 w-full rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black
                                text-woku-ink dark:text-woku-cream text-xs focus:border-woku-red focus:ring-woku-red dark:[color-scheme:dark]">
                                <option value="" class="dark:bg-woku-black dark:text-woku-cream">No topping</option>
                                <template x-for="topping in toppings" :key="topping.id">
                                    <option :value="topping.id" x-text="topping.name" class="dark:bg-woku-black dark:text-woku-cream"></option>
                                </template>
                            </select>
                        </template>

                        <div class="flex items-center justify-between mt-2">
                            <div class="flex items-center gap-2">
                                <button type="button" @click="changeQty(line, -1)" class="w-6 h-6 rounded-full bg-woku-sand dark:bg-white/10 text-sm">&minus;</button>
                                <span class="text-sm w-5 text-center" x-text="line.quantity"></span>
                                <button type="button" @click="changeQty(line, 1)" class="w-6 h-6 rounded-full bg-woku-sand dark:bg-white/10 text-sm">+</button>
                            </div>
                            <span class="text-sm font-medium">₱<span x-text="line.line_total.toFixed(2)"></span></span>
                        </div>
                    </div>
                </template>

                <template x-if="cart.length === 0">
                    <p class="text-sm text-woku-muted text-center py-6">No items yet</p>
                </template>
            </div>

            <div class="mt-4">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5">Discount</p>
                <div class="grid grid-cols-3 gap-1.5">
                    <template x-for="opt in [['none','None'],['senior','Senior'],['pwd','PWD']]" :key="opt[0]">
                        <button type="button" @click="discountType = opt[0]"
                                class="py-1.5 rounded-lg text-xs font-medium border"
                                :class="discountType === opt[0] ? 'bg-woku-red text-woku-cream border-woku-red' : 'border-black/10 dark:border-white/10 text-woku-muted'"
                                x-text="opt[1]"></button>
                    </template>
                </div>
                <input type="hidden" name="discount_type" x-model="discountType">
            </div>

            <div class="mt-4 space-y-1 text-sm">
                <div class="flex justify-between text-woku-muted">
                    <span>Subtotal</span><span>₱<span x-text="subtotal.toFixed(2)"></span></span>
                </div>
                <div class="flex justify-between text-woku-muted" x-show="discountType !== 'none'">
                    <span>Discount</span><span>&minus;₱<span x-text="discountAmount.toFixed(2)"></span></span>
                </div>
                <div class="flex justify-between font-semibold text-base pt-1">
                    <span>Total</span><span>₱<span x-text="total.toFixed(2)"></span></span>
                </div>
            </div>

            <div class="mt-4">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5">Payment</p>
                <div class="grid grid-cols-2 gap-1.5 mb-2">
                    <button type="button" @click="paymentMethod = 'cash'"
                            class="py-1.5 rounded-lg text-xs font-medium border"
                            :class="paymentMethod === 'cash' ? 'bg-woku-red text-woku-cream border-woku-red' : 'border-black/10 dark:border-white/10 text-woku-muted'">Cash</button>
                    <button type="button" @click="paymentMethod = 'gcash'"
                            class="py-1.5 rounded-lg text-xs font-medium border"
                            :class="paymentMethod === 'gcash' ? 'bg-woku-red text-woku-cream border-woku-red' : 'border-black/10 dark:border-white/10 text-woku-muted'">GCash</button>
                </div>
                <input type="hidden" name="payment_method" x-model="paymentMethod">

                <template x-if="paymentMethod === 'cash'">
                    <div>
                        <input type="number" step="0.01" min="0" name="amount_tendered" x-model.number="amountTendered"
                            placeholder="Amount tendered"
                            class="w-full rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black/60
                                    text-woku-ink dark:text-woku-cream placeholder:text-woku-muted text-sm
                                    focus:border-woku-red focus:ring-woku-red">
                        <p class="text-xs text-woku-muted mt-1">Change: ₱<span x-text="change.toFixed(2)"></span></p>
                    </div>
                </template>
            </div>

            <button type="submit" :disabled="cart.length === 0"
                    class="w-full mt-4 bg-woku-red hover:bg-woku-red-dark disabled:opacity-40 disabled:cursor-not-allowed text-woku-cream font-medium text-sm rounded-lg py-2.5 transition">
                Confirm Order
            </button>
        </form>
    </div>

    @php
        $menuItemsForJs = $menuItems->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'category' => $m->category,
            'base_price' => (float) $m->base_price,
            'price_with_toppings' => $m->price_with_toppings !== null ? (float) $m->price_with_toppings : null,
            'has_toppings' => (bool) $m->has_toppings,
        ])->values();

        $toppingsForJs = $toppings->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'price' => (float) $t->price,
        ])->values();
    @endphp


    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('posApp', () => ({
                menuItems: @json($menuItemsForJs),
                toppings: @json($toppingsForJs),
                categories: [
                    { value: 'all', label: 'All' },
                    { value: 'woku_fan', label: 'Woku Fans' },
                    { value: 'fruit_soda', label: 'Fruit Soda' },
                    { value: 'canned_drink', label: 'Drinks' },
                ],
                activeCategory: 'all',
                cart: @json($cartRestore),
                discountType: @json(old('discount_type', 'none')),
                paymentMethod: @json(old('payment_method', 'cash')),
                amountTendered: @json(old('amount_tendered')),
                nextUid: {{ count($cartRestore) + 1 }},

                get filteredItems() {
                    return this.activeCategory === 'all'
                        ? this.menuItems
                        : this.menuItems.filter(i => i.category === this.activeCategory);
                },

                addItem(item) {
                    // Merge into an existing plain (no-topping) line for the same item;
                    // toppings are chosen per-line afterward, which naturally splits
                    // it into its own line the moment a topping is set.
                    const existing = this.cart.find(l => l.menu_item_id === item.id && !l.topping_id);
                    if (existing) {
                        this.changeQty(existing, 1);
                        return;
                    }

                    const line = {
                        uid: this.nextUid++,
                        menu_item_id: item.id,
                        name: item.name,
                        has_toppings: item.has_toppings,
                        base_price: item.base_price,
                        price_with_toppings: item.price_with_toppings,
                        topping_id: '',
                        quantity: 1,
                        unit_price: item.base_price,
                        line_total: item.base_price,
                    };
                    this.cart.push(line);
                },

                recomputeLine(line) {
                    const topping = this.toppings.find(t => t.id == line.topping_id);
                    line.unit_price = (line.has_toppings && topping)
                        ? (line.price_with_toppings ?? line.base_price)
                        : line.base_price;
                    line.line_total = +(line.unit_price * line.quantity).toFixed(2);
                },

                changeQty(line, delta) {
                    line.quantity = Math.max(1, line.quantity + delta);
                    this.recomputeLine(line);
                },

                removeLine(index) {
                    this.cart.splice(index, 1);
                },

                get subtotal() {
                    return +this.cart.reduce((sum, l) => sum + l.line_total, 0).toFixed(2);
                },
                get discountAmount() {
                    if (this.discountType === 'none') return 0;
                    const vatable = +(this.subtotal / 1.12).toFixed(2);
                    return +(vatable * 0.20).toFixed(2);
                },
                get total() {
                    if (this.discountType === 'none') return this.subtotal;
                    const vatable = +(this.subtotal / 1.12).toFixed(2);
                    return +(vatable - this.discountAmount).toFixed(2);
                },
                get change() {
                    if (this.paymentMethod !== 'cash' || !this.amountTendered) return 0;
                    return Math.max(0, +(this.amountTendered - this.total).toFixed(2));
                },
            }));
        });
    </script>
</x-app-layout>
