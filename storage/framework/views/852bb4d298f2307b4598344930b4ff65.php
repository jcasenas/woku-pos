
<style>
    /* The receipt is always "paper": white with dark text, in light and dark mode */
    .receipt { width: <?php echo e($width); ?>mm; max-width: 100%; margin: 0 auto; padding: 4mm 3mm; background: #fff; color: #111;
               font-family: ui-monospace, 'Courier New', monospace; font-size: <?php echo e($width === 80 ? 12 : 11); ?>px; line-height: 1.35;
               box-shadow: 0 1px 6px rgba(0, 0, 0, .15); }
    .receipt .center { text-align: center; }
    .receipt .name { font-size: 1.35em; font-weight: bold; }
    .receipt .row { display: flex; justify-content: space-between; gap: 8px; }
    .receipt .row .grow { flex: 1; min-width: 0; word-break: break-word; }
    .receipt .sub { padding-left: 1.2em; color: #444; }
    .receipt .total { font-weight: bold; font-size: 1.15em; }
    .receipt .rule { border-top: 1px dashed #111; margin: 5px 0; }
    .receipt .void { text-align: center; font-weight: bold; border: 1px solid #111; margin: 4px 0; padding: 2px 0; }
    .receipt .provisional { font-size: 0.95em; letter-spacing: 0.08em; text-transform: uppercase; margin-top: 3px; padding: 2px 0; }
    .receipt .disclaimer { font-size: 0.72em; letter-spacing: 0.04em; text-transform: uppercase; color: #555; }
    .receipt-sheet { margin-bottom: 16px; }

    .disclaimer-gap { height: 8px; }

    @media print {
        @page { size: <?php echo e($width); ?>mm auto; margin: 0; }
        aside, header, .no-print { display: none !important; }
        html, body, .h-screen { height: auto !important; overflow: visible !important; background: #fff !important; }
        main { padding: 0 !important; overflow: visible !important; }
        .receipt { box-shadow: none; margin: 0; width: <?php echo e($width); ?>mm; }
        /* one receipt per page when printing several */
        .receipt-sheet { margin: 0; page-break-after: always; break-after: page; }
        .receipt-sheet:last-child { page-break-after: auto; break-after: auto; }
    }
</style><?php /**PATH C:\Users\Admin\wokupos\resources\views/receipts/_styles.blade.php ENDPATH**/ ?>