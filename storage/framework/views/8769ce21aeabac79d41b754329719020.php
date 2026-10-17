
<form method="POST" action="<?php echo e(route('inquiry')); ?>" class="form-card" x-data="ajaxForm" @submit.prevent="submit">
    <?php echo csrf_field(); ?>
    <div class="alert alert-success" x-show="done" x-text="message" x-cloak></div>
    <div class="alert alert-error" x-show="hasError" x-text="errorText" x-cloak></div>
    <?php echo $__env->make('site.partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    <?php if(! empty($heading)): ?><h2 style="font-size:1.3rem"><?php echo e($heading); ?></h2><?php endif; ?>
    <?php if(! empty($department)): ?>
        <input type="hidden" name="department" value="<?php echo e($department); ?>">
    <?php else: ?>
        <div class="field">
            <label for="department">I want to talk about</label>
            <select class="select" id="department" name="department"><?php $__currentLoopData = \App\Models\Taxonomy::DEPARTMENTS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(old('department', request('dept')) === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
        </div>
    <?php endif; ?>
    <div class="form-row">
        <div class="field"><label for="iq_name">Name <span class="req">*</span></label><input class="input" id="iq_name" name="name" value="<?php echo e(old('name', auth()->user()?->name)); ?>" required></div>
        <div class="field"><label for="iq_phone">Mobile <span class="req">*</span></label><input class="input" id="iq_phone" name="phone" value="<?php echo e(old('phone', auth()->user()?->phone)); ?>" required inputmode="tel"></div>
    </div>
    <div class="field"><label for="iq_email">Email</label><input type="email" class="input" id="iq_email" name="email" value="<?php echo e(old('email', auth()->user()?->email)); ?>"></div>
    <div class="field"><label for="iq_subject">Subject</label><input class="input" id="iq_subject" name="subject" value="<?php echo e(old('subject', $subject ?? '')); ?>"></div>
    <div class="field"><label for="iq_message">Message <span class="req">*</span></label><textarea class="textarea" id="iq_message" name="message" required><?php echo e(old('message')); ?></textarea></div>
    <button class="btn btn-primary btn-lg" :disabled="busy"><?php echo icon('send'); ?> Send message</button>
</form>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\pages\inquiry-form.blade.php ENDPATH**/ ?>