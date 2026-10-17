<?php $__env->startSection('title', __('My profile')); ?>

<?php $__env->startSection('dash'); ?>
<div class="dash-head"><h1><?php echo e(__('My profile')); ?></h1></div>
<form method="POST" action="<?php echo e(route('student.profile.update')); ?>" enctype="multipart/form-data" class="panel">
    <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
    <?php echo $__env->make('site.partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="form-row">
        <div class="field"><label for="name"><?php echo e(__('Full name')); ?></label><input class="input" id="name" name="name" value="<?php echo e(old('name', $user->name)); ?>" required></div>
        <div class="field"><label><?php echo e(__('Mobile (login)')); ?></label><input class="input" value="<?php echo e($user->phone); ?>" disabled><div class="hint"><?php echo e(__('To change your mobile number, contact support.')); ?></div></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="email"><?php echo e(__('Email')); ?></label><input type="email" class="input" id="email" name="email" value="<?php echo e(old('email', $user->email)); ?>"></div>
        <div class="field"><label for="gender"><?php echo e(__('Gender')); ?></label><select class="select" id="gender" name="gender"><option value=""><?php echo e(__('Prefer not to say')); ?></option><?php $__currentLoopData = ['female' => __('Female'), 'male' => __('Male'), 'other' => __('Other')]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(old('gender', $user->gender) === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="date_of_birth"><?php echo e(__('Date of birth')); ?></label><input type="date" class="input" id="date_of_birth" name="date_of_birth" value="<?php echo e(old('date_of_birth', optional($user->date_of_birth)->toDateString())); ?>"></div>
        <div class="field"><label for="district"><?php echo e(__('District')); ?></label><select class="select" id="district" name="district"><option value=""><?php echo e(__('Choose')); ?></option><?php $__currentLoopData = \App\Models\Taxonomy::DISTRICTS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if(old('district', $user->district) === $d): echo 'selected'; endif; ?>><?php echo e($d); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="institution"><?php echo e(__('Institution')); ?></label><input class="input" id="institution" name="institution" value="<?php echo e(old('institution', $user->institution)); ?>"></div>
        <div class="field"><label for="bnmc_reg_no"><?php echo e(__('BNMC registration no.')); ?></label><input class="input" id="bnmc_reg_no" name="bnmc_reg_no" value="<?php echo e(old('bnmc_reg_no', $user->bnmc_reg_no)); ?>"></div>
    </div>
    <div class="field"><label for="address"><?php echo e(__('Address')); ?></label><textarea class="textarea" id="address" name="address" rows="2" style="min-height:70px"><?php echo e(old('address', $user->address)); ?></textarea></div>
    <div class="field"><label for="avatar"><?php echo e(__('Photo')); ?></label><input type="file" class="input" id="avatar" name="avatar" accept="image/*"></div>
    <h2 style="font-size:1.1rem" class="mt-3"><?php echo e(__('Change password')); ?></h2>
    <div class="form-row-3">
        <div class="field"><label for="current_password"><?php echo e(__('Current password')); ?></label><input type="password" class="input" id="current_password" name="current_password" autocomplete="current-password"></div>
        <div class="field"><label for="password"><?php echo e(__('New password')); ?></label><input type="password" class="input" id="password" name="password" autocomplete="new-password"></div>
        <div class="field"><label for="password_confirmation"><?php echo e(__('Confirm')); ?></label><input type="password" class="input" id="password_confirmation" name="password_confirmation" autocomplete="new-password"></div>
    </div>
    <button class="btn btn-primary"><?php echo icon('check'); ?> <?php echo e(__('Save profile')); ?></button>
</form>

<?php if($devices->isNotEmpty()): ?>
<div class="panel mt-3">
    <div class="panel-head"><h2><?php echo icon('smartphone'); ?> <?php echo e(__('Logged-in devices')); ?></h2>
        <form method="POST" action="<?php echo e(route('student.profile.devices.logout')); ?>"><?php echo csrf_field(); ?><button class="btn btn-sm btn-ghost"><?php echo e(__('Log out other devices')); ?></button></form>
    </div>
    <p class="small muted"><?php echo e(__('Your account can stay logged in on :n devices at a time. Logging in on a new one signs out the oldest.', ['n' => num((int) setting('max_devices', 2))])); ?></p>
    <?php $__currentLoopData = $devices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="schedule-item"><span class="when" style="background:#f3f4f6;color:#111827"><?php echo icon(str_contains($d->label, 'Android') || str_contains($d->label, 'iPhone') ? 'smartphone' : 'monitor'); ?></span><div style="flex:1;min-width:0"><strong style="color:var(--ink)"><?php echo e($d->label); ?></strong><?php if($d->id === $currentSession): ?> <span class="tag tag-green"><?php echo e(__('This device')); ?></span><?php endif; ?><div class="small muted"><?php echo e($d->ip); ?> · <?php echo e(__('last active :time', ['time' => local_date($d->at, 'd M Y, h:i A')])); ?></div></div></div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\student\profile.blade.php ENDPATH**/ ?>