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
     <?php $__env->slot('header', null, []); ?> Receipt <?php $__env->endSlot(); ?>

    <?php echo $__env->make('receipts._styles', ['width' => $receipt['width']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="no-print flex flex-wrap items-center gap-3 mb-5">
        <?php if(auth()->user()->isAdmin()): ?>
            <a href="<?php echo e(route('audit.index')); ?>"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium border border-black/25 dark:border-white/30 text-woku-muted dark:text-white/70 hover:text-woku-red transition">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                Back to Audit
            </a>
        <?php else: ?>
            <a href="<?php echo e(route('receipts.index')); ?>"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium border border-black/25 dark:border-white/30 text-woku-muted dark:text-white/70 hover:text-woku-red transition">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                Back to Receipts
            </a>
        <?php endif; ?>

        
        <?php if($order->order_status === 'completed' || auth()->user()->isAdmin()): ?>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <path d="M6 14h12v8H6z"/>
                </svg>
                Print Receipt
            </button>
        <?php endif; ?>

        
        <?php if(auth()->user()->isAdmin() && $order->order_status === 'completed'): ?>
            <button type="button"
                    @click="$dispatch('open-void', {
                        id: <?php echo e($order->order_id); ?>,
                        number: '<?php echo e($order->order_number); ?>',
                        total: '₱<?php echo e(number_format((float) $order->total, 2)); ?>',
                    })"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium border border-woku-red/40 hover:border-woku-red text-woku-red hover:bg-woku-red/5 transition">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M9 9l6 6M15 9l-6 6"/>
                </svg>
                Void Order
            </button>
        <?php endif; ?>
    </div>

    <?php if(session('status')): ?>
        <div class="no-print mb-5 text-sm text-emerald-700 bg-emerald-50 dark:bg-emerald-500/10 rounded-lg px-4 py-2.5 border border-emerald-200 dark:border-emerald-500/20">
            <?php echo e(session('status')); ?>

        </div>
    <?php endif; ?>

    <div class="receipt-sheet">
        <?php echo $__env->make('receipts._receipt', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    
    <?php if($autoPrint && ! request()->boolean('embedded')): ?>
        <script>window.addEventListener('load', () => window.print());</script>
    <?php endif; ?>

    <?php echo $__env->make('partials.void-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\Users\Christine\OneDrive\Desktop\WOKU\woku-pos\resources\views/receipts/show.blade.php ENDPATH**/ ?>