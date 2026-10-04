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
     <?php $__env->slot('header', null, []); ?> Help / User Manual <?php $__env->endSlot(); ?>

    <?php
        $isCashier = auth()->user()->isCashier();
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';
        $sectionBand = 'px-4 sm:px-5 py-3 sm:py-4 bg-woku-band dark:bg-woku-band-dark border-b border-woku-border dark:border-woku-border-dark';
        $stepBody = 'p-4 sm:p-5 space-y-4';
    ?>

    <div class="max-w-3xl space-y-4 sm:space-y-5">

        
        <div class="<?php echo e($card); ?> p-5 sm:p-6">
            <h1 class="text-lg sm:text-xl font-semibold mb-1">How to use WokuPOS</h1>
            <?php if($isCashier): ?>
                <p class="text-sm text-woku-muted">
                    This guide explains how to run the counter. It starts with logging in and covers
                    taking orders, taking payment, printing receipts, and submitting the stock count
                    at the end of your shift.
                </p>
            <?php else: ?>
                <p class="text-sm text-woku-muted">
                    This guide explains how to run the business side of the stall. It covers setting
                    up the menu, keeping ingredients accurate, watching what happens during the day,
                    and exporting the reports you need.
                </p>
            <?php endif; ?>
        </div>

        <?php if($isCashier): ?>

            

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">1. Logging in</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Open the app and type the <strong>username</strong> and <strong>password</strong>
                        the owner gave you. Usernames and passwords are case sensitive, so type them
                        exactly as written.
                    </p>
                    <p class="text-sm">
                        If the password is wrong, a message tells you so. There is no limit on tries.
                        If you are still stuck, ask the owner to reset it. You cannot change your own
                        password from this account.
                    </p>
                    <p class="text-sm text-woku-muted">
                        After you log in, the POS screen opens.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">2. Taking an order</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>The POS screen opens after login. The menu is grouped by category: Woku Fans, Fruit Soda, and Drinks. Tap a category tab to narrow the list, or leave it on <strong>All</strong> to see everything.</li>
                        <li>Tap a menu item to add it to the cart on the right. The cart holds the current order.</li>
                        <li>If the item takes toppings, two dropdowns appear on the cart line: one for the <strong>base</strong> (Siomai or Lumpia) and one for the <strong>extra</strong> (Egg). Pick one of each, or neither. The line total updates as soon as you choose.</li>
                        <li>To change the number of cups on a line, use the <strong>minus</strong> and <strong>plus</strong> buttons, or type a number into the quantity box. The system will not let you order more than the remaining ingredients can cover.</li>
                        <li>If the customer changes their mind, tap the red <strong>X</strong> on that line to remove it. If they leave without buying, clear the whole cart.</li>
                    </ol>
                    <p class="text-sm text-woku-muted">
                        Items marked <em>Out of stock</em> or <em>Not enough stock</em> cannot be added.
                        That means the ingredient counts on file are not enough to make the item. If you
                        can see the ingredients on the shelf, tell the owner so the counts can be checked.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">3. Applying a Senior or PWD discount</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Under the <strong>Discount</strong> heading in the cart panel, tap <strong>Senior</strong> or <strong>PWD</strong>. The total drops by 20 percent right away.</li>
                        <li>Two fields appear: <strong>Cardholder Name</strong> and <strong>ID Number</strong>. Both are required.</li>
                        <li>Type the name exactly as it appears on the card. Each word is automatically capitalized as you type.</li>
                        <li>For PWD IDs, type only the numbers. The dashes are added for you in the correct format: <span class="font-mono break-all">RR-PPMM-BBB-NNNNNNN</span>, for example <span class="font-mono break-all">01-0203-000-0000001</span>. A green note appears when the format is valid.</li>
                        <li>For Senior IDs, type whatever is printed on the card. There is a minimum of 4 characters.</li>
                    </ol>
                    <p class="text-sm text-woku-muted">
                        If you tap the wrong discount, tap <strong>None</strong> to clear it. The name
                        and ID fields empty out too.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">4. Taking payment</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Under <strong>Payment</strong>, choose how the customer is paying.
                    </p>

                    <p class="text-sm"><strong>Cash:</strong></p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Tap <strong>Cash</strong>.</li>
                        <li>Type the amount the customer handed you.</li>
                        <li>The screen shows the change to give back. If the amount is less than the total, the Confirm button stays disabled until you correct it.</li>
                        <li>Hand the change back, then tap <strong>Confirm Order</strong>.</li>
                    </ol>

                    <p class="text-sm"><strong>GCash:</strong></p>
                    <p class="text-sm">
                        GCash payments go to the stall's GCash account. You need the GCash app open on
                        the device that receives the payments. Ask the owner which device that is if
                        it is not the one you are using. The reference number you type into the POS
                        comes from that app, not from the customer's phone.
                    </p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Tap <strong>GCash</strong> in the POS.</li>
                        <li>Tell the customer the amount, then have them scan the stall's GCash QR code or send the amount to the stall's GCash number.</li>
                        <li>Wait for the payment to arrive. The GCash device shows a notification that reads something like "You received PHP X from [customer name]." Do not skip this step or confirm the order early.</li>
                        <li>Open the notification, or open the GCash app and find the transaction in the history.</li>
                        <li>Read the <strong>13-digit reference number</strong> from the transaction details. It is usually near the top, labeled as the reference number or transaction number.</li>
                        <li>Type those 13 digits into the GCash field on the POS. The counter under the field tracks how many you have entered.</li>
                        <li>When all 13 digits are in, the Confirm button unlocks. Tap <strong>Confirm Order</strong>.</li>
                    </ol>
                    <p class="text-sm text-woku-muted">
                        If the GCash notification has not arrived after a minute or two, ask the customer
                        to wait, then open the GCash app and check the transaction history directly.
                        Push notifications sometimes fail even though the payment went through. Do not
                        confirm the order until you can see the payment in the app.
                    </p>

                    <p class="text-sm text-woku-muted">
                        In both cases, once you tap Confirm, the order is final. If you find out later
                        it was wrong, ask the owner to void it.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">5. Printing the receipt</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        After you confirm an order, a window appears with the order number, the items,
                        the total, and the change due (for cash sales). Tap <strong>Print Receipt</strong>
                        and the receipt goes to the printer.
                    </p>
                    <p class="text-sm">
                        If the printer jams, press <strong>Escape</strong> to close the window. You can
                        print the receipt later from the Receipts list. Do not re-take the order.
                    </p>
                    <p class="text-sm text-woku-muted">
                        If the customer does not want a receipt, press Escape or close the window. The
                        order is already saved either way.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">6. Finding a past receipt</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Tap <strong>Receipts</strong> in the sidebar. The list shows your own orders
                        for the selected date, newest first. Today's date is selected by default.
                    </p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Change the date to look at a different day.</li>
                        <li>Type part of an order number into the search box to narrow the list. The search only looks within the selected date, because order numbers restart each day.</li>
                        <li>Tap <strong>View</strong> to open a receipt. Tap <strong>Print</strong> to reprint it.</li>
                        <li>Use <strong>Print Receipts</strong> at the top to print every receipt in the current list. Useful when reconciling at the end of the day.</li>
                    </ol>
                    <p class="text-sm text-woku-muted">
                        You only see your own receipts. Other cashiers' orders are visible to the owner,
                        not to you.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">7. Submitting your stock count</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        At the end of your shift, count what is actually on the shelf so the owner can
                        compare it with what the system thinks is there. This keeps the numbers
                        accurate over time.
                    </p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Tap <strong>Stock Count</strong> in the sidebar.</li>
                        <li>Ingredients are grouped by category: Raw, Condiments, Beverages, and Disposables. Open a category to see its list.</li>
                        <li>For each ingredient, count what you can physically see and type the number. The unit is written under the name. <em>in pc</em> means count pieces or heads, <em>in bundle</em> means count bundles, <em>in kg</em> means kilograms, <em>in g</em> means grams, and so on.</li>
                        <li>If something unusual happened such as spoilage, spillage, or misplaced stock, tap the note icon on that line and add a short remark. This gets recorded so the owner understands any big differences.</li>
                        <li>Use the filter box at the top to jump to a specific ingredient.</li>
                        <li>When you are done, tap <strong>Submit Count</strong>. The system saves what you found. It does <strong>not</strong> change the stock number on its own. The owner decides whether to apply the correction.</li>
                    </ol>
                    <p class="text-sm text-woku-muted">
                        This is a <em>blind count</em>. The system does not show you what it expects.
                        Your job is to enter what you actually see, not what you think the system
                        wants to hear. If you are unsure about something, leave it blank and mention
                        it to the owner.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">8. Checking your end-of-shift report</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Tap <strong>Reports</strong> in the sidebar. Your end-of-shift report for today
                        appears. It shows:
                    </p>
                    <ul class="text-sm space-y-1 list-disc list-inside">
                        <li>How many orders you took.</li>
                        <li>How many items you sold.</li>
                        <li>Your gross sales, discounts, and net sales.</li>
                        <li>How much was paid in cash and how much by GCash.</li>
                        <li>The time of the first and last order.</li>
                    </ul>
                    <p class="text-sm">
                        Tap <strong>Export PDF</strong> if you want to save or print it. Your report is
                        always for today. If you need a report for another day, ask the owner.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">9. Logging out</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Tap the logout icon at the bottom of the sidebar, then confirm. Always log out
                        at the end of your shift so the next cashier uses their own account. Every
                        order is tagged with the account that rang it up, and that matters for the
                        reports.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">10. When something goes wrong</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        A few situations that come up, and what to do:
                    </p>
                    <ul class="text-sm space-y-2 list-disc list-inside">
                        <li><strong>An item shows out of stock but you can see it on the shelf.</strong> The ingredient count on file is lower than reality. Tell the owner. Do not try to fix it yourself.</li>
                        <li><strong>A customer paid by GCash but no notification arrived.</strong> Do not confirm the order yet. Wait a moment, then open the GCash app and check the transaction history directly. Push notifications sometimes fail. Only proceed once you can see the payment in the app.</li>
                        <li><strong>The GCash reference number does not fit.</strong> The field only accepts 13 digits. If the number the customer shows is a different length, they may be looking at the wrong number. Ask them to check the confirmation screen, or look up the transaction in the stall's GCash app instead.</li>
                        <li><strong>The customer paid but the receipt will not print.</strong> Take the order anyway. The sale is recorded. Print the receipt later from the Receipts list.</li>
                        <li><strong>You rang up the wrong item and the customer already paid.</strong> Tell the owner. They can void the order. Do not try to balance it out by ringing up a second order.</li>
                        <li><strong>You forgot your password.</strong> Ask the owner. Only they can reset it.</li>
                        <li><strong>The screen looks wrong or is unresponsive.</strong> Refresh the browser once. If it is still broken, tell the owner and use pen and paper for the rest of the shift.</li>
                    </ul>
                </div>
            </div>

        <?php else: ?>

            

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">1. Getting oriented</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        When you log in, the <strong>Dashboard</strong> opens. It shows today's revenue,
                        order count, items sold, low-stock items, and a chart of the last 7 or 30 days.
                        The sidebar links to every other part of the system.
                    </p>
                    <p class="text-sm">
                        The sidebar has seven sections, in this order:
                    </p>
                    <ul class="text-sm space-y-1 list-disc list-inside">
                        <li><strong>Home:</strong> the dashboard with today's numbers.</li>
                        <li><strong>POS:</strong> the counter. Owners can take orders here, which is useful when covering a shift.</li>
                        <li><strong>Inventory:</strong> ingredients, products, and restocking.</li>
                        <li><strong>Stock Count:</strong> the physical count, also available to cashiers.</li>
                        <li><strong>Reports:</strong> sales, best sellers, stock variance, and more.</li>
                        <li><strong>Audit:</strong> what happened, who did it, and when.</li>
                        <li><strong>Users:</strong> staff accounts.</li>
                    </ul>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">2. Using the POS as an owner</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        The POS is the same screen cashiers use. You can open it from the sidebar.
                        Taking an order works exactly as described in the cashier's manual: tap an
                        item, pick toppings, choose the payment method, confirm, and print.
                    </p>
                    <p class="text-sm">
                        A few things to keep in mind when you ring up a sale yourself:
                    </p>
                    <ul class="text-sm space-y-2 list-disc list-inside">
                        <li>The order is recorded under <strong>your</strong> name, not a cashier's. It shows up in your shift figures and in the per-cashier summary on the Audit page. If you are covering a cashier's break, that is usually what you want. If the sale really belongs to the cashier, ring it up under their account instead.</li>
                        <li>Everything else behaves the same. Stock is reduced automatically, the receipt prints the same way, and the void rules apply the same way.</li>
                        <li>To void an order you just took, do it from <strong>Audit, then Orders</strong>. You do not need to re-enter your credentials, but the void is still recorded.</li>
                    </ul>
                    <p class="text-sm text-woku-muted">
                        The POS is not a test screen. Every sale is real. If you are just exploring,
                        do not confirm the order.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">3. Setting up ingredients first</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Ingredients need to exist before you can build products that use them. Go to
                        <strong>Inventory</strong> and add every ingredient your menu touches.
                    </p>
                    <p class="text-sm">
                        Every ingredient has two units to think about:
                    </p>
                    <ul class="text-sm space-y-2 list-disc list-inside">
                        <li><strong>Recipe unit:</strong> how recipes measure the ingredient. If a Woku Fan uses "0.4 tablespoons of cabbage," the recipe unit is tbsp.</li>
                        <li><strong>Count unit:</strong> how you or the cashier counts it on the shelf. If cabbage comes by the head, the count unit is pc (piece).</li>
                    </ul>
                    <p class="text-sm">
                        When those two differ, set a factor that links them. For cabbage, one head
                        gives about 128 tablespoons, so the count unit is pc and the factor is 128.
                        The cashier counts heads and the system stores tablespoons. Recipes do not
                        need to change.
                    </p>
                    <p class="text-sm">
                        Seasonings are a similar case. They are counted by weight in grams but
                        measured by volume in recipes. Black Pepper, for example, has recipe unit
                        <span class="font-mono">tbsp</span>, count unit <span class="font-mono">g</span>,
                        and factor <span class="font-mono">0.142857</span>. That means one gram is
                        about 0.143 tablespoons. The cashier enters grams, and the system stores
                        tablespoons.
                    </p>
                    <p class="text-sm text-woku-muted">
                        Ingredients you no longer use should be <strong>archived</strong>, not
                        deleted. Past orders still reference them, and deleting would break the
                        history.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">4. Building the menu</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Go to <strong>Inventory, then Products</strong>. Every product is built from
                        a recipe: the list of ingredients it uses per cup. This is what drives the
                        automatic stock reduction when a sale happens.
                    </p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Tap <strong>Add Product</strong>.</li>
                        <li>Give it a name, a category (Woku Fan, Fruit Soda, or Canned Drink), and a base price.</li>
                        <li>If the product takes toppings, check <em>Has toppings</em>. Woku Fans do. Sodas and cans do not.</li>
                        <li>Add the recipe. Pick each ingredient from the dropdown, then enter how much one cup uses in that ingredient's recipe unit.</li>
                        <li>Save. The product appears in the list.</li>
                    </ol>
                    <p class="text-sm">
                        Every product needs a recipe, including canned drinks. A canned Coke's recipe
                        is one line: 1 can of Coke. When the cashier sells one, the can count drops
                        by one.
                    </p>
                    <p class="text-sm text-woku-muted">
                        To take a product off the menu without losing its history, use the
                        <strong>Disable</strong> button on the product list. It disappears from the
                        POS but stays in past orders. Tap <strong>Enable</strong> to bring it back.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">5. Recording a restock</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        When new supplies arrive, log them so the system knows what is on the shelf.
                        From Inventory, tap <strong>Restock</strong>.
                    </p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Pick the ingredient you are restocking.</li>
                        <li>Enter the quantity received. The field is in the ingredient's count unit (pieces, bundles, kilos, grams), which is easier than converting to the recipe unit yourself.</li>
                        <li>Enter the unit cost if you know it. This feeds the Inventory Cost report.</li>
                        <li>Enter the date purchased and, optionally, the receipt number.</li>
                        <li>For raw ingredients, you can also add an expiry date so future batches are tracked.</li>
                        <li>Submit. Stock goes up immediately, and the entry shows in the recent restocks list.</li>
                    </ol>
                    <p class="text-sm text-woku-muted">
                        If you do not know the cost, leave it blank. The restock still records; it just
                        shows as zero pesos in the Inventory Cost report.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">6. Managing staff accounts</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Go to <strong>Users</strong> to add, edit, or deactivate staff. There are
                        three roles:
                    </p>
                    <ul class="text-sm space-y-2 list-disc list-inside">
                        <li><strong>Cashier:</strong> runs the POS, sees their own receipts, submits stock counts. No access to Inventory, Audit, or Users.</li>
                        <li><strong>Admin:</strong> runs the business side. Everything except managing other admin accounts.</li>
                        <li><strong>Lead admin:</strong> a regular admin, plus the ability to manage other admin accounts. Usually the owner.</li>
                    </ul>
                    <p class="text-sm">
                        To add someone, tap <strong>Add User</strong>, fill in their name, username,
                        role, and a starting password. Tell them the password in person.
                    </p>
                    <p class="text-sm">
                        When someone leaves, <strong>deactivate</strong> their account instead of
                        deleting it. They are signed out on their next action, and the audit trail
                        keeps referencing them.
                    </p>
                    <p class="text-sm text-woku-muted">
                        If a cashier forgets their password, use <strong>Reset Password</strong> on
                        their row. You set a new one, and they do not need the old one.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">7. Watching the day as it happens</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Two places to check during the day:
                    </p>
                    <p class="text-sm">
                        <strong>Dashboard:</strong> the four KPI cards at the top show revenue,
                        orders, items sold, and low-stock items. They refresh whenever you reload
                        the page. The chart tracks the last 7 or 30 days.
                    </p>
                    <p class="text-sm">
                        <strong>Audit:</strong> this is where you see what actually happened. Four
                        tabs:
                    </p>
                    <ul class="text-sm space-y-1 list-disc list-inside">
                        <li><strong>Orders:</strong> every order in a date range, with the cashier who took it, and a per-cashier summary at the top.</li>
                        <li><strong>Voids:</strong> every voided order, with the reason and who approved it.</li>
                        <li><strong>Logins:</strong> who signed in and out, and when.</li>
                        <li><strong>Activity:</strong> every action anyone took. Restocks, price changes, user edits, exports.</li>
                    </ul>
                    <p class="text-sm text-woku-muted">
                        Use the date range and staff filter at the top to narrow any tab. Selecting
                        a cashier in the filter shows only their activity.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">8. Voiding an order</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Sometimes an order is rung up wrong and the customer has already paid.
                        Voiding cancels it so it drops out of your reports.
                    </p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Open <strong>Audit, then Orders</strong> and find the order.</li>
                        <li>Tap <strong>Void</strong>. A small window opens.</li>
                        <li>Pick a reason from the dropdown (wrong item, customer changed mind, and so on). Add a note if the reason needs context.</li>
                        <li>Enter your admin username and password. This is required for every void.</li>
                        <li>Confirm. The order is marked as voided and disappears from report totals.</li>
                    </ol>
                    <p class="text-sm">
                        Two things to remember:
                    </p>
                    <ul class="text-sm space-y-2 list-disc list-inside">
                        <li><strong>Voiding does not refund money.</strong> Handle the refund yourself, outside the system. For a cash sale, hand the customer their money back from the drawer. For a GCash sale, send the amount back through the GCash app, using the reference number from the original transaction to find it.</li>
                        <li><strong>Voiding does not restore stock.</strong> If the food was made, the ingredients were used. If it was not made, the next stock count will pick it up.</li>
                    </ul>
                    <p class="text-sm text-woku-muted">
                        Only admins can void. Cashiers cannot do it from their own account, which
                        keeps the audit trail clear.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">9. Reviewing stock counts</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Cashiers count the shelf at the end of their shifts. Their counts are
                        observations, not corrections, so the stock number in the system does not
                        change when they submit. What changes is that you now have a comparison.
                    </p>
                    <p class="text-sm">
                        The last ten counts appear at the top of <strong>Inventory</strong>, one row
                        per ingredient, showing what the system expected on the left and what the
                        cashier found on the right.
                    </p>
                    <p class="text-sm">
                        For a fuller picture, run <strong>Reports, then Stock Variance</strong> over a
                        date range. It shows:
                    </p>
                    <ul class="text-sm space-y-1 list-disc list-inside">
                        <li>Which ingredients had the biggest differences.</li>
                        <li>Whether the same ingredient is off repeatedly, which means the recipe needs adjusting, or only once, which suggests spillage or a miscount.</li>
                        <li>Which cashier submitted each count.</li>
                    </ul>
                    <p class="text-sm">
                        If a count is closer to reality than the system's number, you can
                        <strong>correct</strong> the ingredient from Inventory. Open it, edit the
                        current stock, give a reason, and save. The correction is recorded in the
                        same history.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">10. Reports and exports</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Go to <strong>Reports</strong>. There are five:
                    </p>
                    <ul class="text-sm space-y-2 list-disc list-inside">
                        <li><strong>Sales:</strong> daily and total figures for a week or month, broken down by payment method and discount type.</li>
                        <li><strong>Best Sellers:</strong> which menu items and toppings sold most, ranked by items sold and revenue.</li>
                        <li><strong>Inventory Cost:</strong> what you spent on restocks in the period, grouped by ingredient and category.</li>
                        <li><strong>Stock Variance:</strong> how far off the system's estimates are from the cashiers' physical counts.</li>
                        <li><strong>End-of-Shift:</strong> a per-cashier view of one day's orders.</li>
                    </ul>
                    <p class="text-sm">
                        Pick a report, a period, and a date. The report renders on screen right away.
                        To save a copy, tap <strong>Export PDF</strong> for a printout or
                        <strong>Export Excel</strong> for data you can analyze.
                    </p>
                    <p class="text-sm">
                        Every export is logged. The most recent ten show at the bottom of the page,
                        with a download link for each.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">11. Logging out</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Tap the logout icon at the bottom of the sidebar and confirm. Always log out
                        when you leave the terminal, even for a short break, so nobody else uses your
                        account.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">12. When something goes wrong</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        A few situations that come up, and what to do:
                    </p>
                    <ul class="text-sm space-y-2 list-disc list-inside">
                        <li><strong>A cashier says an item is out of stock but you can see it on the shelf.</strong> Open Inventory and check that ingredient's current stock. If it is wrong, correct it from the modal with a reason. The next count will confirm.</li>
                        <li><strong>A cashier reports a printing problem.</strong> Receipts open in a new tab and print through the browser. Check that the printer is connected and set as the default.</li>
                        <li><strong>A GCash payment came in but the reference number does not fit.</strong> The POS expects exactly 13 digits. If the transaction in the GCash app shows a different length, they may be looking at the wrong number. Open the transaction details and check the field labeled "Ref No." or similar.</li>
                        <li><strong>You need to void something but cannot remember your password.</strong> You can reset any staff password from Users, including your own, using the Reset Password button. Then sign out and back in.</li>
                        <li><strong>An ingredient's count is consistently off.</strong> Run a Stock Variance report and look for the pattern. If it is always off in the same direction and by roughly the same amount, the recipe's portion is probably wrong and needs adjusting.</li>
                        <li><strong>Something in the reports does not match what you expect.</strong> Check the date range first. The default is the last 7 days, not today.</li>
                        <li><strong>An expiry badge is stuck on an ingredient you know is fresh.</strong> Open Inventory, edit the ingredient, and correct its stock to zero with a reason. Then restock the new batch with its correct expiry. The old badge clears.</li>
                    </ul>
                </div>
            </div>

        <?php endif; ?>

        
        <div class="<?php echo e($card); ?> p-4 sm:p-5">
            <p class="text-xs text-woku-muted">
                If something is unclear, or broken, note the exact screen and what you were doing,
                then pass it on to the person who maintains the system.
            </p>
        </div>

    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\Users\Admin\wokupos\resources\views/help/index.blade.php ENDPATH**/ ?>