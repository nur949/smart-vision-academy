<?php $__env->startSection('title', 'Find your test result'); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Tests' => route('exams.index'), 'Find result' => null], 'title' => 'Find your *test result*', 'text' => 'Use the Attempt ID shown after you submitted, and the mobile number you entered.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<section class="page-body">
    <div class="container result-lookup">
        <form method="GET" class="form-card">
            <div class="field"><label for="code">Attempt ID</label><input class="input" id="code" name="code" value="<?php echo e(old('code', request('code'))); ?>" required placeholder="For example K7M2Q9XA" style="text-transform:uppercase"></div>
            <div class="field"><label for="phone">Mobile number</label><input class="input" id="phone" name="phone" value="<?php echo e(old('phone')); ?>" required inputmode="tel" placeholder="01XXXXXXXXX"></div>
            <button class="btn btn-primary btn-block"><?php echo icon('search'); ?> Show result</button>
            <p class="small muted center mt-2 mb-0">Logged-in students see all results under <a href="<?php echo e(route('student.exams')); ?>">My exams</a>.</p>
        </form>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/exams/lookup.blade.php ENDPATH**/ ?>