<?php
    $isCashier = auth()->user()->isCashier();
    $iconLink = 'inline-flex items-center justify-center w-8 h-8 rounded-lg text-woku-muted dark:text-white/70 hover:text-woku-red hover:bg-black/5 dark:hover:bg-white/5 transition';
    $methods = ['cash' => 'Cash', 'gcash' => 'GCash'];
?>

<tbody id="receipts-rows">
    <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
            <td class="px-4 py-3 font-medium">
                #<?php echo e($order->order_number); ?>

                <?php if($order->order_status !== 'completed'): ?>
                    <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-red-50 text-woku-red">Voided</span>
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
                <a href="<?php echo e(route('receipts.show', $order)); ?>" class="<?php echo e($iconLink); ?> mr-1" title="View" aria-label="View receipt">
                    <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </a>
                
                <?php if($order->order_status === 'completed'): ?>
                    <a href="<?php echo e(route('receipts.show', ['order' => $order, 'print' => 1])); ?>" class="<?php echo e($iconLink); ?>" title="Print" aria-label="Print receipt">
                        <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                            <path d="M6 14h12v8H6z"/>
                        </svg>
                    </a>
                <?php endif; ?>

                
                <?php if($order->order_status === 'completed' && auth()->id() === $order->cashier_id): ?>
                    <button type="button"
                            @click="$dispatch('open-void', {
                                id: <?php echo e($order->order_id); ?>,
                                number: '<?php echo e($order->order_number); ?>',
                                total: '₱<?php echo e(number_format((float) $order->total, 2)); ?>',
                            })"
                            class="<?php echo e($iconLink); ?> ml-1"
                            title="Void order" aria-label="Void order">
                        <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M9 9l6 6M15 9l-6 6"/>
                        </svg>
                    </button>
                <?php endif; ?>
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
</tbody><?php /**PATH C:\Users\Christine\OneDrive\Desktop\WOKU\woku-pos\resources\views/receipts/_rows.blade.php ENDPATH**/ ?>