<?php $__env->startSection('title', 'Site settings'); ?>
<?php $__env->startSection('pretitle', $group['title']); ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards">
    <div class="col-lg-3">
        <div class="card">
            <div class="list-group list-group-flush settings-nav p-2">
                <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('admin.settings', $key)); ?>" class="list-group-item list-group-item-action <?php echo e($key === $current ? 'active' : ''); ?>"><?php echo icon($g['icon']); ?> <?php echo e($g['title']); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('admin.resource.index', 'payment-methods')); ?>" class="list-group-item list-group-item-action"><?php echo icon('wallet'); ?> Payment methods</a>
            </div>
        </div>
        <?php if($current === 'email'): ?>
            <form method="POST" action="<?php echo e(route('admin.settings.mail-test')); ?>" class="card mt-3">
                <?php echo csrf_field(); ?>
                <div class="card-body">
                    <div class="form-section-title">Send a test email</div>
                    <input type="email" name="to" class="form-control mb-2" placeholder="you@example.com" required>
                    <button class="btn btn-outline-primary w-100 justify-content-center">Send test</button>
                    <div class="form-hint">Mailer now: <code><?php echo e(config('mail.default')); ?></code>. SMTP details live in the server .env file.</div>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <div class="col-lg-9">
        <form method="POST" action="<?php echo e(route('admin.settings.update', $current)); ?>" enctype="multipart/form-data">
            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>

            <?php if(isset($group['fields'])): ?>
                <div class="card">
                    <div class="card-body">
                        <?php $__currentLoopData = $group['fields']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php echo $__env->make('admin.partials.field', ['name' => $name, 'field' => $field, 'value' => $values[$name] ?? ($field['default'] ?? null)], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            <?php else: ?>
                <?php $__currentLoopData = $group['sections']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sKey => $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="card mb-2">
                        <div class="card-header" role="button" data-bs-toggle="collapse" data-bs-target="#sec-<?php echo e($sKey); ?>">
                            <h3 class="card-title d-flex align-items-center gap-2 w-100">
                                <?php echo e($section['label']); ?>

                                <span class="ms-auto text-secondary"><?php echo icon('chevron-down'); ?></span>
                            </h3>
                        </div>
                        <div id="sec-<?php echo e($sKey); ?>" class="collapse <?php echo e($loop->first ? 'show' : ''); ?>">
                            <div class="card-body">
                                <?php $__currentLoopData = $section['fields']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php echo $__env->make('admin.partials.field', ['name' => $name, 'field' => $field, 'value' => $values[$name] ?? ($field['default'] ?? null)], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endif; ?>

            <div class="sticky-actions mt-3">
                <button class="btn btn-primary"><?php echo icon('check'); ?> Save <?php echo e(strtolower($group['title'])); ?></button>
            </div>
        </form>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/admin/settings.blade.php ENDPATH**/ ?>