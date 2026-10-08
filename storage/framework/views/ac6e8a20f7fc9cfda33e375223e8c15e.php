<?php
    $methods = ['cash' => 'Cash', 'gcash' => 'GCash'];
?>

<tbody id="audit-orders-rows">
    <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
            <td class="px-4 py-3 font-medium">
                #<?php echo e($order->order_number); ?>

                <?php if($order->order_status !== 'completed'): ?>
                    <span class="ml-1.5 woku-badge-danger">Voided</span>
                <?php endif; ?>
            </td>
            <td class="px-4 py-3 text-woku-muted"><?php echo e($order->created_at->format('M j, g:i A')); ?></td>
            <td class="px-4 py-3 text-right"><?php echo e((int) $order->items_sum_quantity); ?></td>
            <td class="px-4 py-3 text-woku-muted"><?php echo e($methods[$order->payment_method] ?? $order->payment_method); ?></td>
            <td class="px-4 py-3 text-right font-medium">₱<?php echo e(number_format($order->total, 2)); ?></td>
            <td class="px-4 py-3 text-right whitespace-nowrap">
                <div class="inline-flex items-center gap-1.5">
                    <a href="<?php echo e(route('receipts.show', $order)); ?>" class="woku-btn-neutral">View Receipt</a>
                    <?php if($order->order_status === 'completed'): ?>
                        <button type="button"
                                @click="$dispatch('open-void', {
                                    id: <?php echo e($order->order_id); ?>,
                                    number: '<?php echo e($order->order_number); ?>',
                                    total: '₱<?php echo e(number_format((float) $order->total, 2)); ?>',
                                })"
                                class="woku-btn-danger">
                            Void
                        </button>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr>
            <td colspan="6" class="px-4 py-8 text-center text-woku-muted">
                <?php if(filled($search ?? null)): ?>
                    No orders on this date match &ldquo;<?php echo e($search); ?>&rdquo;.
                <?php else: ?>
                    No orders on this date.
                <?php endif; ?>
            </td>
        </tr>
    <?php endif; ?>
</tbody><?php /**PATH C:\Users\Admin\wokupos\resources\views/audit/_order_rows.blade.php ENDPATH**/ ?>