<?php
    $opts = old('options', $item->options ?: ['', '', '', '']);
    $opts = array_pad(array_values($opts), 4, '');
    $correct = old('correct_option', $item->correct_option);
?>
<div class="mb-3" data-show-when="type=mcq">
    <div class="form-label">Options and correct answer <span class="text-danger">*</span></div>
    <?php $__currentLoopData = $opts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $opt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="option-row">
            <input type="radio" class="form-check-input m-0" name="correct_option" value="<?php echo e($i); ?>" id="correct_<?php echo e($i); ?>" <?php if((string) $correct === (string) $i): echo 'checked'; endif; ?> title="Mark as correct">
            <label class="letter" for="correct_<?php echo e($i); ?>"><?php echo e(\App\Models\Question::LETTERS[$i]); ?></label>
            <input type="text" class="form-control" name="options[<?php echo e($i); ?>]" value="<?php echo e($opt); ?>" placeholder="Option <?php echo e(\App\Models\Question::LETTERS[$i]); ?>">
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php if(count($opts) < 6): ?>
        <div class="option-row">
            <span></span><span class="letter"><?php echo e(\App\Models\Question::LETTERS[count($opts)]); ?></span>
            <input type="text" class="form-control" name="options[<?php echo e(count($opts)); ?>]" placeholder="Optional extra option">
        </div>
    <?php endif; ?>
    <div class="form-hint">Select the radio button next to the correct option. Bangla, English and mixed text are supported.</div>
</div>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\questions\form.blade.php ENDPATH**/ ?>