<div class="auth-art" aria-hidden="true">
    <?php if(! empty($heroMosaic)): ?><div class="hero-mosaic"><?php $__currentLoopData = array_merge($heroMosaic, $heroMosaic); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><img src="<?php echo e(media($m)); ?>" alt="" loading="lazy" width="300" height="188"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?>
    <div class="auth-art-text"><span class="bar"></span><p>Start learning with <b><?php echo e(setting('site_short_name', 'Smart Vision')); ?></b></p></div>
</div>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\partials\auth-art.blade.php ENDPATH**/ ?>