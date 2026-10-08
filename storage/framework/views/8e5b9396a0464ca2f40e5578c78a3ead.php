<?php if (isset($component)) { $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54 = $attributes; } ?>
<?php $component = App\View\Components\AppLayout::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\AppLayout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
     <?php $__env->slot('header', null, []); ?> Point of Sale <?php $__env->endSlot(); ?>

    <?php
        $menuItemsForJs = collect($menuItemsByCategory)->flatten(1)->map(fn ($m) => [
            'id' => $m->menu_item_id,
            'name' => $m->menu_name,
            'category' => $m->category,
            'base_price' => (float) $m->base_price,
            'has_toppings' => (bool) $m->has_toppings,
            'left' => $maxCupsByMenuItem[$m->menu_item_id]['cups'] ?? null,
            'limiting' => $maxCupsByMenuItem[$m->menu_item_id]['limiting'] ?? null,
        ])->values();

        $toppingsForJs = $toppings->map(fn ($t) => [
            'id' => $t->topping_id,
            'name' => $t->topping_name,
            'price' => (float) $t->price,
            'type' => $t->topping_type,
            'left' => $maxCupsByTopping[$t->topping_id]['cups'] ?? null,
        ])->values();

        $receiptUrl = $completedReceipt
            ? route('receipts.show', ['order' => $completedReceipt->order_id, 'print' => 1])
            : null;
    ?>

    <?php if($errors->any()): ?>
        <div class="mb-4 text-sm text-woku-red bg-red-50 dark:bg-red-500/10 rounded-lg px-4 py-2.5 border border-red-200 dark:border-red-500/20">
            <?php echo e($errors->first()); ?>

        </div>
    <?php endif; ?>

    <div x-data="posApp()" class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start pt-6">

        <div class="lg:col-span-2">
            
            <div class="flex gap-6 border-b border-black/10 dark:border-white/10 mb-5">
                <template x-for="tab in categories" :key="tab.value">
                    <button type="button" @click="activeCategory = tab.value"
                            class="pb-2 -mb-px text-sm font-medium border-b-2 whitespace-nowrap transition"
                            :class="activeCategory === tab.value
                                ? 'border-woku-red text-woku-red'
                                : 'border-transparent text-woku-muted hover:text-woku-ink dark:hover:text-white'"
                            x-text="tab.label"></button>
                </template>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <template x-for="item in filteredItems" :key="item.id">
                    <button type="button" @click="addItem(item)" :disabled="shortage(item)"
                            class="text-left rounded-2xl p-4 border transition"
                            :class="shortage(item)
                                ? 'bg-woku-bg dark:bg-white/5 border-black/10 dark:border-white/10 opacity-60 cursor-not-allowed'
                                : 'bg-white dark:bg-woku-surface-dark border-black/25 dark:border-white/25 shadow-sm hover:border-woku-red hover:shadow-md'">
                        <p class="font-medium text-sm leading-snug" x-text="item.name"></p>
                        <p class="text-xs text-woku-muted mt-1">From ₱<span x-text="item.base_price.toFixed(2)"></span></p>

                        <div class="flex items-center gap-2 mt-2 flex-wrap">
                            <template x-if="item.has_toppings">
                                <span class="text-[10px] uppercase tracking-wide text-woku-red">+ toppings</span>
                            </template>

                            
                            <template x-if="leftLabel(item) !== null">
                                <span class="text-[10px] uppercase tracking-wide"
                                      :class="{
                                          'text-woku-red': itemLeft(item) === 0,
                                          'text-amber-600': itemLeft(item) > 0 && itemLeft(item) <= 10,
                                          'text-emerald-600': itemLeft(item) > 10,
                                      }"
                                      x-text="leftLabel(item)"></span>
                            </template>
                        </div>
                    </button>
                </template>

                <template x-if="filteredItems.length === 0">
                    <p class="col-span-full text-sm text-woku-muted py-8 text-center">No items in this category.</p>
                </template>
            </div>
        </div>

        <div>
            <form method="POST" action="<?php echo e(route('pos.store')); ?>"
                  class="bg-white dark:bg-woku-surface-dark rounded-2xl border-2 border-black/20 dark:border-white/25 shadow-sm p-5
                         lg:h-[calc(100vh-6rem)] flex flex-col overflow-hidden">
                <?php echo csrf_field(); ?>

                <div class="flex items-center justify-between pb-3 mb-3 border-b border-black/10 dark:border-white/15 shrink-0">
                    <span class="text-xs font-medium text-woku-muted uppercase tracking-wide">Order No.</span>
                    <span class="text-sm font-semibold">#<?php echo e($nextOrderNumber); ?></span>
                </div>

                <div class="flex-1 min-h-0 overflow-y-auto -mx-1 px-1">
                    <template x-for="(line, index) in cart" :key="line.uid">
                        <div class="py-3 border-b border-black/10 dark:border-white/15 last:border-0">
                            <input type="hidden" :name="'items['+index+'][menu_item_id]'" :value="line.menu_item_id">
                            <input type="hidden" :name="'items['+index+'][quantity]'" :value="line.quantity">
                            <input type="hidden" :name="'items['+index+'][topping_ids][0]'" :value="line.base_topping_id ?? ''">
                            <input type="hidden" :name="'items['+index+'][topping_ids][1]'" :value="line.extra_topping_id ?? ''">

                            <div class="flex items-start justify-between gap-2">
                                <p class="text-sm font-medium leading-snug" x-text="line.name"></p>
                                <button type="button" @click="removeLine(index)" aria-label="Remove item" title="Remove"
                                        class="shrink-0 w-7 h-7 -mt-1 -mr-1 flex items-center justify-center rounded-full text-woku-red hover:bg-red-50 dark:hover:bg-red-500/10">
                                    <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                </button>
                            </div>

                            <template x-if="line.has_toppings">
                                <div class="mt-2 space-y-1.5">
                                    <select x-model="line.base_topping_id" @change="recomputeLine(line)"
                                        class="cart-select w-full rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark
                                        text-woku-ink dark:text-white text-xs focus:border-woku-red focus:ring-woku-red dark:[color-scheme:dark]">
                                        <option value="" class="dark:bg-woku-surface-dark dark:text-white">No base topping</option>
                                        <template x-for="t in baseToppings" :key="t.id">
                                            <option x-show="toppingFits(line, t)" :value="t.id"
                                                    x-text="t.name + ' (+₱' + t.price.toFixed(2) + ')'"
                                                    class="dark:bg-woku-surface-dark dark:text-white"></option>
                                        </template>
                                    </select>

                                    <select x-model="line.extra_topping_id" @change="recomputeLine(line)"
                                        class="cart-select w-full rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark
                                        text-woku-ink dark:text-white text-xs focus:border-woku-red focus:ring-woku-red dark:[color-scheme:dark]">
                                        <option value="" class="dark:bg-woku-surface-dark dark:text-white">No extra topping</option>
                                        <template x-for="t in extraToppings" :key="t.id">
                                            <option x-show="toppingFits(line, t)" :value="t.id"
                                                    x-text="t.name + ' (+₱' + t.price.toFixed(2) + ')'"
                                                    class="dark:bg-woku-surface-dark dark:text-white"></option>
                                        </template>
                                    </select>
                                </div>
                            </template>

                            <div class="flex items-center justify-between mt-2 gap-2">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="text-xs font-medium text-woku-muted uppercase tracking-wide mr-0.5 shrink-0">Qty</span>
                                    <button type="button" @click="changeQty(line, -1)"
                                            class="w-7 h-7 rounded-full bg-woku-bg dark:bg-white/10 text-sm leading-none shrink-0">&minus;</button>
                                    <input type="number"
                                           :value="line.quantity"
                                           @input="setQty(line, $event.target.value)"
                                           @keydown="blockNonInteger($event)"
                                           @paste="pasteInteger($event)"
                                           min="1" max="999" step="1" inputmode="numeric"
                                           class="w-11 h-7 px-1 text-center text-sm rounded-lg border border-black/25 dark:border-white/30
                                                  bg-white dark:bg-white/5 text-woku-ink dark:text-white
                                                  focus:border-woku-red focus:ring-woku-red tabular-nums">
                                    <button type="button" @click="changeQty(line, 1)" :disabled="!canAddCup(line)"
                                            class="w-7 h-7 rounded-full bg-woku-bg dark:bg-white/10 text-sm leading-none shrink-0 disabled:opacity-40 disabled:cursor-not-allowed">+</button>
                                </div>
                                <span class="text-sm font-medium whitespace-nowrap">₱<span x-text="line.line_total.toFixed(2)"></span></span>
                            </div>
                        </div>
                    </template>

                    <template x-if="cart.length === 0">
                        <p class="text-sm text-woku-muted text-center py-6">No items yet</p>
                    </template>
                </div>

                <div class="pt-3 border-t border-black/10 dark:border-white/15 shrink-0">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5">Discount</p>
                    <div class="grid grid-cols-3 gap-1.5">
                        <template x-for="opt in [['none','None'],['senior','Senior'],['pwd','PWD']]" :key="opt[0]">
                            <button type="button" @click="discountType = opt[0]"
                                    class="py-1.5 rounded-lg text-xs font-medium border"
                                    :class="discountType === opt[0] ? 'bg-woku-red text-white border-woku-red' : 'border-black/25 dark:border-white/30 text-woku-muted'"
                                    x-text="opt[1]"></button>
                        </template>
                    </div>
                    <input type="hidden" name="discount_type" x-model="discountType">

                    <template x-if="discountType !== 'none'">
                        <div class="mt-2 space-y-1.5">
                            <div>
                                <input type="text" name="dc_name" x-model="dcName" maxlength="100" placeholder="Cardholder name"
                                    autocomplete="new-password" autocorrect="off" autocapitalize="words" spellcheck="false"
                                    data-lpignore="true" data-form-type="other" readonly
                                    @focus="$el.removeAttribute('readonly')"
                                    class="w-full rounded-lg border text-xs
                                            bg-white dark:bg-white/5
                                            text-woku-ink dark:text-white placeholder:text-woku-muted
                                            focus:ring-woku-red"
                                    :class="{
                                        'border-woku-red focus:border-woku-red': dcName.trim().length > 0 && dcName.trim().length < 3,
                                        'border-black/25 dark:border-white/30 focus:border-woku-red': ! (dcName.trim().length > 0 && dcName.trim().length < 3),
                                    }"
                                    @input="dcName = titleCase($event.target.value)">
                                <p x-show="! dcName.trim()"
                                   class="text-xs text-amber-600 mt-1">Required for this discount.</p>
                                <p x-show="dcName.trim().length > 0 && dcName.trim().length < 3"
                                   class="text-xs text-amber-600 mt-1">Name looks too short — enter the full name.</p>
                            </div>

                            <div>
                                <input type="text" name="dc_id_number" x-model="dcIdNumber"
                                    :maxlength="discountType === 'pwd' ? 19 : 50"
                                    :placeholder="discountType === 'pwd' ? '01-0203-000-0000001' : 'Senior Citizen ID number'"
                                    :inputmode="discountType === 'pwd' ? 'numeric' : 'text'"
                                    autocomplete="new-password" autocorrect="off" autocapitalize="characters" spellcheck="false"
                                    data-lpignore="true" data-form-type="other" readonly
                                    @focus="$el.removeAttribute('readonly')"
                                    class="w-full rounded-lg border text-xs
                                            bg-white dark:bg-white/5
                                            text-woku-ink dark:text-white placeholder:text-woku-muted
                                            focus:ring-woku-red"
                                    :class="{
                                        'font-mono tracking-wider': discountType === 'pwd',
                                        'border-woku-red focus:border-woku-red': ! dcIdValid,
                                        'border-black/25 dark:border-white/30 focus:border-woku-red': dcIdValid,
                                    }"
                                    @keydown="discountType === 'pwd' ? blockIdKeys($event) : null"
                                    @paste="discountType === 'pwd' ? pasteId($event) : null"
                                    @input="discountType === 'pwd' ? formatId() : forceUpperId()">
                                <p x-show="! dcIdNumber.trim()"
                                   class="text-xs text-amber-600 mt-1">Required for this discount.</p>

                                <template x-if="dcIdNumber.trim() && dcIdNumber.trim().length < 4">
                                    <p class="text-xs text-amber-600 mt-1">ID number looks too short — enter the full ID from the card.</p>
                                </template>

                                <template x-if="discountType === 'pwd' && dcIdNumber.trim().length >= 4 && ! dcIdValid">
                                    <p class="text-xs text-amber-600 mt-1">
                                        Format should be <span class="font-mono">RR-PPMM-BBB-NNNNNNN</span>
                                        (e.g. 01-0203-000-0000001).
                                    </p>
                                </template>
                                <template x-if="discountType === 'pwd' && dcIdValid">
                                    <p class="text-xs text-emerald-600 mt-1">PWD ID format valid.</p>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="py-3 space-y-1 text-sm border-t border-black/10 dark:border-white/15 shrink-0">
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

                <div class="pt-3 border-t border-black/10 dark:border-white/15 shrink-0">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5">Payment</p>
                    <div class="grid grid-cols-2 gap-1.5 mb-2">
                        <button type="button" @click="paymentMethod = 'cash'"
                                class="py-1.5 rounded-lg text-xs font-medium border"
                                :class="paymentMethod === 'cash' ? 'bg-woku-red text-white border-woku-red' : 'border-black/25 dark:border-white/30 text-woku-muted'">Cash</button>
                        <button type="button" @click="paymentMethod = 'gcash'"
                                class="py-1.5 rounded-lg text-xs font-medium border"
                                :class="paymentMethod === 'gcash' ? 'bg-woku-red text-white border-woku-red' : 'border-black/25 dark:border-white/30 text-woku-muted'">GCash</button>
                    </div>
                    <input type="hidden" name="payment_method" x-model="paymentMethod">

                    <template x-if="paymentMethod === 'cash'">
                        <div>
                            <input type="number" step="0.01" min="0" name="amount_tendered" x-model.number="amountTendered"
                                placeholder="Amount tendered"
                                class="w-full rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5
                                        text-woku-ink dark:text-white placeholder:text-woku-muted text-sm
                                        focus:border-woku-red focus:ring-woku-red">
                            <div class="flex justify-between items-baseline mt-2">
                                <span class="text-sm font-medium">Change</span>
                                <span class="text-base font-semibold tabular-nums">₱<span x-text="change.toFixed(2)"></span></span>
                            </div>
                            <p class="text-xs text-woku-red mt-1" x-show="amountTendered && tenderShort">Amount tendered is less than the total due.</p>
                        </div>
                    </template>

                    <template x-if="paymentMethod === 'gcash'">
                        <div>
                            <input type="text" name="gcash_trans_no" x-model="gcashTransNo" maxlength="13" inputmode="numeric"
                                placeholder="13-digit GCash reference"
                                autocomplete="new-password" autocorrect="off" autocapitalize="off" spellcheck="false"
                                data-lpignore="true" data-form-type="other" readonly
                                @focus="$el.removeAttribute('readonly')"
                                class="w-full rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5
                                        text-woku-ink dark:text-white placeholder:text-woku-muted text-sm
                                        focus:border-woku-red focus:ring-woku-red"
                                @keydown="blockNonNumeric($event)"
                                @paste="sanitizeNumberPaste($event)"
                                @input="gcashTransNo = gcashTransNo.replace(/\D/g, '').slice(0, 13)">
                            <p class="text-xs text-woku-muted mt-1">
                                <span x-text="gcashTransNo.length"></span>/13 digits
                            </p>
                        </div>
                    </template>
                </div>

                <button type="submit" :disabled="confirmDisabled"
                        class="w-full mt-3 bg-woku-red hover:bg-woku-red-dark disabled:opacity-40 disabled:cursor-not-allowed text-white font-medium text-sm rounded-lg py-2.5 transition shrink-0">
                    Confirm Order
                </button>
            </form>
        </div>

        
        <iframe x-ref="printFrame" style="position: fixed; width: 0; height: 0; border: 0; visibility: hidden;" aria-hidden="true"></iframe>

        <?php if($completedReceipt): ?>
            <?php
                $money = fn ($n) => ($n < 0 ? '−' : '').'₱'.number_format(abs($n), 2);
            ?>
            <div x-show="summaryOpen" x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm p-4"
                 @keydown.escape.window="closeSummary()">
                <div class="bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/10 shadow-xl w-full max-w-sm overflow-hidden">
                    <div class="p-5 pb-3">
                        <p class="text-xs font-medium uppercase tracking-wide text-emerald-600">Order Completed</p>
                        <h3 class="text-lg font-semibold">Order #<?php echo e($completedReceipt->order_number); ?></h3>
                    </div>

                    <div class="px-5 text-sm">
                        <div class="divide-y divide-black/10 dark:divide-white/15 border-y border-black/10 dark:border-white/15">
                            <?php $__currentLoopData = $completedReceipt->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="py-2 flex justify-between gap-3">
                                    <span>
                                        <?php echo e($item->quantity); ?> &times; <?php echo e($item->menuItem?->menu_name ?? '—'); ?>

                                        <?php if($item->toppings->isNotEmpty()): ?>
                                            <span class="block text-xs text-woku-muted">
                                                <?php $__currentLoopData = $item->toppings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    + <?php echo e($t->topping_name); ?><?php if(!$loop->last): ?>, <?php endif; ?>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="shrink-0"><?php echo e($money($item->line_total)); ?></span>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>

                        <div class="py-3 space-y-1">
                            <div class="flex justify-between text-woku-muted">
                                <span>Subtotal</span><span><?php echo e($money($completedReceipt->subtotal)); ?></span>
                            </div>
                            <?php if($completedReceipt->discount_amount > 0): ?>
                                <div class="flex justify-between text-woku-muted">
                                    <span>Discount</span><span>&minus;<?php echo e($money($completedReceipt->discount_amount)); ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="flex justify-between font-semibold text-base">
                                <span>Total</span><span><?php echo e($money($completedReceipt->total)); ?></span>
                            </div>
                        </div>

                        <div class="py-3 space-y-1 border-t border-black/10 dark:border-white/15">
                            <?php if($completedReceipt->payment_method === 'cash'): ?>
                                <div class="flex justify-between text-woku-muted">
                                    <span>Cash</span><span><?php echo e($money($completedReceipt->amount_tendered ?? 0)); ?></span>
                                </div>
                                <div class="flex justify-between font-semibold text-base text-emerald-600">
                                    <span>Change</span><span><?php echo e($money($completedReceipt->change_due ?? 0)); ?></span>
                                </div>
                            <?php else: ?>
                                <div class="flex justify-between text-woku-muted">
                                    <span>GCash</span><span><?php echo e($money($completedReceipt->total)); ?></span>
                                </div>
                                <p class="text-xs text-woku-muted">Ref: <?php echo e($completedReceipt->gcash_trans_no); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    
                    <div class="px-5 pb-4 flex items-center gap-2">
                        <button type="button" @click="printReceipt('<?php echo e($receiptUrl); ?>')"
                                class="flex-1 inline-flex items-center justify-center py-2.5 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">
                            Print Receipt
                        </button>

                        <button type="button" @click="closeSummary()"
                                class="shrink-0 inline-flex items-center justify-center px-4 py-2.5 rounded-lg text-sm font-medium
                                       text-woku-red border border-woku-red/40
                                       hover:bg-woku-red/5 hover:border-woku-red transition">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('posApp', () => ({
                menuItems: <?php echo json_encode($menuItemsForJs, 15, 512) ?>,
                toppings: <?php echo json_encode($toppingsForJs, 15, 512) ?>,

                summaryOpen: <?php echo json_encode($completedReceipt !== null, 15, 512) ?>,

                categories: [
                    { value: 'all', label: 'All' },
                    { value: 'woku_fan', label: 'Woku Fans' },
                    { value: 'fruit_soda', label: 'Fruit Soda' },
                    { value: 'canned_drink', label: 'Drinks' },
                ],
                activeCategory: 'all',

                cart: <?php echo json_encode($cartRestore ?? [], 15, 512) ?>,
                nextUid: <?php echo e(count($cartRestore ?? []) + 1); ?>,

                discountType: <?php echo json_encode(old('discount_type', 'none'), 512) ?>,
                dcName: <?php echo json_encode(old('dc_name', ''), 512) ?>,
                dcIdNumber: <?php echo json_encode(old('dc_id_number', ''), 512) ?>,

                paymentMethod: <?php echo json_encode(old('payment_method', 'cash'), 512) ?>,
                amountTendered: <?php echo json_encode(old('amount_tendered', ''), 512) ?>,
                gcashTransNo: <?php echo json_encode(old('gcash_trans_no', ''), 512) ?>,

                closeSummary() {
                    this.summaryOpen = false;
                },

                printReceipt(url) {
                    const frame = this.$refs.printFrame;

                    const onLoad = () => {
                        frame.removeEventListener('load', onLoad);
                        try {
                            frame.contentWindow.focus();
                            frame.contentWindow.print();
                        } catch (e) {
                            window.open(url, '_blank');
                        }
                    };

                    frame.addEventListener('load', onLoad);
                    frame.src = url + (url.includes('?') ? '&' : '?') + '_t=' + Date.now();

                    this.closeSummary();
                },

                titleCase(value) {
                    if (! value) return '';
                    return value
                        .replace(/\s+/g, ' ')
                        .split(' ')
                        .map(word => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
                        .join(' ')
                        .replace(/(['\-])(\p{L})/gu, (m, sep, letter) => sep + letter.toUpperCase());
                },

                forceUpperId() {
                    if (this.discountType === 'senior') {
                        this.dcIdNumber = String(this.dcIdNumber ?? '').toUpperCase();
                    }
                },

                formatId() {
                    let raw = String(this.dcIdNumber ?? '').replace(/\D/g, '');
                    if (raw.length > 16) raw = raw.slice(0, 16);

                    let out = '';
                    if (raw.length > 0)  out += raw.slice(0, 2);
                    if (raw.length > 2)  out += '-' + raw.slice(2, 6);
                    if (raw.length > 6)  out += '-' + raw.slice(6, 9);
                    if (raw.length > 9)  out += '-' + raw.slice(9, 16);

                    this.dcIdNumber = out;
                },

                blockIdKeys(event) {
                    const allowed = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End'];
                    if (allowed.includes(event.key)) return;
                    if ((event.ctrlKey || event.metaKey) && ['a', 'c', 'v', 'x'].includes(event.key.toLowerCase())) return;
                    if (!/^[0-9]$/.test(event.key)) {
                        event.preventDefault();
                    }
                },

                pasteId(event) {
                    event.preventDefault();
                    const text = (event.clipboardData || window.clipboardData).getData('text');
                    const digits = text.replace(/\D/g, '').slice(0, 16);
                    this.dcIdNumber = digits;
                    this.formatId();
                },

                get dcIdValid() {
                    if (this.discountType === 'senior') {
                        return this.dcIdNumber.trim().length >= 4;
                    }
                    if (this.discountType === 'pwd') {
                        const digits = String(this.dcIdNumber ?? '').replace(/\D/g, '');
                        return digits.length === 16;
                    }
                    return true;
                },

                blockNonNumeric(event) {
                    const allowed = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End'];
                    if (allowed.includes(event.key)) return;
                    if ((event.ctrlKey || event.metaKey) && ['a', 'c', 'v', 'x'].includes(event.key.toLowerCase())) return;
                    if (!/^[0-9]$/.test(event.key)) {
                        event.preventDefault();
                    }
                },

                sanitizeNumberPaste(event) {
                    event.preventDefault();
                    const text = (event.clipboardData || window.clipboardData).getData('text');
                    const clean = text.replace(/[^0-9]/g, '');
                    document.execCommand('insertText', false, clean);
                },

                blockNonInteger(event) {
                    const allowed = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End'];
                    if (allowed.includes(event.key)) return;
                    if ((event.ctrlKey || event.metaKey) && ['a', 'c', 'v', 'x'].includes(event.key.toLowerCase())) return;
                    if (!/^[0-9]$/.test(event.key)) {
                        event.preventDefault();
                    }
                },

                pasteInteger(event) {
                    event.preventDefault();
                    const text = (event.clipboardData || window.clipboardData).getData('text');
                    const clean = text.replace(/\D/g, '');
                    document.execCommand('insertText', false, clean);
                },

                setQty(line, raw) {
                    const digits = String(raw ?? '').replace(/\D/g, '');
                    if (digits === '') return;

                    let next = parseInt(digits, 10);
                    if (!Number.isFinite(next) || next < 1) next = 1;
                    if (next > 999) next = 999;

                    const item = this.menuItems.find(i => i.id === line.menu_item_id);
                    const itemLeft = item ? this.itemLeft(item) : null;

                    if (itemLeft !== null) {
                        const maxForLine = itemLeft + line.quantity;
                        if (next > maxForLine) next = Math.max(1, maxForLine);
                    }

                    line.quantity = next;
                    this.recomputeLine(line);
                },

                get filteredItems() {
                    return this.activeCategory === 'all'
                        ? this.menuItems
                        : this.menuItems.filter(i => i.category === this.activeCategory);
                },

                get baseToppings() { return this.toppings.filter(t => t.type === 'base'); },
                get extraToppings() { return this.toppings.filter(t => t.type === 'extra'); },

                get confirmDisabled() {
                    if (this.cart.length === 0) return true;
                    if (this.paymentMethod === 'cash' && this.tenderShort) return true;
                    if (this.paymentMethod === 'gcash' && this.gcashTransNo.length !== 13) return true;
                    if (this.discountType !== 'none') {
                        if (this.dcName.trim().length < 3) return true;
                        if (! this.dcIdValid) return true;
                    }
                    return false;
                },

                addItem(item) {
                    if (this.shortage(item)) return;

                    const existing = this.cart.find(l =>
                        l.menu_item_id === item.id && !l.base_topping_id && !l.extra_topping_id
                    );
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
                        base_topping_id: '',
                        extra_topping_id: '',
                        quantity: 1,
                        unit_price: item.base_price,
                        line_total: item.base_price,
                    };
                    this.cart.push(line);
                },

                recomputeLine(line) {
                    const base = this.toppings.find(t => t.id == line.base_topping_id);
                    const extra = this.toppings.find(t => t.id == line.extra_topping_id);
                    const toppingSum = (base?.price ?? 0) + (extra?.price ?? 0);
                    line.unit_price = +(line.base_price + toppingSum).toFixed(2);
                    line.line_total = +(line.unit_price * line.quantity).toFixed(2);
                },

                changeQty(line, delta) {
                    if (delta > 0 && !this.canAddCup(line)) return;
                    line.quantity = Math.max(1, line.quantity + delta);
                    this.recomputeLine(line);
                },

                removeLine(index) { this.cart.splice(index, 1); },

                get subtotal() {
                    return +this.cart.reduce((sum, l) => sum + l.line_total, 0).toFixed(2);
                },
                get discountAmount() {
                    if (this.discountType === 'none') return 0;
                    return +(this.subtotal * 0.20).toFixed(2);
                },
                get total() {
                    return +(this.subtotal - this.discountAmount).toFixed(2);
                },
                get change() {
                    if (this.paymentMethod !== 'cash' || !this.amountTendered) return 0;
                    return Math.max(0, +(this.amountTendered - this.total).toFixed(2));
                },
                get tenderShort() {
                    return this.paymentMethod === 'cash' && (+this.amountTendered || 0) < this.total;
                },

                get usage() {
                    const used = {};
                    for (const line of this.cart) {
                        const item = this.menuItems.find(i => i.id === line.menu_item_id);
                        if (!item) continue;

                        const base = this.toppings.find(t => t.id == line.base_topping_id);
                        const extra = this.toppings.find(t => t.id == line.extra_topping_id);
                        for (const t of [base, extra]) {
                            if (!t) continue;
                            used[t.id] = (used[t.id] || 0) + line.quantity;
                        }
                    }
                    return used;
                },

                qtyInCart(itemId) {
                    return this.cart.filter(l => l.menu_item_id === itemId).reduce((sum, l) => sum + l.quantity, 0);
                },

                itemLeft(item) {
                    if (item.left === null) return null;
                    return Math.max(0, item.left - this.qtyInCart(item.id));
                },

                shortage(item) {
                    const left = this.itemLeft(item);
                    if (left === null || left > 0) return null;
                    return item.left === 0 ? 'Out of stock' : 'Not enough stock';
                },

                leftLabel(item) {
                    if (item.left === null) return null;
                    const left = this.itemLeft(item);
                    if (left === 0) return 'Out of stock';
                    if (left === 1) return '1 left';
                    return left + ' left';
                },

                lowLeft(item) {
                    const left = this.itemLeft(item);
                    return left !== null && left > 0 && left <= 5 ? left : null;
                },

                canAddCup(line) {
                    const item = this.menuItems.find(i => i.id === line.menu_item_id);
                    return this.itemLeft(item) > 0;
                },

                toppingFits(line, topping) {
                    if (line.base_topping_id == topping.id || line.extra_topping_id == topping.id) return true;
                    if (topping.left === null) return true;
                    const used = this.usage[topping.id] ?? 0;
                    return (topping.left - used) >= line.quantity;
                },
            }));
        });
    </script>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\Users\Admin\wokupos\resources\views/pos/index.blade.php ENDPATH**/ ?>