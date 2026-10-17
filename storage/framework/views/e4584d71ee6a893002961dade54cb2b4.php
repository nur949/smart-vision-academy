<?php $__env->startSection('title', 'Stock'); ?>
<?php $__env->startSection('pretitle', 'Publications'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(request()->fullUrlWithQuery(['export' => 'xlsx'])); ?>" class="btn btn-outline-secondary"><?php echo icon('download'); ?> Export stock</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body border-bottom py-3 d-flex flex-wrap gap-2 align-items-center">
                <form method="GET" class="d-flex gap-2"><input name="q" class="form-control" value="<?php echo e(request('q')); ?>" placeholder="Title, SKU, ISBN"><button class="btn btn-outline-secondary">Search</button></form>
                <div class="filter-chips ms-auto">
                    <a href="<?php echo e(request()->fullUrlWithQuery(['filter' => null])); ?>" class="btn <?php echo e(request('filter') ? '' : 'active'); ?>">All books</a>
                    <a href="<?php echo e(request()->fullUrlWithQuery(['filter' => 'low'])); ?>" class="btn <?php echo e(request('filter') === 'low' ? 'active' : ''); ?>">Low and out of stock</a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Book</th><th>SKU</th><th class="text-end">Stock</th><th class="text-end">Warn at</th><th class="text-end">Sold</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $books; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><a href="<?php echo e(route('admin.resource.edit', ['books', $b->id])); ?>" class="text-reset"><?php echo e($b->title); ?></a></td>
                            <td><code class="small"><?php echo e($b->sku); ?></code></td>
                            <td class="text-end"><span class="badge <?php echo e($b->stock <= 0 ? 'bg-red-lt' : ($b->isLowStock() ? 'bg-yellow-lt' : 'bg-green-lt')); ?>"><?php echo e($b->stock); ?></span></td>
                            <td class="text-end text-secondary"><?php echo e($b->lowStockLevel()); ?></td>
                            <td class="text-end"><?php echo e($b->sold_count); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5" class="text-center text-secondary py-5">No books.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <form method="POST" action="<?php echo e(route('admin.stock.adjust')); ?>" class="card mb-3">
            <?php echo csrf_field(); ?>
            <div class="card-header"><h3 class="card-title">Adjust stock</h3></div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Book</label>
                    <select name="book_id" class="form-select" required><option value="">Choose a book</option><?php $__currentLoopData = $books->sortBy('title'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($b->id); ?>"><?php echo e($b->title); ?> (<?php echo e($b->stock); ?>)</option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                </div>
                <div class="row">
                    <div class="col-6 mb-3"><label class="form-label">Action</label>
                        <select name="mode" class="form-select"><option value="add">Add</option><option value="remove">Remove</option><option value="set">Set to</option></select>
                    </div>
                    <div class="col-6 mb-3"><label class="form-label">Quantity</label><input type="number" min="0" name="quantity" class="form-control" required></div>
                </div>
                <div class="mb-3"><label class="form-label">Reason</label>
                    <select name="reason" class="form-select"><?php $__currentLoopData = ['purchase', 'adjustment', 'damage', 'return']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($r); ?>"><?php echo e(\App\Models\StockMovement::REASONS[$r]); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                </div>
                <div class="mb-3"><label class="form-label">Note</label><input name="note" class="form-control" placeholder="For example: print run 2, invoice 118"></div>
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100 justify-content-center">Record change</button></div>
        </form>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Recent movements</h3></div>
            <div class="list-group list-group-flush">
                <?php $__empty_1 = true; $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between"><span class="small text-truncate me-2"><?php echo e($m->book?->title); ?></span><strong class="<?php echo e($m->change < 0 ? 'text-red' : 'text-green'); ?>"><?php echo e($m->change > 0 ? '+' : ''); ?><?php echo e($m->change); ?></strong></div>
                        <div class="small text-secondary"><?php echo e(\App\Models\StockMovement::REASONS[$m->reason] ?? $m->reason); ?> <?php echo e($m->note ? '· '.$m->note : ''); ?> · balance <?php echo e($m->balance); ?> · <?php echo e(dhaka_time($m->created_at)); ?></div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="list-group-item small text-secondary">No movements yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\stock\index.blade.php ENDPATH**/ ?>