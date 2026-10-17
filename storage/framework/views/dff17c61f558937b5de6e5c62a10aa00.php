<?php $__env->startSection('title', 'Enrollment '.$enrollment->enrollment_no); ?>
<?php $__env->startSection('pretitle', 'Enrollments'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.enrollments.index')); ?>" class="btn btn-outline-secondary"><?php echo icon('arrow-left'); ?> All enrollments</a>
    <a href="<?php echo e(route('admin.students.show', $enrollment->user_id)); ?>" class="btn btn-outline-secondary"><?php echo icon('user'); ?> Student profile</a>
<?php $__env->stopSection(); ?>

<?php $e = $enrollment; $ad = $e->admission ?? []; ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">Application</h3>
                <div class="card-actions"><span class="badge fs-5 <?php echo e(status_badge($e->isExpired() && $e->status === 'approved' ? 'expired' : $e->status)); ?>"><?php echo e($e->statusLabel()); ?></span></div>
            </div>
            <div class="card-body">
                <dl class="dl-grid">
                    <dt>Student</dt><dd><strong><?php echo e($e->user->name); ?></strong></dd>
                    <dt>Mobile</dt><dd><?php echo e($e->user->phone ?: '-'); ?></dd>
                    <dt>Email</dt><dd><?php echo e($e->user->email ?: '-'); ?></dd>
                    <dt>Course</dt><dd><?php echo e($e->course->title); ?> <?php if($e->course->code): ?><code><?php echo e($e->course->code); ?></code><?php endif; ?></dd>
                    <dt>Preferred batch</dt><dd><?php echo e($e->batch?->name ?? 'Not chosen'); ?></dd>
                    <?php $__currentLoopData = [
                        'father_name' => "Father's / guardian's name", 'institution' => 'Institution', 'programme' => 'Current programme',
                        'session' => 'Session / year', 'bnmc_reg_no' => 'BNMC registration no.', 'bnmc_reg_date' => 'BNMC registration date',
                        'address' => 'Address', 'district' => 'District', 'guardian_phone' => 'Guardian mobile', 'note' => 'Student note', 'source' => 'Source',
                    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if(! empty($ad[$k])): ?><dt><?php echo e($label); ?></dt><dd><?php echo e($ad[$k]); ?></dd><?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <dt>Applied</dt><dd><?php echo e(dhaka_time($e->created_at)); ?></dd>
                </dl>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Payment details submitted</h3></div>
            <div class="card-body">
                <dl class="dl-grid">
                    <dt>Course price</dt><dd><?php echo e(money($e->course->price())); ?></dd>
                    <dt>Amount paid</dt><dd><strong><?php echo e(money($e->amount)); ?></strong> <?php if((float) $e->amount < $e->course->price()): ?><span class="badge bg-yellow-lt ms-1">Less than price</span><?php endif; ?></dd>
                    <dt>Method</dt><dd><?php echo e(strtoupper((string) $e->payment_method) ?: '-'); ?></dd>
                    <dt>Sender number</dt><dd class="font-monospace"><?php echo e($e->sender_number ?: '-'); ?></dd>
                    <dt>Transaction ID</dt><dd class="font-monospace"><?php echo e($e->transaction_id ?: '-'); ?><?php if($e->transaction_id && \App\Support\TrxGuard::inUse($e->transaction_id, 'enrollments', $e->id)): ?><span class="badge bg-red text-white ms-1">Used on another record</span><?php endif; ?>
                        <?php if($duplicateTrx->isNotEmpty()): ?><div class="text-danger small mt-1"><?php echo icon('alert'); ?> Same transaction ID used on: <?php echo e($duplicateTrx->implode(', ')); ?></div><?php endif; ?>
                    </dd>
                    <dt>Paid at</dt><dd><?php echo e($e->paid_at ? dhaka_time($e->paid_at) : '-'); ?></dd>
                </dl>
                <?php if($e->payment_proof): ?>
                    <div class="mt-3">
                        <div class="form-label">Payment proof</div>
                        <?php if(preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $e->payment_proof)): ?>
                            <a href="<?php echo e(route('admin.file', ['path' => $e->payment_proof])); ?>" target="_blank" rel="noopener"><img src="<?php echo e(route('admin.file', ['path' => $e->payment_proof])); ?>" class="proof-img" alt="Payment proof"></a>
                        <?php else: ?>
                            <a href="<?php echo e(route('admin.file', ['path' => $e->payment_proof])); ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary"><?php echo icon('file-text'); ?> Open proof file</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if($others->isNotEmpty()): ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Other enrollments of this student</h3></div>
                <div class="list-group list-group-flush">
                    <?php $__currentLoopData = $others; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route('admin.enrollments.show', $o)); ?>" class="list-group-item list-group-item-action d-flex justify-content-between">
                            <span><code><?php echo e($o->enrollment_no); ?></code> <?php echo e($o->course?->title); ?></span>
                            <span class="badge <?php echo e(status_badge($o->status)); ?>"><?php echo e($o->statusLabel()); ?></span>
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <?php if(in_array($e->status, ['pending', 'correction', 'rejected'])): ?>
            <form method="POST" action="<?php echo e(route('admin.enrollments.action', $e)); ?>" class="card mb-3 border-teal">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="approve">
                <div class="card-header"><h3 class="card-title"><?php echo icon('check-circle'); ?> Approve and open LMS access</h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Assign batch</label>
                        <select name="batch_id" class="form-select">
                            <option value="">No batch</option>
                            <?php $__currentLoopData = $e->course->batches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($b->id); ?>" <?php if($e->batch_id == $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?> <?php if($b->start_date): ?> (starts <?php echo e(dhaka_date($b->start_date)); ?>) <?php endif; ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label">Access from</label><input type="date" name="access_starts_at" class="form-control" value="<?php echo e(now()->toDateString()); ?>"></div>
                        <div class="col-6 mb-3"><label class="form-label">Access until</label><input type="date" name="access_ends_at" class="form-control" value="<?php echo e($e->course->access_days ? now()->addDays($e->course->access_days)->toDateString() : ''); ?>"></div>
                    </div>
                    <div class="form-hint mb-3">Leave "until" empty to use the course access duration or the batch end date.</div>
                    <textarea name="note" class="form-control mb-3" rows="2" placeholder="Remark for the record (optional)"></textarea>
                    <button class="btn btn-primary w-100 justify-content-center">Approve enrollment</button>
                </div>
            </form>

            <form method="POST" action="<?php echo e(route('admin.enrollments.action', $e)); ?>" class="card mb-3">
                <?php echo csrf_field(); ?>
                <div class="card-body">
                    <div class="form-section-title">Cannot verify the payment?</div>
                    <textarea name="note" class="form-control mb-2" rows="2" placeholder="Tell the student what to fix, for example: transaction ID not found" required></textarea>
                    <div class="d-flex gap-2">
                        <button name="action" value="correction" class="btn btn-outline-warning flex-fill justify-content-center">Request correction</button>
                        <button name="action" value="reject" class="btn btn-outline-danger flex-fill justify-content-center">Reject</button>
                    </div>
                </div>
            </form>
        <?php endif; ?>

        <?php if(in_array($e->status, ['approved', 'completed', 'expired'])): ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Access</h3></div>
                <div class="card-body">
                    <dl class="dl-grid mb-3">
                        <dt>Verified by</dt><dd><?php echo e($e->verifier?->name ?? '-'); ?> <?php echo e($e->verified_at ? '('.dhaka_time($e->verified_at).')' : ''); ?></dd>
                        <dt>Access from</dt><dd><?php echo e(dhaka_date($e->access_starts_at) ?: '-'); ?></dd>
                        <dt>Access until</dt><dd><?php echo e($e->access_ends_at ? dhaka_date($e->access_ends_at) : 'No expiry'); ?></dd>
                        <dt>Progress</dt><dd><?php echo e($e->progress()); ?>%</dd>
                    </dl>
                    <form method="POST" action="<?php echo e(route('admin.enrollments.action', $e)); ?>">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="access">
                        <label class="form-label">Batch</label>
                        <select name="batch_id" class="form-select mb-2">
                            <option value="">No batch</option>
                            <?php $__currentLoopData = $e->course->batches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($b->id); ?>" <?php if($e->batch_id == $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <label class="form-label">Access until</label>
                        <input type="date" name="access_ends_at" class="form-control mb-2" value="<?php echo e(optional($e->access_ends_at)->toDateString()); ?>">
                        <button class="btn btn-outline-primary w-100 justify-content-center">Update batch / extend access</button>
                    </form>
                    <form method="POST" action="<?php echo e(route('admin.enrollments.action', $e)); ?>" class="d-flex gap-2 mt-3">
                        <?php echo csrf_field(); ?>
                        <?php if($e->status === 'approved'): ?>
                            <button name="action" value="complete" class="btn btn-outline-success flex-fill justify-content-center">Mark completed</button>
                            <button name="action" value="expire" class="btn btn-outline-danger flex-fill justify-content-center">Close access now</button>
                        <?php else: ?>
                            <button name="action" value="approve" class="btn btn-outline-primary flex-fill justify-content-center">Re-open access</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?php echo e(route('admin.enrollments.action', $e)); ?>" class="card mb-3">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="note">
            <div class="card-body">
                <div class="form-section-title">Private note</div>
                <textarea name="note" class="form-control mb-2" rows="3"><?php echo e($e->admin_note); ?></textarea>
                <button class="btn btn-sm btn-outline-secondary">Save note</button>
            </div>
        </form>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Verification history</h3></div>
            <div class="card-body">
                <ul class="timeline-simple">
                    <?php $__empty_1 = true; $__currentLoopData = $history; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <li><div class="small fw-medium"><?php echo e($h->description); ?></div><div class="small text-secondary"><?php echo e($h->user?->name ?? 'System'); ?>, <?php echo e(dhaka_time($h->created_at)); ?></div></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <li><div class="small text-secondary">No actions yet.</div></li>
                    <?php endif; ?>
                    <li><div class="small fw-medium">Application submitted</div><div class="small text-secondary"><?php echo e(dhaka_time($e->created_at)); ?></div></li>
                </ul>
                <?php if($e->remarks): ?><div class="alert alert-info mt-2 mb-0 small">Last remark to student: <?php echo e($e->remarks); ?></div><?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/admin/enrollments/show.blade.php ENDPATH**/ ?>