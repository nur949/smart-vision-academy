<?php $__env->startSection('title', 'Enroll: '.$course->title); ?>
<?php $__env->startPush('robots'); ?><meta name="robots" content="noindex"><?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', [
    'crumbs' => ['Coaching' => route('courses.index'), $course->title => route('courses.show', $course->slug), 'Admission' => null],
    'kicker' => 'Admission form',
    'title' => $course->title,
    'text' => 'Fill in your details and payment information. Your classes open after we verify the payment.',
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body">
    <div class="container cart-layout">
        <form method="POST" action="<?php echo e(route('courses.enroll.submit', $course->slug)); ?>" enctype="multipart/form-data" class="form-card">
            <?php echo csrf_field(); ?>
            <?php echo $__env->make('site.partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php if(setting('enrollment_note')): ?><div class="alert alert-info"><?php echo nl2br(e(setting('enrollment_note'))); ?></div><?php endif; ?>

            <h2 style="font-size:1.25rem">1. Your details</h2>
            <div class="form-row">
                <div class="field"><label for="name">Full name <span class="req">*</span></label><input class="input" id="name" name="name" value="<?php echo e(old('name', $user->name)); ?>" required></div>
                <div class="field"><label for="phone">Mobile number <span class="req">*</span></label><input class="input" id="phone" name="phone" value="<?php echo e(old('phone', $user->phone)); ?>" required inputmode="tel" placeholder="01XXXXXXXXX"></div>
            </div>
            <div class="form-row">
                <div class="field"><label for="father_name">Father's or guardian's name</label><input class="input" id="father_name" name="father_name" value="<?php echo e(old('father_name')); ?>"></div>
                <div class="field"><label for="guardian_phone">Guardian mobile</label><input class="input" id="guardian_phone" name="guardian_phone" value="<?php echo e(old('guardian_phone')); ?>" inputmode="tel"></div>
            </div>

            <h2 style="font-size:1.25rem" class="mt-3">2. Academic information</h2>
            <div class="form-row">
                <div class="field"><label for="institution">Institution <span class="req">*</span></label><input class="input" id="institution" name="institution" value="<?php echo e(old('institution', $user->institution)); ?>" required placeholder="Nursing college or institute"></div>
                <div class="field"><label for="programme">Current programme</label><input class="input" id="programme" name="programme" value="<?php echo e(old('programme', $course->programme?->name)); ?>" placeholder="Diploma in Nursing Science and Midwifery"></div>
            </div>
            <div class="form-row">
                <div class="field"><label for="session">Session / year</label><input class="input" id="session" name="session" value="<?php echo e(old('session')); ?>" placeholder="2023-24 or 3rd year"></div>
                <div class="field">
                    <label for="district">District</label>
                    <select class="select" id="district" name="district"><option value="">Choose district</option><?php $__currentLoopData = \App\Models\Taxonomy::DISTRICTS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if(old('district', $user->district) === $d): echo 'selected'; endif; ?>><?php echo e($d); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                </div>
            </div>
            <div class="form-row">
                <div class="field"><label for="bnmc_reg_no">BNMC registration no. <?php if($course->needs_bnmc): ?><span class="req">*</span><?php endif; ?></label><input class="input" id="bnmc_reg_no" name="bnmc_reg_no" value="<?php echo e(old('bnmc_reg_no', $user->bnmc_reg_no)); ?>" <?php if($course->needs_bnmc): echo 'required'; endif; ?>></div>
                <div class="field"><label for="bnmc_reg_date">BNMC registration date</label><input type="date" class="input" id="bnmc_reg_date" name="bnmc_reg_date" value="<?php echo e(old('bnmc_reg_date')); ?>"></div>
            </div>
            <div class="field"><label for="address">Address</label><textarea class="textarea" id="address" name="address" rows="2" style="min-height:70px"><?php echo e(old('address', $user->address)); ?></textarea></div>
            <?php if($course->openBatches->isNotEmpty()): ?>
                <div class="field">
                    <label for="batch_id">Preferred batch</label>
                    <select class="select" id="batch_id" name="batch_id">
                        <option value="">Any batch</option>
                        <?php $__currentLoopData = $course->openBatches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($b->id); ?>" <?php if(old('batch_id') == $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?><?php echo e($b->schedule ? ' ('.$b->schedule.')' : ''); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <div class="hint">The admission team confirms your batch when they approve.</div>
                </div>
            <?php endif; ?>

            <?php if (! ($course->isFree())): ?>
                <h2 style="font-size:1.25rem" class="mt-3">3. Payment</h2>
                <?php if($methods->isEmpty()): ?>
                    <div class="alert alert-warn">Online payment details are not set up yet. Please call <?php echo e(setting('phone')); ?> to complete admission.</div>
                <?php else: ?>
                    <?php echo $__env->make('site.partials.payment-fields', ['methods' => $methods, 'amount' => $course->price(), 'withAmount' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?>
            <?php endif; ?>

            <div class="field mt-2"><label for="note">Anything we should know?</label><textarea class="textarea" id="note" name="note" rows="2" style="min-height:70px"><?php echo e(old('note')); ?></textarea></div>
            <label class="check mb-3"><input type="checkbox" name="agree" value="1" required <?php if(old('agree')): echo 'checked'; endif; ?>> <span>I confirm the information above is correct. I understand classes open after payment verification.</span></label>
            <button class="btn btn-accent btn-lg btn-block">Submit application <?php echo icon('arrow-right'); ?></button>
        </form>

        <aside class="summary-card">
            <h3>Course summary</h3>
            <div style="display:flex;gap:.8rem;align-items:center;margin-bottom:1rem">
                <span class="res-icon" style="background:var(--teal-soft);color:var(--teal)"><?php echo icon('graduation'); ?></span>
                <strong style="color:var(--ink);line-height:1.35"><?php echo e($course->title); ?></strong>
            </div>
            <div class="sum-row"><span>Course fee</span><span><?php echo e(money($course->fee)); ?></span></div>
            <?php if($course->hasDiscount()): ?><div class="sum-row"><span>Discount</span><span>-<?php echo e(money($course->fee - $course->price())); ?></span></div><?php endif; ?>
            <div class="sum-row total"><span>To pay</span><span><?php echo e(money($course->price())); ?></span></div>
            <ul class="include-list">
                <li><?php echo icon('check-circle'); ?> You get an Enrollment ID right away</li>
                <li><?php echo icon('check-circle'); ?> We verify the transaction, usually within a few hours</li>
                <li><?php echo icon('check-circle'); ?> You can fix payment details if we ask for a correction</li>
            </ul>
        </aside>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\courses\enroll.blade.php ENDPATH**/ ?>