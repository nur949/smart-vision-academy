<?php $__env->startSection('title', 'Contact us'); ?>

<?php
    $depts = [
        ['Admission and courses', setting('email_coaching'), 'graduation'], ['Books and orders', setting('email_publications'), 'book'],
        ['Student support', setting('email_support'), 'headset'], ['General inquiries', setting('email_info'), 'mail'],
    ];
?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Contact' => null], 'title' => setting('contact_title_plain', 'Contact us')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="ct-sec">
    <div class="container">
        <div class="ct-box">
            <div class="ct-info">
                <p class="ct-small">Get in touch</p>
                <?php if(setting('email')): ?><div class="ct-line"><span class="ic"><?php echo icon('mail'); ?></span><div><small>Email us</small><a href="mailto:<?php echo e(setting('email')); ?>"><?php echo e(setting('email')); ?></a></div></div><?php endif; ?>
                <?php if(setting('phone')): ?><div class="ct-line"><span class="ic"><?php echo icon('phone'); ?></span><div><small>Mobile number</small><a href="tel:<?php echo e(preg_replace('/[^\d+]/', '', setting('phone'))); ?>"><?php echo e(setting('phone')); ?></a><?php if(setting('phone_2')): ?><a href="tel:<?php echo e(preg_replace('/[^\d+]/', '', setting('phone_2'))); ?>"><?php echo e(setting('phone_2')); ?></a><?php endif; ?></div></div><?php endif; ?>
                <?php if(setting('whatsapp')): ?><div class="ct-line"><span class="ic"><?php echo icon('whatsapp'); ?></span><div><small>WhatsApp</small><a href="https://wa.me/<?php echo e(preg_replace('/\D/', '', setting('whatsapp'))); ?>" target="_blank" rel="noopener">Chat with us</a></div></div><?php endif; ?>
                <?php if(setting('address')): ?><div class="ct-line"><span class="ic"><?php echo icon('map-pin'); ?></span><div><small>Visit</small><b><?php echo e(setting('address')); ?></b><?php if(setting('office_hours')): ?><span><?php echo e(setting('office_hours')); ?></span><?php endif; ?></div></div><?php endif; ?>
                <div class="ct-social">
                    <p class="ct-small">Connect with us:</p>
                    <div>
                        <?php $__currentLoopData = ['facebook' => 'facebook', 'youtube' => 'youtube', 'linkedin' => 'linkedin']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $ic): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if(setting($key)): ?><a href="<?php echo e(setting($key)); ?>" target="_blank" rel="noopener" aria-label="<?php echo e(ucfirst($key)); ?>"><?php echo icon($ic); ?></a><?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>
            <div class="ct-form">
                <?php echo $__env->make('site.pages.inquiry-form', ['heading' => 'Send us a message'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
        </div>

        <div class="ct-depts">
            <?php $__currentLoopData = $depts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $mail, $ic]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if($mail): ?><a href="mailto:<?php echo e($mail); ?>" class="ct-dept"><span class="ic"><?php echo icon($ic); ?></span><span><strong><?php echo e($label); ?></strong><small><?php echo e($mail); ?></small></span></a><?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</section>

<?php if(setting('map_embed')): ?>
    <section class="ct-map"><div class="container"><div class="map-frame"><iframe src="<?php echo e(setting('map_embed')); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map"></iframe></div></div></section>
<?php endif; ?>

<?php if($faqs->isNotEmpty()): ?>
    <section class="ml-sec ml-grey">
        <div class="container container-sm">
            <div class="ml-head"><h2>Frequently Asked Questions</h2></div>
            <div class="faq-list"><?php $__currentLoopData = $faqs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><details><summary><?php echo e($f->question); ?> <?php echo icon('plus'); ?></summary><div class="answer"><?php echo nl2br(e($f->answer)); ?></div></details><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
        </div>
    </section>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\pages\contact.blade.php ENDPATH**/ ?>