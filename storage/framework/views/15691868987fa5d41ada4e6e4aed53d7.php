<?php $__env->startSection('title', $training->meta_title ?: $training->title); ?>
<?php $__env->startSection('description', $training->meta_description ?: $training->excerpt); ?>
<?php $__env->startSection('og_image', media($training->image) ?? ''); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Training' => route('trainings.index'), $training->title => null], 'kicker' => 'Professional training', 'title' => $training->title, 'text' => $training->excerpt], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body">
    <div class="container cart-layout">
        <div>
            <div class="fact-grid content-block">
                <div class="fact"><small>Starts</small><strong><?php echo e($training->starts_at ? dhaka_time($training->starts_at) : 'To be announced'); ?></strong></div>
                <div class="fact"><small>Schedule</small><strong><?php echo e($training->schedule ?: '-'); ?></strong></div>
                <div class="fact"><small><?php echo e($training->mode === 'online' ? 'Platform' : 'Venue'); ?></small><strong><?php echo e($training->mode === 'online' ? ($training->platform ?: 'Online') : ($training->venue ?: '-')); ?></strong></div>
                <div class="fact"><small>Fee</small><strong><?php echo e((float) $training->fee > 0 ? money($training->fee) : 'Free'); ?></strong></div>
                <div class="fact"><small>Seats left</small><strong><?php echo e($training->seatsLeft() ?? 'Open'); ?></strong></div>
                <div class="fact"><small>Register by</small><strong><?php echo e($training->registration_deadline ? dhaka_date($training->registration_deadline) : 'Until full'); ?></strong></div>
            </div>
            <?php if($training->image): ?><img src="<?php echo e(media($training->image)); ?>" alt="<?php echo e($training->title); ?>" style="border-radius:22px" class="mb-3"><?php endif; ?>
            <?php if($training->outcomes): ?><div class="content-block"><h2>What you will learn</h2><ul class="include-list"><?php $__currentLoopData = $training->outcomes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo icon('check-circle'); ?> <?php echo e($o); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div><?php endif; ?>
            <?php if($training->description): ?><div class="content-block"><h2>Details</h2><div class="prose"><?php echo $training->description; ?></div></div><?php endif; ?>
            <?php if($training->trainer): ?>
                <div class="content-block">
                    <h2>Trainer</h2>
                    <div class="instructor-card">
                        <span class="pic"><?php if($training->trainer_photo): ?><img src="<?php echo e(media($training->trainer_photo)); ?>" alt="<?php echo e($training->trainer); ?>"><?php else: ?><?php echo e(initials($training->trainer)); ?><?php endif; ?></span>
                        <div><strong style="color:var(--ink)"><?php echo e($training->trainer); ?></strong><p class="small muted mb-0 mt-1"><?php echo e($training->trainer_bio); ?></p></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <aside>
            <?php if($mine): ?>
                <div class="summary-card mb-3"><h3>You are registered</h3><p class="mb-0">Registration <strong><?php echo e($mine->registration_no); ?></strong> · <?php echo e(\App\Models\TrainingRegistration::STATUSES[$mine->status] ?? $mine->status); ?></p></div>
            <?php endif; ?>
            <?php if($training->resource_file): ?>
                <div class="summary-card mb-3">
                    <h3><?php echo icon('download'); ?> Training resources</h3>
                    <?php if($mine && in_array($mine->status, ['approved', 'attended'], true)): ?>
                        <a href="<?php echo e(route('trainings.resources', $training->slug)); ?>" class="btn btn-primary btn-block">Download resources</a>
                    <?php else: ?>
                        <p class="small muted">For confirmed participants. Enter your registration number and mobile.</p>
                        <form method="GET" action="<?php echo e(route('trainings.resources', $training->slug)); ?>">
                            <div class="field"><input class="input" name="reg" placeholder="SVA-TR-26-00001" required style="text-transform:uppercase"></div>
                            <div class="field"><input class="input" name="phone" placeholder="01XXXXXXXXX" required inputmode="tel"></div>
                            <button class="btn btn-outline btn-block">Download</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if($training->isOpen()): ?>
                <form method="POST" action="<?php echo e(route('trainings.register', $training->slug)); ?>" enctype="multipart/form-data" class="form-card">
                    <?php echo csrf_field(); ?>
                    <h2 style="font-size:1.25rem">Register</h2>
                    <?php echo $__env->make('site.partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <div class="field"><label for="t_name">Full name <span class="req">*</span></label><input class="input" id="t_name" name="name" value="<?php echo e(old('name', auth()->user()?->name)); ?>" required></div>
                    <div class="field"><label for="t_phone">Mobile <span class="req">*</span></label><input class="input" id="t_phone" name="phone" value="<?php echo e(old('phone', auth()->user()?->phone)); ?>" required inputmode="tel"></div>
                    <div class="field"><label for="t_email">Email</label><input type="email" class="input" id="t_email" name="email" value="<?php echo e(old('email', auth()->user()?->email)); ?>"></div>
                    <div class="field"><label for="t_org">Organization</label><input class="input" id="t_org" name="organization" value="<?php echo e(old('organization', auth()->user()?->institution)); ?>"></div>
                    <div class="field"><label for="t_des">Designation</label><input class="input" id="t_des" name="designation" value="<?php echo e(old('designation')); ?>"></div>
                    <?php if((float) $training->fee > 0 && $methods->isNotEmpty()): ?>
                        <span class="label-text">Payment of <?php echo e(money($training->fee)); ?></span>
                        <?php echo $__env->make('site.partials.payment-fields', ['methods' => $methods, 'amount' => $training->fee], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php endif; ?>
                    <div class="field"><label for="t_note">Note</label><textarea class="textarea" id="t_note" name="note" rows="2" style="min-height:60px"><?php echo e(old('note')); ?></textarea></div>
                    <button class="btn btn-accent btn-block btn-lg">Submit registration</button>
                </form>
            <?php else: ?>
                <div class="summary-card"><h3>Registration closed</h3><p class="muted small mb-0">This programme is full or the deadline has passed.</p></div>
            <?php endif; ?>
        </aside>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\training\show.blade.php ENDPATH**/ ?>