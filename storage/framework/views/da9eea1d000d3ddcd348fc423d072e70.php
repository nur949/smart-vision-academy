<?php $__env->startSection('title', 'Order '.$order->order_no); ?>
<?php $__env->startSection('pretitle', 'Book orders'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.orders.index')); ?>" class="btn btn-outline-secondary"><?php echo icon('arrow-left'); ?> Orders</a>
    <a href="<?php echo e(route('admin.orders.invoice', $order)); ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary"><?php echo icon('printer'); ?> Invoice</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Items</h3>
                <div class="card-actions"><span class="badge <?php echo e(status_badge($order->status)); ?> fs-5"><?php echo e($order->statusLabel()); ?></span></div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Book</th><th class="text-end">Price</th><th class="text-end">Qty</th><th class="text-end">Total</th><th class="text-end">Stock now</th></tr></thead>
                    <tbody>
                    <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td class="d-flex align-items-center gap-2">
                                <?php if($it->book?->cover): ?><img src="<?php echo e(media($it->book->cover)); ?>" class="order-item-thumb" alt=""><?php endif; ?>
                                <div><?php echo e($it->title); ?><div class="small text-secondary"><?php echo e($it->book?->sku); ?></div></div>
                            </td>
                            <td class="text-end"><?php echo e(money($it->price)); ?></td>
                            <td class="text-end"><?php echo e($it->quantity); ?></td>
                            <td class="text-end"><?php echo e(money($it->total)); ?></td>
                            <td class="text-end"><span class="badge <?php echo e(($it->book?->stock ?? 0) <= 0 ? 'bg-red-lt' : 'bg-secondary-lt'); ?>"><?php echo e($it->book?->stock ?? '-'); ?></span></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3" class="text-end text-secondary">Subtotal</td><td class="text-end"><?php echo e(money($order->subtotal)); ?></td><td></td></tr>
                        <tr><td colspan="3" class="text-end text-secondary">Delivery (<?php echo e(\App\Models\Order::ZONES[$order->delivery_zone] ?? ''); ?>)</td><td class="text-end"><?php echo e(money($order->delivery_charge)); ?></td><td></td></tr>
                        <?php if((float) $order->discount > 0): ?><tr><td colspan="3" class="text-end text-secondary">Discount <?php echo e($order->coupon_code ? '('.$order->coupon_code.')' : ''); ?></td><td class="text-end">-<?php echo e(money($order->discount)); ?></td><td></td></tr><?php endif; ?>
                        <tr><td colspan="3" class="text-end fw-bold">Grand total</td><td class="text-end fw-bold"><?php echo e(money($order->total)); ?></td><td></td></tr>
                    </tfoot>
                </table>
            </div>
            <div class="card-body border-top small text-secondary">Stock <?php echo e($order->stock_deducted ? 'has been deducted for this order.' : 'is deducted when the order is confirmed.'); ?></div>
        </div>

        <div class="row row-cards">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Customer and delivery</h3></div>
                    <div class="card-body">
                        <div class="fw-semibold"><?php echo e($order->name); ?> <?php if($order->user): ?><a href="<?php echo e(route('admin.students.show', $order->user)); ?>" class="small">(account)</a><?php else: ?><span class="badge bg-secondary-lt">Guest</span><?php endif; ?></div>
                        <div><?php echo e($order->phone); ?></div>
                        <div class="text-secondary"><?php echo e($order->email); ?></div>
                        <div class="mt-2"><?php echo e($order->address); ?></div>
                        <div class="text-secondary"><?php echo e($order->district); ?></div>
                        <?php if($order->note): ?><div class="alert alert-info mt-3 mb-0 small">Customer note: <?php echo e($order->note); ?></div><?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Payment</h3></div>
                    <div class="card-body">
                        <dl class="dl-grid" style="grid-template-columns:120px 1fr">
                            <dt>Method</dt><dd><?php echo e($order->paymentMethodName()); ?></dd>
                            <dt>Status</dt><dd><span class="badge <?php echo e(status_badge($order->payment_status)); ?>"><?php echo e($order->paymentLabel()); ?></span></dd>
                            <?php if($order->sender_number): ?><dt>Sender</dt><dd class="font-monospace"><?php echo e($order->sender_number); ?></dd><?php endif; ?>
                            <?php if($order->transaction_id): ?><dt>Transaction</dt><dd class="font-monospace"><?php echo e($order->transaction_id); ?></dd><?php endif; ?>
                        </dl>
                        <?php if($order->payment_proof): ?>
                            <a href="<?php echo e(route('admin.file', ['path' => $order->payment_proof])); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary mt-2"><?php echo icon('eye'); ?> Payment proof</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <form method="POST" action="<?php echo e(route('admin.orders.update', $order)); ?>" class="card mb-3">
            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
            <div class="card-header"><h3 class="card-title">Process order</h3>
                <?php $waText = rawurlencode('Assalamu alaikum '.$order->name.', your order '.$order->order_no.' ('.money($order->total).') from '.setting('site_name').' is now: '.$order->statusLabel().'.'.($order->tracking_no ? ' Courier: '.$order->courier.', tracking '.$order->tracking_no.'.' : '').' Track: '.route('orders.track')); $waNo = '88'.ltrim($order->phone, '+88'); ?>
                <div class="card-actions btn-list"><a href="tel:<?php echo e($order->phone); ?>" class="btn btn-sm btn-outline-secondary" title="Call to confirm"><?php echo icon('phone'); ?> Call</a><a href="https://wa.me/<?php echo e($waNo); ?>?text=<?php echo e($waText); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success"><?php echo icon('whatsapp'); ?> WhatsApp</a></div>
            </div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Order status</label>
                    <select name="status" class="form-select"><?php $__currentLoopData = \App\Models\Order::STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if($order->status === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                </div>
                <div class="mb-3"><label class="form-label">Payment status</label>
                    <select name="payment_status" class="form-select"><?php $__currentLoopData = \App\Models\Order::PAYMENT_STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if($order->payment_status === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                </div>
                <div class="mb-3"><label class="form-label">Courier</label><input class="form-control" name="courier" value="<?php echo e($order->courier); ?>" list="courier-list" placeholder="Choose or type a courier"><datalist id="courier-list"><?php $__currentLoopData = array_keys(\App\Support\Couriers::LIST); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></datalist><?php if($t = \App\Support\Couriers::trackingUrl($order->courier, $order->tracking_no)): ?><div class="form-hint"><a href="<?php echo e($t); ?>" target="_blank" rel="noopener">Open courier tracking page</a></div><?php endif; ?></div>
                <div class="mb-3"><label class="form-label">Tracking number</label><input class="form-control" name="tracking_no" value="<?php echo e($order->tracking_no); ?>"></div>
                <div class="mb-3"><label class="form-label">Private note</label><textarea class="form-control" name="admin_note" rows="3"><?php echo e($order->admin_note); ?></textarea></div>
                <label class="form-check"><input type="checkbox" class="form-check-input" name="notify" value="1" checked><span class="form-check-label">Tell the customer about the status change</span></label>
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100 justify-content-center"><?php echo icon('check'); ?> Update order</button></div>
        </form>
        <div class="card">
            <div class="card-header"><h3 class="card-title">History</h3></div>
            <div class="card-body">
                <ul class="timeline-simple">
                    <?php $__currentLoopData = $history; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><div class="small fw-medium"><?php echo e($h->description); ?></div><div class="small text-secondary"><?php echo e($h->user?->name ?? 'System'); ?>, <?php echo e(dhaka_time($h->created_at)); ?></div></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <li><div class="small fw-medium">Order placed</div><div class="small text-secondary"><?php echo e(dhaka_time($order->created_at)); ?></div></li>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\orders\show.blade.php ENDPATH**/ ?>