<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Invoice <?php echo e($order->order_no); ?> | <?php echo e(setting('site_name', 'Smart Vision Academy')); ?></title>
    <?php if(icon_url()): ?><link rel="icon" type="image/png" href="<?php echo e(icon_url()); ?>"><?php else: ?><link rel="icon" type="image/svg+xml" href="<?php echo e(asset('favicon.svg')); ?>"><?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset('assets/site/site.css')); ?>?v=<?php echo e(filemtime(public_path('assets/site/site.css'))); ?>">
</head>
<body style="background:var(--soft)">
<div class="page-body" style="padding:32px 16px">
    <div class="no-print" style="max-width:820px;margin:0 auto 1rem;display:flex;gap:.6rem;justify-content:flex-end">
        <button type="button" class="btn btn-dark" data-print><?php echo icon('printer'); ?> Print or save PDF</button>
    </div>
    <div class="invoice">
        <div class="invoice-head">
            <div>
                <?php if(logo_url()): ?><img src="<?php echo e(logo_url()); ?>" alt="" style="height:52px;width:auto;margin-bottom:.5rem"><?php else: ?><span class="brand-text"><strong><?php echo e(setting('site_name', 'Smart Vision Academy')); ?></strong><small>Publications</small></span><?php endif; ?>
                <div class="small muted"><?php echo e(setting('address')); ?><br><?php echo e(setting('phone')); ?> · <?php echo e(setting('email_publications', setting('email'))); ?></div>
            </div>
            <div style="text-align:right">
                <h1 style="font-size:1.6rem;margin:0">INVOICE</h1>
                <div><strong><?php echo e($order->order_no); ?></strong></div>
                <div class="small muted"><?php echo e(dhaka_time($order->created_at)); ?></div>
                <div class="small">Status: <?php echo e($order->statusLabel()); ?> · <?php echo e($order->paymentLabel()); ?></div>
            </div>
        </div>
        <div class="form-row" style="margin-bottom:1.2rem">
            <div><div class="small muted">Bill and ship to</div><strong><?php echo e($order->name); ?></strong><div><?php echo e($order->phone); ?></div><div><?php echo e($order->email); ?></div><div><?php echo e($order->address); ?>, <?php echo e($order->district); ?></div></div>
            <div style="text-align:right"><div class="small muted">Payment</div><div><?php echo e($order->paymentMethodName()); ?></div><?php if($order->transaction_id): ?><div class="small">Trx: <?php echo e($order->transaction_id); ?></div><?php endif; ?> <?php if($order->tracking_no): ?><div class="small">Courier: <?php echo e($order->courier); ?> <?php echo e($order->tracking_no); ?></div><?php endif; ?></div>
        </div>
        <table>
            <thead><tr><th>#</th><th>Book</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Total</th></tr></thead>
            <tbody>
            <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><td><?php echo e($i + 1); ?></td><td><?php echo e($it->title); ?></td><td class="num"><?php echo e(money($it->price)); ?></td><td class="num"><?php echo e($it->quantity); ?></td><td class="num"><?php echo e(money($it->total)); ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
            <tfoot>
                <tr><td colspan="4" class="num">Subtotal</td><td class="num"><?php echo e(money($order->subtotal)); ?></td></tr>
                <tr><td colspan="4" class="num">Delivery (<?php echo e(\App\Models\Order::ZONES[$order->delivery_zone] ?? ''); ?>)</td><td class="num"><?php echo e(money($order->delivery_charge)); ?></td></tr>
                <?php if((float) $order->discount > 0): ?><tr><td colspan="4" class="num">Discount</td><td class="num">-<?php echo e(money($order->discount)); ?></td></tr><?php endif; ?>
                <tr><td colspan="4" class="num"><strong>Grand total</strong></td><td class="num"><strong><?php echo e(money($order->total)); ?></strong></td></tr>
                <tr><td colspan="5" class="small"><strong>In words:</strong> <?php echo e(\App\Support\TakaWords::convert($order->total)); ?></td></tr>
            </tfoot>
        </table>
        <p class="small muted mt-3 mb-0">Thank you for choosing <?php echo e(setting('site_name', 'Smart Vision Academy')); ?>. For help, call <?php echo e(setting('phone')); ?>.</p>
    </div>
</div>
<script src="<?php echo e(asset('assets/site/site.js')); ?>?v=<?php echo e(filemtime(public_path('assets/site/site.js'))); ?>"></script>
</body>
</html>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\shop\invoice.blade.php ENDPATH**/ ?>