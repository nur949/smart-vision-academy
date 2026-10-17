<?php $__env->startSection('title', __('Checkout')); ?>
<?php $__env->startPush('robots'); ?><meta name="robots" content="noindex"><?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Cart' => route('cart'), 'Checkout' => null], 'title' => 'Checkout', 'text' => 'Delivery to your door anywhere in Bangladesh.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body">
    <div class="container cart-layout">
        <form method="POST" action="<?php echo e(route('checkout.place')); ?>" enctype="multipart/form-data" class="form-card" id="checkout-form">
            <?php echo csrf_field(); ?>
            <?php echo $__env->make('site.partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php if(auth()->guard()->guest()): ?><div class="alert alert-info"><?php echo e(__('Have an account?')); ?> <a href="<?php echo e(route('login')); ?>"><?php echo e(__('Log in')); ?></a> <?php echo e(__('to keep this order in your history. Or continue as a guest.')); ?></div><?php endif; ?>

            <h2 style="font-size:1.25rem"><?php echo e(__('Delivery details')); ?></h2>
            <div class="form-row">
                <div class="field"><label for="name"><?php echo e(__('Full name')); ?> <span class="req">*</span></label><input class="input" id="name" name="name" value="<?php echo e(old('name', $user?->name)); ?>" required autocomplete="name"></div>
                <div class="field"><label for="phone"><?php echo e(__('Mobile number')); ?> <span class="req">*</span></label><input class="input" id="phone" name="phone" value="<?php echo e(old('phone', $user?->phone)); ?>" required inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX"><div class="hint"><?php echo e(__('You will need this with your Order ID to track the order.')); ?></div></div>
            </div>
            <div class="form-row">
                <div class="field"><label for="email"><?php echo e(__('Email (for the invoice)')); ?></label><input type="email" class="input" id="email" name="email" value="<?php echo e(old('email', $user?->email)); ?>" autocomplete="email"></div>
                <div class="field">
                    <label for="district"><?php echo e(__('District')); ?> <span class="req">*</span></label>
                    <select class="select" id="district" name="district" required><option value=""><?php echo e(__('Choose district')); ?></option><?php $__currentLoopData = \App\Models\Taxonomy::DISTRICTS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if(old('district', $user?->district) === $d): echo 'selected'; endif; ?>><?php echo e($d); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                </div>
            </div>
            <div class="field"><label for="address"><?php echo e(__('Full address')); ?> <span class="req">*</span></label><textarea class="textarea" id="address" name="address" required rows="2" style="min-height:80px" placeholder="<?php echo e(__('House, road, area, thana')); ?>"><?php echo e(old('address', $user?->address)); ?></textarea></div>

            <div class="field">
                <span class="label-text"><?php echo e(__('Delivery area')); ?></span>
                <div class="zone-opts pay-options">
                    <?php $__currentLoopData = \App\Models\Order::ZONES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="pay-opt">
                            <input type="radio" name="delivery_zone" id="zone_<?php echo e($k); ?>" value="<?php echo e($k); ?>" <?php if(old('delivery_zone', $zone) === $k): echo 'checked'; endif; ?> data-zone-switch="<?php echo e(route('checkout', ['zone' => $k])); ?>">
                            <label for="zone_<?php echo e($k); ?>"><strong><?php echo e(__($l)); ?></strong><span><?php echo e(money($k === 'outside' ? setting('delivery_outside', 130) : setting('delivery_inside', 70))); ?></span></label>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>

            <h2 style="font-size:1.25rem" class="mt-3"><?php echo e(__('Payment')); ?></h2>
            <?php echo $__env->make('site.partials.payment-fields', ['methods' => $methods, 'amount' => $summary['total'], 'allowCod' => $codAllowed && ($zone === 'inside' || (string) setting('cod_outside_dhaka', '1') === '1')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <div class="field mt-2"><label for="note"><?php echo e(__('Order note')); ?></label><textarea class="textarea" id="note" name="note" rows="2" style="min-height:70px" placeholder="<?php echo e(__('Delivery time, landmark')); ?>"><?php echo e(old('note')); ?></textarea></div>
            <?php if(setting('checkout_note')): ?><div class="alert alert-info small"><?php echo e(setting('checkout_note')); ?></div><?php endif; ?>
            <button class="btn btn-accent btn-lg btn-block"><?php echo e(__('Place order: :t', ['t' => money($summary['total'])])); ?> <?php echo icon('arrow-right'); ?></button>
        </form>

        <aside class="summary-card">
            <h3><?php echo e(__('Your order')); ?></h3>
            <?php $__currentLoopData = $summary['lines']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="sum-row"><span><?php echo e(\Illuminate\Support\Str::limit($l['book']->title, 34)); ?> × <?php echo e($l['qty']); ?></span><span><?php echo e(money($l['total'])); ?></span></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <div class="sum-row" style="border-top:1px solid var(--line);margin-top:.5rem;padding-top:.8rem"><span><?php echo e(__('Subtotal')); ?></span><span><?php echo e(money($summary['subtotal'])); ?></span></div>
            <div class="sum-row"><span><?php echo e(__('Delivery (:z)', ['z' => __(\App\Models\Order::ZONES[$zone])])); ?></span><span><?php echo e($summary['delivery'] > 0 ? money($summary['delivery']) : __('Free')); ?></span></div>
            <?php if($summary['discount'] > 0): ?><div class="sum-row" style="color:var(--green)"><span><?php echo e(__('Coupon :c', ['c' => $summary['coupon']->code])); ?></span><span>-<?php echo e(money($summary['discount'])); ?></span></div><?php endif; ?>
            <div class="sum-row total"><span><?php echo e(__('Grand total')); ?></span><span><?php echo e(money($summary['total'])); ?></span></div>
            <?php if(setting('free_delivery_over') && $summary['delivery'] > 0): ?><p class="small muted mt-1 mb-0"><?php echo e(__('Free delivery for orders over :m.', ['m' => money(setting('free_delivery_over'))])); ?></p><?php endif; ?>
        </aside>
    </div>
</section>
<?php $__env->startPush('scripts'); ?>
<script nonce="<?php echo e($cspNonce ?? ''); ?>">
var districtSel = document.getElementById('district');
if (districtSel) districtSel.addEventListener('change', function () {
    var want = districtSel.value === 'Dhaka' ? 'inside' : 'outside';
    var radio = document.getElementById('zone_' + want);
    if (districtSel.value && radio && !radio.checked) { radio.checked = true; radio.dispatchEvent(new Event('change')); }
});
document.querySelectorAll('[data-zone-switch]').forEach(function (r) {
    r.addEventListener('change', function () {
        var form = document.getElementById('checkout-form');
        var data = {};
        new FormData(form).forEach(function (v, k) { if (typeof v === 'string' && k !== '_token') data[k] = v; });
        try { sessionStorage.setItem('sva-checkout', JSON.stringify(data)); } catch (e) {}
        window.location = r.dataset.zoneSwitch;
    });
});
try {
    var saved = JSON.parse(sessionStorage.getItem('sva-checkout') || 'null');
    if (saved) {
        Object.keys(saved).forEach(function (k) {
            var el = document.querySelector('#checkout-form [name="' + k + '"]');
            if (el && el.type !== 'radio' && el.type !== 'file' && !el.value) el.value = saved[k];
        });
        sessionStorage.removeItem('sva-checkout');
    }
} catch (e) {}
</script>
<?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\shop\checkout.blade.php ENDPATH**/ ?>