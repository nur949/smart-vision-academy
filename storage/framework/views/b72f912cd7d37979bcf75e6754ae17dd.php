<?php $__env->startSection('title', 'Backups'); ?>
<?php $__env->startSection('pretitle', 'Governance'); ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Saved backups</h3><div class="card-actions small text-secondary">Stored outside the website folder in storage/app/backups</div></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>File</th><th>Type</th><th>Size</th><th>Made by</th><th>Created</th><th></th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $backups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="small font-monospace"><?php echo e($b->filename); ?> <?php if($b->restored_at): ?><div class="text-green">Restored <?php echo e(dhaka_time($b->restored_at)); ?></div><?php endif; ?></td>
                            <td><span class="badge bg-secondary-lt"><?php echo e($b->type); ?></span> <span class="small text-secondary"><?php echo e($b->trigger); ?></span></td>
                            <td class="small"><?php echo e(format_bytes($b->size)); ?></td>
                            <td class="small"><?php echo e($b->user?->name ?? 'Scheduler'); ?></td>
                            <td class="small text-secondary"><?php echo e(dhaka_time($b->created_at)); ?></td>
                            <td class="text-nowrap">
                                <div class="btn-list flex-nowrap">
                                    <a href="<?php echo e(route('admin.backups.download', $b)); ?>" class="btn btn-sm btn-outline-secondary btn-icon" title="Download"><?php echo icon('download'); ?></a>
                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#restore-<?php echo e($b->id); ?>">Restore</button>
                                    <form method="POST" action="<?php echo e(route('admin.backups.destroy', $b)); ?>" data-confirm="Delete this backup file?"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-outline-danger btn-icon"><?php echo icon('trash'); ?></button></form>
                                </div>
                                <div class="modal fade" id="restore-<?php echo e($b->id); ?>" tabindex="-1">
                                    <div class="modal-dialog"><form method="POST" action="<?php echo e(route('admin.backups.restore', $b)); ?>" class="modal-content"><?php echo csrf_field(); ?>
                                        <div class="modal-header"><h5 class="modal-title">Restore <?php echo e($b->filename); ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <div class="modal-body text-wrap">
                                            <div class="alert alert-danger">This replaces the live database with the backup. Anything entered after <?php echo e(dhaka_time($b->created_at)); ?> will be lost. A safety copy of the current data is saved first.</div>
                                            <?php if(in_array($b->type, ['files', 'full'])): ?><label class="form-check mb-3"><input type="checkbox" class="form-check-input" name="with_files" value="1"><span class="form-check-label">Also restore uploaded files</span></label><?php endif; ?>
                                            <label class="form-label">Type RESTORE to confirm</label><input class="form-control mb-3" name="confirm" required autocomplete="off">
                                            <label class="form-label">Your password</label><input type="password" class="form-control" name="current_password" required>
                                        </div>
                                        <div class="modal-footer"><button class="btn btn-danger">Restore now</button></div>
                                    </form></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="6" class="text-center text-secondary py-5">No backups yet. Create the first one.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <form method="POST" action="<?php echo e(route('admin.backups.store')); ?>" class="card mb-3">
            <?php echo csrf_field(); ?>
            <div class="card-header"><h3 class="card-title">Create a backup now</h3></div>
            <div class="card-body">
                <label class="form-check"><input type="radio" class="form-check-input" name="type" value="database" checked><span class="form-check-label">Database only (fast)</span></label>
                <label class="form-check"><input type="radio" class="form-check-input" name="type" value="files"><span class="form-check-label">Uploaded files only</span></label>
                <label class="form-check"><input type="radio" class="form-check-input" name="type" value="full"><span class="form-check-label">Full (database and files)</span></label>
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100 justify-content-center"><?php echo icon('database'); ?> Create backup</button></div>
        </form>
        <div class="card">
            <div class="card-body small">
                <div class="form-section-title">Automatic schedule</div>
                <p>Daily database backup at 02:30 and weekly full backup on Friday at 03:00 (Dhaka time). The newest <?php echo e(setting('backup_keep_daily', 7)); ?> automatic backups are kept. Change the count under Settings, Backups.</p>
                <p class="mb-0 text-secondary">Requires one cPanel cron job: <code>* * * * * php ~/smartvision/artisan schedule:run</code>. Download a copy off the server every week. Full restore steps are in <code>docs/BACKUP_AND_RESTORE.md</code>.</p>
                <?php if($free): ?><p class="mt-2 mb-0 text-secondary">Free disk space: <?php echo e(format_bytes($free)); ?></p><?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/admin/backups.blade.php ENDPATH**/ ?>