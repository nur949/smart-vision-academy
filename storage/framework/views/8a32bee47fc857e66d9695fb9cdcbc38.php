<?php $__env->startSection('title', $student->name); ?>
<?php $__env->startSection('pretitle', 'Student profile'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.students.index')); ?>" class="btn btn-outline-secondary"><?php echo icon('arrow-left'); ?> Students</a>
    <a href="<?php echo e(route('admin.students.edit', $student)); ?>" class="btn btn-outline-primary"><?php echo icon('edit'); ?> Edit</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body text-center">
                <span class="avatar avatar-xl mb-3 bg-teal-lt" <?php if($student->avatar): ?> style="background-image:url(<?php echo e(media($student->avatar)); ?>)" <?php endif; ?>><?php if (! ($student->avatar)): ?><?php echo e(initials($student->name)); ?><?php endif; ?></span>
                <h3 class="mb-0"><?php echo e($student->name); ?></h3>
                <div class="text-secondary"><?php echo e($student->institution); ?></div>
                <span class="badge mt-2 <?php echo e(status_badge($student->status)); ?>"><?php echo e($student->status); ?></span>
            </div>
            <div class="card-body border-top">
                <dl class="dl-grid" style="grid-template-columns:110px 1fr">
                    <dt>Mobile</dt><dd><?php echo e($student->phone); ?></dd>
                    <dt>Email</dt><dd><?php echo e($student->email ?: '-'); ?></dd>
                    <dt>BNMC reg.</dt><dd><?php echo e($student->bnmc_reg_no ?: '-'); ?></dd>
                    <dt>District</dt><dd><?php echo e($student->district ?: '-'); ?></dd>
                    <dt>Address</dt><dd><?php echo e($student->address ?: '-'); ?></dd>
                    <dt>Joined</dt><dd><?php echo e(dhaka_time($student->created_at)); ?></dd>
                    <dt>Last login</dt><dd><?php echo e($student->last_login_at ? dhaka_time($student->last_login_at) : '-'); ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Enrollments</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>ID</th><th>Course</th><th>Batch</th><th>Status</th><th>Progress</th><th>Access until</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $student->enrollments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><a href="<?php echo e(route('admin.enrollments.show', $e)); ?>"><code><?php echo e($e->enrollment_no); ?></code></a></td>
                            <td class="small"><?php echo e($e->course?->title); ?></td>
                            <td class="small text-secondary"><?php echo e($e->batch?->name ?? '-'); ?></td>
                            <td><span class="badge <?php echo e(status_badge($e->status)); ?>"><?php echo e($e->statusLabel()); ?></span></td>
                            <td style="min-width:110px"><?php if($e->status === 'approved'): ?><div class="bar"><span style="width:<?php echo e($e->progress()); ?>%"></span></div><span class="small text-secondary"><?php echo e($e->progress()); ?>%</span><?php else: ?> - <?php endif; ?></td>
                            <td class="small text-secondary"><?php echo e($e->access_ends_at ? dhaka_date($e->access_ends_at) : '-'); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="6" class="text-secondary text-center py-4">No enrollments.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Exam attempts</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Exam</th><th>Marks</th><th>Merit</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $student->attempts->sortByDesc('id')->take(15); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="small"><a href="<?php echo e(route('admin.attempts.show', $a)); ?>"><?php echo e($a->exam?->title); ?></a></td>
                            <td><?php echo e((float) $a->final_marks); ?> / <?php echo e((float) $a->total_marks); ?></td>
                            <td><?php echo e($a->merit_position ?? '-'); ?></td>
                            <td><span class="badge <?php echo e(status_badge($a->status)); ?>"><?php echo e(\App\Models\ExamAttempt::STATUSES[$a->status] ?? $a->status); ?></span></td>
                            <td class="small text-secondary"><?php echo e(dhaka_time($a->created_at)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5" class="text-secondary text-center py-4">No exams taken.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Book orders</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Order</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $student->orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><a href="<?php echo e(route('admin.orders.show', $o)); ?>"><code><?php echo e($o->order_no); ?></code></a></td>
                            <td><?php echo e(money($o->total)); ?></td>
                            <td><span class="badge <?php echo e(status_badge($o->payment_status)); ?>"><?php echo e($o->paymentLabel()); ?></span></td>
                            <td><span class="badge <?php echo e(status_badge($o->status)); ?>"><?php echo e($o->statusLabel()); ?></span></td>
                            <td class="small text-secondary"><?php echo e(dhaka_time($o->created_at)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5" class="text-secondary text-center py-4">No orders.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/admin/students/show.blade.php ENDPATH**/ ?>