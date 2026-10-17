<?php $__env->startSection('title', 'Payment verification'); ?>
<?php $__env->startSection('pretitle', 'Operations'); ?>

<?php $__env->startSection('content'); ?>
<?php $dupTrx = \App\Support\TrxGuard::duplicates($enrollments->pluck('transaction_id')->merge($orders->pluck('transaction_id'))->merge($trainings->pluck('transaction_id'))); ?>
<div class="alert alert-info">Manual payments never open access on their own. Check each transaction in the bKash, Nagad, Rocket or bank statement, then approve.</div>
<?php if($dupTrx): ?><div class="alert alert-danger"><?php echo icon('alert'); ?> <?php echo e(count($dupTrx)); ?> transaction ID(s) below are used on more than one record. Check them before approving.</div><?php endif; ?>
<div class="filter-chips mb-3">
    <a href="?tab=courses" class="btn <?php echo e($tab === 'courses' ? 'active' : ''); ?>">Course admissions <span class="opacity-75"><?php echo e($enrollments->count()); ?></span></a>
    <?php if(auth()->user()->hasPermission('orders')): ?><a href="?tab=orders" class="btn <?php echo e($tab === 'orders' ? 'active' : ''); ?>">Book orders <span class="opacity-75"><?php echo e($orders->count()); ?></span></a><?php endif; ?>
    <?php if(auth()->user()->hasPermission('career')): ?><a href="?tab=training" class="btn <?php echo e($tab === 'training' ? 'active' : ''); ?>">Training <span class="opacity-75"><?php echo e($trainings->count()); ?></span></a><?php endif; ?>
    <a href="?tab=verified" class="btn <?php echo e($tab === 'verified' ? 'active' : ''); ?>">Recently verified</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <?php if($tab === 'courses'): ?>
                <thead><tr><th>Enrollment</th><th>Student</th><th>Course</th><th>Amount</th><th>Method / sender</th><th>Transaction ID</th><th>Waiting</th><th></th></tr></thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $enrollments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><code><?php echo e($e->enrollment_no); ?></code> <?php if($e->status === 'correction'): ?><span class="badge bg-blue-lt">Correction asked</span><?php endif; ?></td>
                        <td><?php echo e($e->user?->name); ?><div class="small text-secondary"><?php echo e($e->user?->phone); ?></div></td>
                        <td class="small"><?php echo e(\Illuminate\Support\Str::limit($e->course?->title, 40)); ?></td>
                        <td><?php echo e(money($e->amount)); ?></td>
                        <td class="small"><?php echo e(strtoupper((string) $e->payment_method)); ?><div class="font-monospace text-secondary"><?php echo e($e->sender_number); ?></div></td>
                        <td class="font-monospace small"><?php echo e($e->transaction_id ?: '-'); ?><?php if($e->transaction_id && isset($dupTrx[strtoupper($e->transaction_id)])): ?><span class="badge bg-red text-white ms-1" title="This transaction ID is used on <?php echo e($dupTrx[strtoupper($e->transaction_id)]); ?> records">Duplicate</span><?php endif; ?></td>
                        <td class="small text-secondary"><?php echo e($e->created_at->diffForHumans()); ?></td>
                        <td><a href="<?php echo e(route('admin.enrollments.show', $e)); ?>" class="btn btn-sm btn-primary">Verify</a></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="8" class="text-center text-secondary py-5">No course payments waiting.</td></tr>
                <?php endif; ?>
                </tbody>
            <?php elseif($tab === 'orders'): ?>
                <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Method / sender</th><th>Transaction ID</th><th>Proof</th><th></th></tr></thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><a href="<?php echo e(route('admin.orders.show', $o)); ?>"><code><?php echo e($o->order_no); ?></code></a></td>
                        <td><?php echo e($o->name); ?><div class="small text-secondary"><?php echo e($o->phone); ?></div></td>
                        <td><?php echo e(money($o->total)); ?></td>
                        <td class="small"><?php echo e($o->paymentMethodName()); ?><div class="font-monospace text-secondary"><?php echo e($o->sender_number); ?></div></td>
                        <td class="font-monospace small"><?php echo e($o->transaction_id ?: '-'); ?><?php if($o->transaction_id && isset($dupTrx[strtoupper($o->transaction_id)])): ?><span class="badge bg-red text-white ms-1" title="This transaction ID is used on <?php echo e($dupTrx[strtoupper($o->transaction_id)]); ?> records">Duplicate</span><?php endif; ?></td>
                        <td><?php if($o->payment_proof): ?><a href="<?php echo e(route('admin.file', ['path' => $o->payment_proof])); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon"><?php echo icon('eye'); ?></a><?php endif; ?></td>
                        <td>
                            <form method="POST" action="<?php echo e(route('admin.payments.order', $o)); ?>" class="btn-list flex-nowrap"><?php echo csrf_field(); ?>
                                <button name="result" value="verified" class="btn btn-sm btn-outline-success">Verified</button>
                                <button name="result" value="failed" class="btn btn-sm btn-outline-danger">Not found</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="7" class="text-center text-secondary py-5">No order payments waiting.</td></tr>
                <?php endif; ?>
                </tbody>
            <?php elseif($tab === 'training'): ?>
                <thead><tr><th>Registration</th><th>Participant</th><th>Training</th><th>Amount</th><th>Transaction ID</th><th></th></tr></thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $trainings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><a href="<?php echo e(route('admin.resource.edit', ['training-registrations', $r->id])); ?>"><code><?php echo e($r->registration_no); ?></code></a></td>
                        <td><?php echo e($r->name); ?><div class="small text-secondary"><?php echo e($r->phone); ?></div></td>
                        <td class="small"><?php echo e($r->training?->title); ?></td>
                        <td><?php echo e(money($r->amount)); ?></td>
                        <td class="font-monospace small"><?php echo e($r->transaction_id ?: '-'); ?><?php if($r->transaction_id && isset($dupTrx[strtoupper($r->transaction_id)])): ?><span class="badge bg-red text-white ms-1" title="This transaction ID is used on <?php echo e($dupTrx[strtoupper($r->transaction_id)]); ?> records">Duplicate</span><?php endif; ?><div class="text-secondary"><?php echo e(strtoupper((string) $r->payment_method)); ?> <?php echo e($r->sender_number); ?></div></td>
                        <td>
                            <form method="POST" action="<?php echo e(route('admin.payments.training', $r)); ?>" class="btn-list flex-nowrap"><?php echo csrf_field(); ?>
                                <button name="result" value="approved" class="btn btn-sm btn-outline-success">Approve</button>
                                <button name="result" value="rejected" class="btn btn-sm btn-outline-danger">Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" class="text-center text-secondary py-5">No training payments waiting.</td></tr>
                <?php endif; ?>
                </tbody>
            <?php else: ?>
                <thead><tr><th>Type</th><th>Reference</th><th>Name</th><th>Amount</th><th>Transaction ID</th><th>Verified</th></tr></thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $verified; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><span class="badge bg-secondary-lt"><?php echo e($v['type']); ?></span></td>
                        <td><a href="<?php echo e($v['url']); ?>"><code><?php echo e($v['ref']); ?></code></a></td>
                        <td><?php echo e($v['who']); ?></td>
                        <td><?php echo e(money($v['amount'])); ?></td>
                        <td class="font-monospace small"><?php echo e($v['trx']); ?></td>
                        <td class="small text-secondary"><?php echo e(dhaka_time($v['at'])); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" class="text-center text-secondary py-5">Nothing verified yet.</td></tr>
                <?php endif; ?>
                </tbody>
            <?php endif; ?>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\payments.blade.php ENDPATH**/ ?>