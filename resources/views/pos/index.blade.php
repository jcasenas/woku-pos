<x-app-layout>
    <x-slot name="header">Point of Sale</x-slot>

    @if (session('status'))
        <div class="mb-4 flex items-center justify-between gap-3 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
            <span>{{ session('status') }}</span>
            @if (session('receipt_order'))
                <a href="{{ route('receipts.show', ['order' => session('receipt_order'), 'print' => 1]) }}"
                   class="shrink-0 font-medium underline">Print Receipt</a>
            @endif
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
                    <button type="button" @click="addItem(item)" :disabled="!!shortage(item)"
                            class="text-left rounded-2xl p-4 border border-black/5 dark:border-white/5 transition"
                            :class="shortage(item)
                                ? 'bg-woku-sand dark:bg-white/5 opacity-60 cursor-not-allowed'
                                : 'bg-white dark:bg-woku-black/40 hover:border-woku-red'">
                        <p class="font-medium text-sm leading-snug" x-text="item.name"></p>
                        <p class="text-xs text-woku-muted mt-1">From ₱<span x-text="item.base_price"></span></p>
                        <template x-if="shortage(item)">
                            <span class="inline-block mt-2 text-[10px] uppercase tracking-wide text-woku-red" x-text="shortage(item)"></span>
                        </template>
                        <template x-if="!shortage(item) && item.has_toppings">
                            <span class="inline-block mt-2 text-[10px] uppercase tracking-wide text-woku-red">+ toppings</span>
                        </template>
                        <template x-if="!shortage(item) && lowLeft(item)">
                            <span class="inline-block mt-2 ml-2 text-[10px] uppercase tracking-wide text-woku-muted" x-text="'Only ' + lowLeft(item) + ' left'"></span>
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
                                    <option :value="topping.id" :disabled="!toppingFits(line, topping)"
                                            x-text="topping.name + (toppingFits(line, topping) ? '' : ' (no stock)')"
                                            class="dark:bg-woku-black dark:text-woku-cream"></option>
                                </template>
                            </select>
                        </template>

                        <div class="flex items-center justify-between mt-2">
                            <div class="flex items-center gap-2">
                                <button type="button" @click="changeQty(line, -1)" class="w-6 h-6 rounded-full bg-woku-sand dark:bg-white/10 text-sm">&minus;</button>
                                <span class="text-sm w-5 text-center" x-text="line.quantity"></span>
                                <button type="button" @click="changeQty(line, 1)" :disabled="!canAddCup(line)"
                                        class="w-6 h-6 rounded-full bg-woku-sand dark:bg-white/10 text-sm disabled:opacity-40 disabled:cursor-not-allowed">+</button>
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
                        <p class="text-xs text-woku-red mt-1" x-show="amountTendered && tenderShort">Amount tendered is less than the total due.</p>
                    </div>
                </template>
            </div>

            <button type="submit" :disabled="cart.length === 0 || tenderShort"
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
            'recipe' => $menuRecipes[$m->id] ?? [],
            // Canned drinks are counted in cans instead of being made from ingredients
            'count' => $m->isCounted() ? (int) $m->quantity_on_hand : null,
        ])->values();

        $toppingsForJs = $toppings->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'price' => (float) $t->price,
            'recipe' => $toppingRecipes[$t->id] ?? [],
        ])->values();
    @endphp


    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('posApp', () => ({
                menuItems: @json($menuItemsForJs),
                toppings: @json($toppingsForJs),
                stock: @json($stockLevels),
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
                    if (this.shortage(item)) return;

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
                    if (delta > 0 && !this.canAddCup(line)) return;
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
                // ---- Stock gating. Mirrors what OrderService will deduct; the server stays the final check ----

                // Ingredients used up by everything already in the cart
                get usage() {
                    const used = {};
                    for (const line of this.cart) {
                        const item = this.menuItems.find(i => i.id === line.menu_item_id);
                        const topping = this.toppings.find(t => t.id == line.topping_id);
                        const recipe = [...(item ? item.recipe : []), ...(topping ? topping.recipe : [])];
                        for (const [id, qty] of recipe) {
                            used[id] = (used[id] || 0) + qty * line.quantity;
                        }
                    }
                    return used;
                },

                // How many more of this recipe the remaining stock covers (null = nothing to track)
                cupsLeft(recipe) {
                    const used = this.usage;
                    const needs = {};
                    for (const [id, qty] of recipe) {
                        needs[id] = (needs[id] || 0) + qty;
                    }

                    let left = null;
                    for (const [id, qty] of Object.entries(needs)) {
                        if (qty <= 0) continue;
                        const remaining = (this.stock[id] ?? 0) - (used[id] || 0);
                        const possible = Math.max(0, Math.floor(remaining / qty + 1e-9));
                        left = left === null ? possible : Math.min(left, possible);
                    }
                    return left;
                },

                // Units of one menu item already in the cart
                qtyInCart(itemId) {
                    return this.cart.filter(l => l.menu_item_id === itemId).reduce((sum, l) => sum + l.quantity, 0);
                },

                // How many more of a menu item can be added (null = nothing to track).
                // Canned drinks count cans; everything else works from ingredient stock.
                itemLeft(item) {
                    if (item.count !== null) {
                        return Math.max(0, item.count - this.qtyInCart(item.id));
                    }
                    return this.cupsLeft(item.recipe);
                },

                // Why a menu item can't be added right now (null = it can be)
                shortage(item) {
                    const left = this.itemLeft(item);
                    if (left === null || left > 0) return null;
                    if (item.count !== null) {
                        return item.count <= 0 ? 'Out of stock' : 'Not enough stock';
                    }
                    const empty = item.recipe.some(([id, qty]) => qty > 0 && (this.stock[id] ?? 0) <= 0);
                    return empty ? 'Out of stock' : 'Not enough stock';
                },

                // Shows "Only N left" on a tile once it is running low
                lowLeft(item) {
                    const left = this.itemLeft(item);
                    return left !== null && left > 0 && left <= 5 ? left : null;
                },

                // Room for one more cup (or can) on an existing cart line
                canAddCup(line) {
                    const item = this.menuItems.find(i => i.id === line.menu_item_id);
                    if (item.count !== null) {
                        return this.itemLeft(item) > 0;
                    }
                    const topping = this.toppings.find(t => t.id == line.topping_id);
                    const left = this.cupsLeft([...item.recipe, ...(topping ? topping.recipe : [])]);
                    return left === null || left > 0;
                },

                // Can this topping cover every cup on the line?
                toppingFits(line, topping) {
                    if (line.topping_id == topping.id) return true;
                    const left = this.cupsLeft(topping.recipe);
                    return left === null || left >= line.quantity;
                },

                get tenderShort() {
                    return this.paymentMethod === 'cash' && (+this.amountTendered || 0) < this.total;
                },
            }));
        });
    </script>
</x-app-layout>
