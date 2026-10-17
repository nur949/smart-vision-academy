<?php $__env->startSection('title', $qr->exists ? 'QR code '.$qr->code : 'New QR code'); ?>
<?php $__env->startSection('pretitle', 'Dynamic QR codes'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.qr.index')); ?>" class="btn btn-outline-secondary"><?php echo icon('arrow-left'); ?> All QR codes</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards">
    <div class="col-lg-7">
        <form method="POST" action="<?php echo e($qr->exists ? route('admin.qr.update', $qr) : route('admin.qr.store')); ?>" class="card">
            <?php echo csrf_field(); ?>
            <?php if($qr->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Title <span class="text-danger">*</span></label><input class="form-control" name="title" value="<?php echo e(old('title', $qr->title)); ?>" required placeholder="For example: NGO Guide, Chapter 3 video"></div>
                <div class="mb-3"><label class="form-label">Printed in book</label>
                    <select name="book_id" class="form-select"><option value="">Not linked to a book</option><?php $__currentLoopData = $books; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(old('book_id', $qr->book_id) == $id): echo 'selected'; endif; ?>><?php echo e($t); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                </div>
                <div class="mb-3"><label class="form-label">Destination type</label>
                    <select name="target_type" class="form-select"><?php $__currentLoopData = \App\Models\QrCode::TARGETS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(old('target_type', $qr->target_type) === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                </div>
                <?php $__currentLoopData = $targets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type => $list): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="mb-3" data-show-when="target_type=<?php echo e($type); ?>">
                        <label class="form-label">Choose <?php echo e($type); ?></label>
                        <select name="target_<?php echo e($type); ?>" class="form-select">
                            <option value="">Select</option>
                            <?php $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if($qr->target_type === $type && (int) $qr->target_id === $id): echo 'selected'; endif; ?>><?php echo e($t); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <?php if($type === 'resource'): ?><div class="form-hint">Videos, PDFs and supplements live under Resources. Add one there first if needed.</div><?php endif; ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <div class="mb-3" data-show-when="target_type=url"><label class="form-label">Web address</label><input class="form-control" name="target_url" value="<?php echo e(old('target_url', $qr->target_url)); ?>" placeholder="https://"></div>
                <div class="mb-3"><label class="form-label">Internal note</label><input class="form-control" name="note" value="<?php echo e(old('note', $qr->note)); ?>" placeholder="For example: page 112, 2nd edition"></div>
                <label class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" class="form-check-input" name="is_active" value="1" <?php if(old('is_active', $qr->is_active)): echo 'checked'; endif; ?>><span class="form-check-label">Active</span></label>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary"><?php echo icon('check'); ?> Save</button>
                <?php if($qr->exists): ?><button form="del-qr" class="btn btn-outline-danger ms-auto"><?php echo icon('trash'); ?> Delete</button><?php endif; ?>
            </div>
        </form>
        <?php if($qr->exists): ?><form id="del-qr" method="POST" action="<?php echo e(route('admin.qr.destroy', $qr)); ?>" data-confirm="Delete this QR code? Printed copies will stop working."><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?></form><?php endif; ?>
    </div>
    <?php if($qr->exists): ?>
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-body text-center">
                    <img src="<?php echo e(route('admin.qr.preview', $qr)); ?>" alt="QR code" class="qr-preview mb-3" style="width:220px;height:220px">
                    <div class="small text-secondary">Permanent link (print this)</div>
                    <div class="mb-3"><a href="<?php echo e($qr->permanentUrl()); ?>" target="_blank" rel="noopener" class="font-monospace"><?php echo e($qr->permanentUrl()); ?></a></div>
                    <div class="btn-list justify-content-center">
                        <a href="<?php echo e(route('admin.qr.download', [$qr, 'png'])); ?>" class="btn btn-outline-primary"><?php echo icon('download'); ?> PNG</a>
                        <a href="<?php echo e(route('admin.qr.download', [$qr, 'svg'])); ?>" class="btn btn-outline-primary"><?php echo icon('download'); ?> SVG for print</a>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h3 class="card-title">Scans</h3><div class="card-actions"><strong><?php echo e($qr->scan_count); ?></strong> total</div></div>
                <div class="card-body">
                    <div class="small text-secondary mb-2">Last scan: <?php echo e($qr->last_scanned_at ? dhaka_time($qr->last_scanned_at) : 'never'); ?></div>
                    <?php $max = max(1, $daily->max() ?? 1); ?>
                    <div class="d-flex align-items-end gap-1" style="height:90px">
                        <?php for($d = 29; $d >= 0; $d--): ?>
                            <?php $day = now()->subDays($d)->toDateString(); $c = $daily[$day] ?? 0; ?>
                            <span title="<?php echo e($day); ?>: <?php echo e($c); ?>" style="flex:1;border-radius:3px;background:<?php echo e($c ? '#0f766e' : '#e5eaf0'); ?>;height:<?php echo e(max(4, $c / $max * 100)); ?>%"></span>
                        <?php endfor; ?>
                    </div>
                    <div class="small text-secondary mt-1">Last 30 days</div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/admin/qr/form.blade.php ENDPATH**/ ?>