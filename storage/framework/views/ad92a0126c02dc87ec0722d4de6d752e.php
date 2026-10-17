<?php $__env->startSection('title', __('Application :no', ['no' => $enrollment->enrollment_no])); ?>

<?php $__env->startSection('dash'); ?>
<div class="dash-head"><div><span class="kicker"><?php echo e(__('Application')); ?></span><h1><?php echo e($enrollment->course->title); ?></h1></div></div>

<div class="panel">
    <div class="sum-row"><span><?php echo e(__('Enrollment ID')); ?></span><strong><code><?php echo e($enrollment->enrollment_no); ?></code></strong></div>
    <div class="sum-row"><span><?php echo e(__('Status')); ?></span><span class="tag <?php echo e($enrollment->status === 'correction' ? 'tag-orange' : 'tag-blue'); ?>"><?php echo e($enrollment->statusLabel()); ?></span></div>
    <div class="sum-row"><span><?php echo e(__('Course fee')); ?></span><span><?php echo e(money($enrollment->course->price())); ?></span></div>
    <div class="sum-row"><span><?php echo e(__('Submitted payment')); ?></span><span><?php echo e(money($enrollment->amount)); ?> · <?php echo e(strtoupper((string) $enrollment->payment_method)); ?> · <?php echo e($enrollment->transaction_id ?: '-'); ?></span></div>
    <div class="sum-row"><span><?php echo e(__('Applied')); ?></span><span><?php echo e(local_date($enrollment->created_at, 'd M Y, h:i A')); ?></span></div>
    <?php if($enrollment->remarks): ?><div class="alert alert-warn mt-2 mb-0"><?php echo e(__('Message from the admission team: :msg', ['msg' => $enrollment->remarks])); ?></div><?php endif; ?>
</div>

<?php if($enrollment->isEditable()): ?>
    <form method="POST" action="<?php echo e(route('student.enrollments.update', $enrollment)); ?>" enctype="multipart/form-data" class="panel">
        <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
        <div class="panel-head"><h2><?php echo e($enrollment->status === 'correction' ? __('Correct your payment details') : __('Update payment details')); ?></h2></div>
        <?php echo $__env->make('site.partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('site.partials.payment-fields', ['methods' => $methods, 'amount' => $enrollment->course->price(), 'withAmount' => true, 'default' => $enrollment->payment_method], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="field"><label for="note"><?php echo e(__('Note to the admission team')); ?></label><textarea class="textarea" id="note" name="note" rows="2" style="min-height:60px"><?php echo e(old('note')); ?></textarea></div>
        <button class="btn btn-accent"><?php echo icon('send'); ?> <?php echo e(__('Send for verification')); ?></button>
    </form>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\student\enrollment.blade.php ENDPATH**/ ?>