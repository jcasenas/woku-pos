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
                    This is your guide to running the counter. It covers everything from logging in
                    at the start of your shift to submitting your stock count at the end. Read it once
                    when you're new, then keep it handy for the questions that come up.
                </p>
            <?php else: ?>
                <p class="text-sm text-woku-muted">
                    This is your guide to running the business side of the stall. It covers setting up
                    the menu, keeping ingredients accurate, watching what happens during the day, and
                    pulling the reports you need. Read it once when you're new, then keep it handy for
                    the questions that come up.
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
                        the owner gave you. Usernames are lowercase, and both fields are case-sensitive,
                        so type carefully.
                    </p>
                    <p class="text-sm">
                        If you get the password wrong, you'll see a message telling you so. There's no
                        limit on tries, but if you're stuck, ask the owner to reset it. You can't change
                        your own password from this account.
                    </p>
                    <p class="text-sm text-woku-muted">
                        Once you're in, you land on the <strong>POS</strong> screen. That's your home
                        base for the whole shift.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">2. Taking an order</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>You're already on the POS screen when you log in. The menu items are grouped by category: Woku Fans, Fruit Soda, and Drinks. Tap a category tab to filter, or leave it on <strong>All</strong> to see everything.</li>
                        <li>Tap a menu item to add it to the cart on the right. The cart is where the current order lives.</li>
                        <li>If the item takes toppings, two dropdowns appear on its cart line: one for the <strong>base</strong> (Siomai or Lumpia) and one for the <strong>extra</strong> (Egg). You can pick one of each, or neither. The line total updates as soon as you choose.</li>
                        <li>To change how many cups of an item, use the <strong>−</strong> and <strong>+</strong> buttons, or click into the quantity box and type a number directly. It won't let you go above what the ingredients can actually cover.</li>
                        <li>If the customer changes their mind, tap the red <strong>×</strong> on that line to remove it. The cart clears entirely when they leave without buying.</li>
                    </ol>
                    <p class="text-sm text-woku-muted">
                        Items that show <em>Out of stock</em> or <em>Not enough stock</em> can't be
                        added. That's the system telling you the ingredients aren't there. If you
                        believe the item should be available (you can see the cans on the shelf, for
                        example), let the owner know so they can check the ingredient count.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">3. Applying a Senior or PWD discount</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Under the <strong>Discount</strong> heading in the cart panel, tap <strong>Senior</strong> or <strong>PWD</strong>. The total updates right away with 20% off.</li>
                        <li>Two fields appear: <strong>Cardholder Name</strong> and <strong>ID Number</strong>. Both are required.</li>
                        <li>Type the name exactly as it appears on the card. The system capitalizes each word for you as you type.</li>
                        <li>For PWD IDs, type the numbers and dashes get inserted automatically. The format is <span class="font-mono break-all">RR-PPMM-BBB-NNNNNNN</span>, for example <span class="font-mono break-all">01-0203-000-0000001</span>. When it's valid, a green check appears.</li>
                        <li>For Senior IDs, type whatever the card says. A 4-character minimum is enforced so you can't skip it.</li>
                    </ol>
                    <p class="text-sm text-woku-muted">
                        If you tap the discount by accident, tap <strong>None</strong> to clear it.
                        The name and ID fields will empty out too.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">4. Taking payment</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Under <strong>Payment</strong>, choose the method the customer is using.
                    </p>

                    <p class="text-sm"><strong>Cash:</strong></p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Tap <strong>Cash</strong>.</li>
                        <li>Type the amount the customer handed you.</li>
                        <li>The screen shows how much change you owe. If they hand you less than the total, the Confirm button stays disabled until you fix it.</li>
                        <li>Hand the change back, then confirm the order.</li>
                    </ol>

                    <p class="text-sm"><strong>GCash:</strong></p>
                    <p class="text-sm">
                        GCash payments come in to the stall's GCash account. You'll need the GCash app
                        open on the device that receives the payments (ask the owner which device
                        that is, if it isn't the one you're on). The reference number you type into
                        the POS comes from that app, not from the customer's phone.
                    </p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Tap <strong>GCash</strong> in the POS.</li>
                        <li>Tell the customer the amount and let them scan the stall's GCash QR code, or ask them to send the payment to the stall's GCash number.</li>
                        <li>Wait for the payment to land. You'll see a notification on the GCash device saying "You received ₱X from [customer name]." Don't skip this step or confirm the order early.</li>
                        <li>Open the notification, or open the GCash app and find the transaction in the history.</li>
                        <li>Read the <strong>13-digit reference number</strong> off the transaction detail. It's usually shown near the top, labeled as the reference number or transaction number.</li>
                        <li>Type those 13 digits into the POS GCash field. The counter under the field tracks how many you've entered.</li>
                        <li>Once all 13 digits are in, the Confirm button unlocks. Tap <strong>Confirm Order</strong>.</li>
                    </ol>
                    <p class="text-sm text-woku-muted">
                        If the GCash notification hasn't arrived within a minute or two, ask the
                        customer to wait a moment, then check the GCash app's transaction history
                        directly. Sometimes the push notification doesn't come through but the
                        payment did. Never confirm the order until you can see the payment in the
                        GCash app.
                    </p>

                    <p class="text-sm text-woku-muted">
                        In both cases, once you tap Confirm, the order is final. If you get to the
                        wrong conclusion, ask the owner to void the order and start again.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">5. Printing the receipt</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Right after you confirm, an <strong>Order Completed</strong> window appears
                        showing the order number, the items, the total, and (for cash) the change you
                        owe. Tap <strong>Print Receipt</strong> and the receipt goes to the printer.
                    </p>
                    <p class="text-sm">
                        If the printer jams, press <strong>Escape</strong> to close the window. You can
                        reprint later from the Receipts list. Don't re-take the order.
                    </p>
                    <p class="text-sm text-woku-muted">
                        If the customer is walking away and doesn't want a receipt, you can leave the
                        window open or press Escape. The order is already recorded either way.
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
                        for a chosen date, newest first. Today's date is picked by default.
                    </p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Change the date to look at a different day.</li>
                        <li>Type part of an order number in the search box to narrow the list. The search
                            only looks within the selected date, since order numbers repeat across days.</li>
                        <li>Click the <strong>eye</strong> icon to open a receipt. Click the <strong>printer</strong>
                            icon to reprint it.</li>
                        <li>Use <strong>Print Receipts</strong> at the top to print every receipt in the
                            current list in one go. Useful for end-of-day reconciliation.</li>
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
                        At the end of your shift, you count what's actually on the shelf so the owner
                        can compare it against what the system thinks. This is how the numbers stay
                        honest.
                    </p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Tap <strong>Stock Count</strong> in the sidebar.</li>
                        <li>Ingredients are grouped by category: Raw, Condiments, Beverages, and Disposables. Open a category to see its list.</li>
                        <li>For each ingredient, count what you can physically see and enter the number. The unit is written under the name: <em>in pc</em> means count pieces or heads, <em>in bundle</em> means count bundles, <em>in kg</em> means kilograms, <em>in g</em> means grams, and so on.</li>
                        <li>If something unusual happened (spoilage, spillage, misplacement), tap the note icon on that line and add a short remark. This goes on the record so the owner understands any big variances.</li>
                        <li>Use the filter box at the top to jump to a specific ingredient if you want to check something.</li>
                        <li>When you're done, tap <strong>Submit Count</strong>. The system saves what you found. It does <strong>not</strong> change the stock number by itself. That decision belongs to the owner.</li>
                    </ol>
                    <p class="text-sm text-woku-muted">
                        This is a <em>blind count</em>: the system doesn't show you what it expects.
                        That's deliberate. Your job is to enter what you actually see, not what you
                        think the system wants to hear. If you're not sure about something, leave it
                        blank and mention it to the owner.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">8. Checking your end-of-shift report</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Tap <strong>Reports</strong> in the sidebar. You land on your own shift report
                        for the selected date. It shows:
                    </p>
                    <ul class="text-sm space-y-1 list-disc list-inside">
                        <li>How many orders you took.</li>
                        <li>How many cups you sold.</li>
                        <li>Your gross sales, discounts, and net sales.</li>
                        <li>How much was paid in cash versus GCash.</li>
                        <li>The first and last order times.</li>
                    </ul>
                    <p class="text-sm">
                        Use <strong>Export PDF</strong> if you want to save or print it. Change the date
                        at the top if you need a different day.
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
                        order in the system is tagged with the account that rang it up, and that
                        matters for the reports.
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
                        <li><strong>Item shows out of stock but it's on the shelf.</strong> The ingredient count in the system is lower than reality. Note it for the owner. Don't try to fix it yourself.</li>
                        <li><strong>Customer paid via GCash but no notification arrived.</strong> Don't confirm the order yet. Wait a moment, then open the GCash app and check the transaction history directly. Push notifications sometimes lag or fail. Only proceed once you can see the payment in the app.</li>
                        <li><strong>GCash reference number doesn't fit.</strong> The field only accepts 13 digits. If the customer shows you a reference that's a different length, they might be looking at the wrong number. Ask them to check the confirmation screen in their app, or look up the transaction in the stall's GCash app instead.</li>
                        <li><strong>Customer paid but the receipt won't print.</strong> Take the order anyway. The sale is recorded. Print it later from Receipts.</li>
                        <li><strong>You rang up the wrong item and the customer already paid.</strong> Tell the owner. They have the tools to void the order. Don't try to ring up a compensating order to balance it out.</li>
                        <li><strong>You forgot your password.</strong> Ask the owner. Only they can reset it.</li>
                        <li><strong>The screen looks wrong or is frozen.</strong> Refresh the browser once. If it's still broken, tell the owner and use a pen and paper for the rest of the shift.</li>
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
                        When you log in, you land on the <strong>Dashboard</strong>. This is your
                        at-a-glance view of today: revenue, order count, cups sold, low-stock items,
                        and a chart of the last 7 or 30 days. From here you can jump to any other
                        part of the system through the sidebar.
                    </p>
                    <p class="text-sm">
                        The sidebar has seven sections. In the order they appear:
                    </p>
                    <ul class="text-sm space-y-1 list-disc list-inside">
                        <li><strong>Home:</strong> today's numbers, the dashboard.</li>
                        <li><strong>POS:</strong> the counter — owners can take orders directly, useful for covering a shift.</li>
                        <li><strong>Inventory:</strong> ingredients, products, restocks.</li>
                        <li><strong>Stock Count:</strong> the physical count, also available to cashiers.</li>
                        <li><strong>Reports:</strong> sales, best sellers, stock variance, and more.</li>
                        <li><strong>Audit:</strong> what happened, by whom, when.</li>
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
                        The POS screen is the same one cashiers use, and you can reach it from the
                        sidebar. Taking an order works exactly as described in the cashier's manual
                        — tap an item, pick toppings, choose the payment method, confirm, print.
                    </p>
                    <p class="text-sm">
                        A few things to keep in mind when <em>you</em> ring up a sale:
                    </p>
                    <ul class="text-sm space-y-2 list-disc list-inside">
                        <li>The order is recorded under <strong>your</strong> name, not a cashier's. That means it shows up in your shift figures and in the per-cashier summary on the Audit page. If you were covering someone's break, that's usually what you want — but if the sale belongs to a cashier, ring it up under their account instead.</li>
                        <li>Everything else behaves the same: stock is reduced automatically, the receipt prints the same way, the void rules apply the same way.</li>
                        <li>If you need to void an order you just took, do it from <strong>Audit → Orders</strong>. You don't have to re-enter your credentials, but the void is still logged.</li>
                    </ul>
                    <p class="text-sm text-woku-muted">
                        The POS is not a "test mode" — every sale is real. If you're exploring the
                        screen for the first time, don't confirm the order.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">3. Setting up your ingredients first</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Before you can add products, the ingredients they use need to exist. Go to
                        <strong>Inventory</strong> and add each ingredient your menu touches.
                    </p>
                    <p class="text-sm">
                        Every ingredient has two units you need to think about:
                    </p>
                    <ul class="text-sm space-y-2 list-disc list-inside">
                        <li><strong>Recipe unit:</strong> how your recipes measure it. If a Woku Fan uses "0.4 tbsp of cabbage," the recipe unit is tbsp.</li>
                        <li><strong>Count unit:</strong> how you or the cashier count it on the shelf. If cabbage comes by the head, the count unit is pc (piece).</li>
                    </ul>
                    <p class="text-sm">
                        If those two are different, set a factor that bridges them. For cabbage:
                        one head yields about 128 tablespoons, so count unit = pc, factor = 128.
                        The cashier counts heads; the system stores tablespoons. You don't have to
                        change how the recipes are written.
                    </p>
                    <p class="text-sm">
                        Seasonings are the other case worth knowing: they're counted by weight in
                        grams but measured by volume in recipes. Black Pepper, for example, has
                        recipe unit <span class="font-mono">tbsp</span>, count unit
                        <span class="font-mono">g</span>, factor <span class="font-mono">0.142857</span>
                        — one gram is about 0.143 tablespoons. The cashier enters grams; the system
                        stores tablespoons.
                    </p>
                    <p class="text-sm text-woku-muted">
                        Ingredients you no longer use should be <strong>archived</strong>, not deleted.
                        Past orders still reference them, and deleting would break the history.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">4. Building the menu</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Go to <strong>Inventory → Products</strong>. Every product is built from a
                        recipe: the list of ingredients it consumes per cup. This is what drives
                        automatic stock reduction when a sale happens.
                    </p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Tap <strong>Add Product</strong>.</li>
                        <li>Give it a name, a category (Woku Fan, Fruit Soda, or Canned Drink), and a base price.</li>
                        <li>If the product takes toppings, check <em>Has toppings</em>. Woku Fans do; sodas and cans don't.</li>
                        <li>Add the recipe. Pick each ingredient from the dropdown and enter how much of it one cup uses, in that ingredient's recipe unit.</li>
                        <li>Save. The product appears in the list.</li>
                    </ol>
                    <p class="text-sm">
                        Every product needs a recipe, including canned drinks. A canned Coke's recipe
                        is one line: 1 can of Coke. When the cashier sells one, the system reduces the
                        can count by one.
                    </p>
                    <p class="text-sm text-woku-muted">
                        To take a product off the menu without losing its history, use the
                        <strong>toggle</strong> on the product list. It disappears from the POS but
                        stays in past orders.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">5. Recording a restock</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        When new supplies arrive, log them so the system knows what's on the shelf.
                        From Inventory, tap <strong>Restock</strong>.
                    </p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Pick the ingredient you're restocking.</li>
                        <li>Enter the quantity you received. The field is in the ingredient's count unit (pieces, bundles, kilos, grams), which is easier than converting to the recipe unit yourself.</li>
                        <li>Enter the unit cost if you know it. This feeds the Inventory Cost report.</li>
                        <li>Enter the date purchased and (optionally) the receipt number.</li>
                        <li>For raw ingredients, you can also log an expiry date so future batches are tracked.</li>
                        <li>Submit. Stock goes up immediately and the entry shows in the recent restocks list.</li>
                    </ol>
                    <p class="text-sm text-woku-muted">
                        If you don't know the cost, leave it blank. The restock still records; it just
                        shows as ₱0.00 in the Inventory Cost report.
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
                        <li><strong>Admin:</strong> runs the business side. Everything except managing other admins.</li>
                        <li><strong>Lead admin:</strong> a regular admin plus the ability to manage other admin accounts. Usually the owner.</li>
                    </ul>
                    <p class="text-sm">
                        To add someone, tap <strong>Add User</strong>, fill in their name, username,
                        role, and a starting password. Tell them the password in person.
                    </p>
                    <p class="text-sm">
                        If someone leaves, <strong>deactivate</strong> their account instead of deleting
                        it. They'll be signed out on their next action, and the audit trail keeps
                        referencing them.
                    </p>
                    <p class="text-sm text-woku-muted">
                        If a cashier forgets their password, use <strong>Reset Password</strong> on
                        their row. You set a new one; they don't have to remember the old one.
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
                        <strong>Dashboard:</strong> the four KPI cards at the top tell you revenue,
                        orders, cups, and any low-stock items, refreshed whenever you reload. The
                        chart tracks the last 7 or 30 days.
                    </p>
                    <p class="text-sm">
                        <strong>Audit:</strong> this is where you see what actually happened. Four tabs:
                    </p>
                    <ul class="text-sm space-y-1 list-disc list-inside">
                        <li><strong>Orders:</strong> every order in a date range, with the cashier who took it, and a per-cashier summary at the top.</li>
                        <li><strong>Voids:</strong> every voided order, with the reason and who approved it.</li>
                        <li><strong>Logins:</strong> who signed in and out, and when.</li>
                        <li><strong>Activity:</strong> every action anyone took. Restocks, price changes, user edits, exports.</li>
                    </ul>
                    <p class="text-sm text-woku-muted">
                        Use the date range and staff filter at the top to narrow any tab. Selecting a
                        cashier in the filter shows only their activity.
                    </p>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="<?php echo e($sectionBand); ?>">
                    <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide">8. Voiding an order</p>
                </div>
                <div class="<?php echo e($stepBody); ?>">
                    <p class="text-sm">
                        Sometimes an order gets rung up wrong and the customer has already paid. Voiding
                        cancels it so it drops out of your reports.
                    </p>
                    <ol class="text-sm space-y-2 list-decimal list-inside">
                        <li>Open <strong>Audit → Orders</strong> and find the order.</li>
                        <li>Tap <strong>Void</strong>. A small window opens.</li>
                        <li>Pick a reason from the dropdown (wrong item, customer changed mind, and so on). Add a note if the reason needs context.</li>
                        <li>Enter your admin username and password. This is required for every void.</li>
                        <li>Confirm. The order is marked as voided and disappears from report totals.</li>
                    </ol>
                    <p class="text-sm">
                        Two things to remember:
                    </p>
                    <ul class="text-sm space-y-2 list-disc list-inside">
                        <li><strong>Voiding does not refund money.</strong> Handle the refund yourself, outside the system. For a cash sale that means handing the customer their money back from the drawer. For a GCash sale that means sending the amount back through the GCash app, using the reference number from the original transaction to find it.</li>
                        <li><strong>Voiding does not restore stock.</strong> If the food was made, the ingredients were used. If it wasn't made, the next stock count will catch it.</li>
                    </ul>
                    <p class="text-sm text-woku-muted">
                        Only admins can void. Cashiers can't do it from their own account, which
                        keeps the audit trail clean.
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
                        observations, not corrections, so the stock number in the system doesn't
                        change when they submit. What changes is that you now have a comparison.
                    </p>
                    <p class="text-sm">
                        The last 10 counts appear at the top of <strong>Inventory</strong>, one row per
                        ingredient, showing what the system expected (left number) versus what the
                        cashier found (right number).
                    </p>
                    <p class="text-sm">
                        For a fuller picture, run <strong>Reports → Stock Variance</strong> over a date
                        range. It shows:
                    </p>
                    <ul class="text-sm space-y-1 list-disc list-inside">
                        <li>Which ingredients had the biggest differences.</li>
                        <li>Whether the same ingredient is off repeatedly (recipe needs tuning) or once (spillage, miscount).</li>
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
                        <li><strong>Best Sellers:</strong> which menu items and toppings sold most, ranked by cups and revenue.</li>
                        <li><strong>Inventory Cost:</strong> what you spent on restocks in the period, grouped by ingredient and category.</li>
                        <li><strong>Stock Variance:</strong> how far off the system's estimates are from the cashiers' physical counts.</li>
                        <li><strong>End-of-Shift:</strong> a per-cashier view of one day's orders.</li>
                    </ul>
                    <p class="text-sm">
                        Pick a report, a period, and a date. The report renders on screen immediately.
                        To save a copy, tap <strong>Export PDF</strong> (readable printout) or
                        <strong>Export Excel</strong> (data you can analyze).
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
                        when you leave the terminal, even for a short break, so nobody uses your
                        account to do something they shouldn't.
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
                        <li><strong>A cashier says an item is out of stock but you can see it on the shelf.</strong> Open Inventory and check that ingredient's current stock. If it's wrong, correct it from the modal with a reason. The next count will confirm.</li>
                        <li><strong>A cashier reports a printing problem.</strong> Receipts open in a new tab and print through the browser. Check the printer is connected and set as default.</li>
                        <li><strong>A GCash payment came in but the reference number won't fit.</strong> The POS expects exactly 13 digits. If the transaction in the GCash app shows a different length, they may be looking at the wrong number. Open the transaction detail and check the field labeled "Ref No." or similar.</li>
                        <li><strong>You need to void something but can't remember your password.</strong> You can reset any staff password from Users, including your own, using the Reset Password button. Then sign out and back in.</li>
                        <li><strong>An ingredient's count is consistently off.</strong> Run a Stock Variance report and look for the pattern. If it's always the same direction and roughly the same size, the recipe's portion is probably wrong and needs adjusting.</li>
                        <li><strong>Something in the reports doesn't match what you expect.</strong> Check the date range first. The default is the last 7 days, not today.</li>
                        <li><strong>An expiry badge is stuck on an ingredient you know is fresh.</strong> Open Inventory, edit the ingredient, and correct its stock to zero with a reason. Then restock the new batch with its correct expiry. The old badge will clear.</li>
                    </ul>
                </div>
            </div>

        <?php endif; ?>

        
        <div class="<?php echo e($card); ?> p-4 sm:p-5">
            <p class="text-xs text-woku-muted">
                Something unclear? Something broken? Note the exact screen and what you were doing,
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