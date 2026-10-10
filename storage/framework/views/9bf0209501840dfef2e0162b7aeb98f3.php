<?php
    $isCashier = auth()->user()->isCashier();

    // Text pills for all three row actions. Grey for the safe pair
    // (View, Print), red for Void. Matches the woku-btn-* classes used
    // elsewhere in the app so a "Void" here looks like a "Void" on the
    // Audit page.
    $btn = 'woku-btn-neutral';
    $void = 'woku-btn-danger';

    $methods = ['cash' => 'Cash', 'gcash' => 'GCash'];
?>

<tbody id="receipts-rows">
    <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
            <td class="px-4 py-3 font-medium">
                #<?php echo e($order->order_number); ?>

                <?php if($order->order_status !== 'completed'): ?>
                    <span class="ml-1.5 woku-badge-danger">Voided</span>
                <?php endif; ?>
            </td>
            <td class="px-4 py-3 text-woku-muted"><?php echo e($order->created_at->format('M j, g:i A')); ?></td>
            <?php if (! ($isCashier)): ?>
                <td class="px-4 py-3 text-woku-muted"><?php echo e($order->cashier->name ?? '—'); ?></td>
            <?php endif; ?>
            <td class="px-4 py-3 text-right"><?php echo e((int) $order->items_sum_quantity); ?></td>
            <td class="px-4 py-3 text-woku-muted"><?php echo e($methods[$order->payment_method] ?? $order->payment_method); ?></td>
            <td class="px-4 py-3 text-right font-medium">₱<?php echo e(number_format($order->total, 2)); ?></td>
            <td class="px-4 py-3 text-right whitespace-nowrap">
                <div class="inline-flex items-center gap-1.5">
                    <a href="<?php echo e(route('receipts.show', $order)); ?>" class="<?php echo e($btn); ?>">View</a>

                    
                    <?php if($order->order_status === 'completed'): ?>
                        <a href="<?php echo e(route('receipts.show', ['order' => $order, 'print' => 1])); ?>" class="<?php echo e($btn); ?>">Print</a>
                    <?php endif; ?>

                    
                    <?php if($order->order_status === 'completed' && auth()->id() === $order->cashier_id): ?>
                        <button type="button"
                                @click="$dispatch('open-void', {
                                    id: <?php echo e($order->order_id); ?>,
                                    number: '<?php echo e($order->order_number); ?>',
                                    total: '₱<?php echo e(number_format((float) $order->total, 2)); ?>',
                                })"
                                class="<?php echo e($void); ?>">
                            Void
                        </button>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr>
            <td colspan="<?php echo e($isCashier ? 6 : 7); ?>" class="px-4 py-8 text-center text-woku-muted">
                <?php if(filled($search)): ?>
                    No receipts on this date match &ldquo;<?php echo e($search); ?>&rdquo;.
                <?php else: ?>
                    No receipts found on this date.
                <?php endif; ?>
            </td>
        </tr>
    <?php endif; ?>
</tbody><?php /**PATH C:\Users\Admin\wokupos\resources\views/receipts/_rows.blade.php ENDPATH**/ ?>