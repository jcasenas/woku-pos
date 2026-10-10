<?php
    $fmt = function ($value, string $type = 'text') {
        if ($type === 'money') {
            $n = (float) $value;
            return ($n < 0 ? '−' : '') . '₱' . number_format(abs($n), 2);
        }
        return (string) $value;
    };
?>

<div class="receipt">
    <div class="center name"><?php echo e($receipt['business']['name']); ?></div>
    <?php $__currentLoopData = $receipt['business']['lines']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $businessLine): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="center"><?php echo e($businessLine); ?></div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <div class="center provisional">Provisional Receipt</div>

    <div class="rule"></div>

    <?php if($receipt['order']['voided']): ?>
        <div class="void">VOIDED</div>
    <?php endif; ?>
    <div class="row"><span>Order No.</span><span>#<?php echo e($receipt['order']['number']); ?></span></div>
    <div class="row"><span>Date</span><span><?php echo e($receipt['order']['date']); ?> <?php echo e($receipt['order']['time']); ?></span></div>

    <?php $__currentLoopData = $receipt['discount']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $type]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="row"><span><?php echo e($label); ?></span><span><?php echo e($fmt($value, $type)); ?></span></div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <div class="rule"></div>

    <?php $__currentLoopData = $receipt['lines']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $line): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="row">
            <span class="grow"><?php echo e($line['qty']); ?> x <?php echo e($line['name']); ?></span>
            <span><?php echo e($fmt($line['total'], 'money')); ?></span>
        </div>
        <?php if($line['toppings']): ?>
            <div class="sub">+ <?php echo e($line['toppings']); ?></div>
        <?php endif; ?>
        <?php if($line['qty'] > 1): ?>
            <div class="sub"><?php echo e($fmt($line['unit_price'], 'money')); ?> each</div>
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <div class="rule"></div>

    <?php $__currentLoopData = $receipt['totals']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $type]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="row <?php echo e($label === 'TOTAL' ? 'total' : ''); ?>">
            <span><?php echo e($label); ?></span>
            <span><?php echo e($fmt($value, $type)); ?></span>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <div class="rule"></div>

    <?php $__currentLoopData = $receipt['payment']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $type]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="row">
            <span><?php echo e($label); ?></span>
            <span><?php echo e($fmt($value, $type)); ?></span>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <div class="rule"></div>

    <div class="center cashier">Served by <?php echo e($receipt['order']['cashier']); ?></div>

    <div class="footer-gap"></div>

    <div class="center"><?php echo e($receipt['footer']); ?></div>

    <div class="disclaimer-gap"></div>
    
    <div class="center disclaimer">THIS DOCUMENT IS NOT VALID FOR CLAIM OF INPUT TAX</div>
</div><?php /**PATH C:\Users\Admin\wokupos\resources\views/receipts/_receipt.blade.php ENDPATH**/ ?>