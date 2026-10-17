<?php $__env->startSection('title', $res['title']); ?>
<?php $__env->startSection('actions'); ?>
    <?php $__currentLoopData = $res['extra_actions'] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="<?php echo e(route($a[1], $a[3] ?? [])); ?>" class="btn btn-outline-secondary"><?php echo icon($a[2]); ?> <?php echo e($a[0]); ?></a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php if($res['export'] ?? false): ?>
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><?php echo icon('download'); ?> Export</button>
            <div class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item" href="<?php echo e(request()->fullUrlWithQuery(['export' => 'xlsx'])); ?>">Excel (.xlsx)</a>
                <a class="dropdown-item" href="<?php echo e(request()->fullUrlWithQuery(['export' => 'csv'])); ?>">CSV</a>
            </div>
        </div>
    <?php endif; ?>
    <?php if(($res['can_create'] ?? true) !== false): ?>
        <a href="<?php echo e(route('admin.resource.create', array_merge([$res['key']], collect(request()->query())->filter(fn ($v, $k) => str_starts_with($k, 'f_'))->mapWithKeys(fn ($v, $k) => [substr($k, 2) => $v])->all()))); ?>" class="btn btn-primary"><?php echo icon('plus'); ?> Add <?php echo e(strtolower($res['singular'])); ?></a>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="card">
    <div class="card-body border-bottom py-3">
        <form class="d-flex flex-wrap gap-2 align-items-center" method="GET">
            <?php if(! empty($res['search'])): ?>
                <div class="input-icon" style="min-width:240px">
                    <span class="input-icon-addon"><?php echo icon('search'); ?></span>
                    <input type="text" class="form-control" name="q" value="<?php echo e(request('q')); ?>" placeholder="Search <?php echo e(strtolower($res['title'])); ?>">
                </div>
            <?php endif; ?>
            <?php $__currentLoopData = $filters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col => $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if (! ($f['chips'])): ?>
                    <select name="f_<?php echo e($col); ?>" class="form-select w-auto" data-autosubmit>
                        <option value="">All <?php echo e(strtolower($f['label'])); ?></option>
                        <?php $__currentLoopData = $f['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($val); ?>" <?php if((string) request("f_$col") === (string) $val): echo 'selected'; endif; ?>><?php echo e(\Illuminate\Support\Str::limit($label, 50)); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                <?php else: ?>
                    <?php if(request()->filled("f_$col")): ?><input type="hidden" name="f_<?php echo e($col); ?>" value="<?php echo e(request("f_$col")); ?>"><?php endif; ?>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php if($res['export'] ?? false): ?>
                <input type="date" name="from" value="<?php echo e(request('from')); ?>" class="form-control w-auto" title="From date">
                <input type="date" name="to" value="<?php echo e(request('to')); ?>" class="form-control w-auto" title="To date">
            <?php endif; ?>
            <button class="btn btn-outline-secondary">Apply</button>
            <?php if(collect(request()->query())->except('page')->isNotEmpty()): ?>
                <a href="<?php echo e(route('admin.resource.index', $res['key'])); ?>" class="btn btn-sm btn-outline-secondary">Clear</a>
            <?php endif; ?>
        </form>
        <?php $__currentLoopData = $filters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col => $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php if($f['chips'] && count($f['options'])): ?>
                <div class="filter-chips mt-3">
                    <a href="<?php echo e(request()->fullUrlWithQuery(["f_$col" => null, 'page' => null])); ?>" class="btn <?php echo e(request()->filled("f_$col") ? '' : 'active'); ?>">All</a>
                    <?php $__currentLoopData = $f['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(request()->fullUrlWithQuery(["f_$col" => $val, 'page' => null])); ?>" class="btn <?php echo e((string) request("f_$col") === (string) $val ? 'active' : ''); ?>"><?php echo e($label); ?></a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead>
            <tr>
                <?php $__currentLoopData = $res['columns']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $col): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <th class="<?php echo e(in_array($col['type'] ?? '', ['image', 'toggle', 'icon']) ? 'w-1' : ''); ?>"><?php echo e($col['label'] ?? ''); ?></th>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <th class="w-1"></th>
            </tr>
            </thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <?php $__currentLoopData = $res['columns']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $col): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <td>
                            <?php switch($col['type'] ?? 'text'):
                                case ('image'): ?>
                                    <?php if($item->{$name}): ?>
                                        <img src="<?php echo e(media($item->{$name})); ?>" class="thumb" alt="" loading="lazy">
                                    <?php else: ?>
                                        <span class="thumb thumb-empty"><?php echo icon('image'); ?></span>
                                    <?php endif; ?>
                                    <?php break; ?>
                                <?php case ('toggle'): ?>
                                    <label class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" <?php if($item->{$name}): echo 'checked'; endif; ?> data-toggle-url="<?php echo e(route('admin.resource.toggle', [$res['key'], $item->id])); ?>" data-field="<?php echo e($name); ?>">
                                    </label>
                                    <?php break; ?>
                                <?php case ('relation'): ?>
                                    <span class="text-secondary"><?php echo e(\Illuminate\Support\Str::limit(data_get($item, $col['relation'].'.'.$col['attribute']) ?? '-', 50)); ?></span>
                                    <?php break; ?>
                                <?php case ('count'): ?>
                                    <span class="badge bg-secondary-lt"><?php echo e($item->{$name.'_count'}); ?></span>
                                    <?php break; ?>
                                <?php case ('badge'): ?>
                                    <?php if($item->{$name} !== null && $item->{$name} !== ''): ?><span class="badge <?php echo e(status_badge((string) $item->{$name})); ?>"><?php echo e($col['options'][$item->{$name}] ?? str_replace('_', ' ', $item->{$name})); ?></span><?php endif; ?>
                                    <?php break; ?>
                                <?php case ('icon'): ?>
                                    <span class="text-teal"><?php echo icon($item->{$name}); ?></span>
                                    <?php break; ?>
                                <?php case ('code'): ?>
                                    <code class="small"><?php echo e($item->{$name}); ?></code>
                                    <?php break; ?>
                                <?php case ('money'): ?>
                                    <span class="text-nowrap"><?php echo e($item->{$name} !== null ? money($item->{$name}) : '-'); ?></span>
                                    <?php break; ?>
                                <?php case ('stock'): ?>
                                    <?php $s = (int) $item->{$name}; ?>
                                    <span class="badge <?php echo e($s <= 0 ? 'bg-red-lt' : ($item->isLowStock() ? 'bg-yellow-lt' : 'bg-green-lt')); ?>"><?php echo e($s <= 0 ? 'Out' : $s); ?></span>
                                    <?php break; ?>
                                <?php case ('date'): ?>
                                    <span class="text-secondary small text-nowrap"><?php echo e($item->{$name} ? dhaka_time($item->{$name}) : '-'); ?></span>
                                    <?php break; ?>
                                <?php case ('day'): ?>
                                    <span class="text-secondary small text-nowrap"><?php echo e($item->{$name} ? dhaka_date($item->{$name}) : '-'); ?></span>
                                    <?php break; ?>
                                <?php default: ?>
                                    <?php if($loop->first || ($loop->index === 1 && ($res['columns'][array_key_first($res['columns'])]['type'] ?? '') === 'image')): ?>
                                        <a href="<?php echo e(route('admin.resource.edit', [$res['key'], $item->id])); ?>" class="fw-medium text-reset"><?php echo e(\Illuminate\Support\Str::limit(strip_tags((string) $item->{$name}), 80)); ?></a>
                                    <?php else: ?>
                                        <?php echo e(\Illuminate\Support\Str::limit(strip_tags((string) $item->{$name}), 60)); ?>

                                    <?php endif; ?>
                            <?php endswitch; ?>
                        </td>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <td class="text-end text-nowrap">
                        <div class="btn-list flex-nowrap justify-content-end">
                            <?php $__currentLoopData = $res['row_links'] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <a href="<?php echo e(route($l[1], $l[3])); ?>?<?php echo e($l[4]); ?>=<?php echo e($item->id); ?>" class="btn btn-sm btn-outline-secondary" title="<?php echo e($l[0]); ?>"><?php echo icon($l[2]); ?> <span class="d-none d-xl-inline"><?php echo e($l[0]); ?></span></a>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php if(($res['view_url'] ?? null) && $item->slug): ?>
                                <a href="<?php echo e(route($res['view_url'], $item->slug)); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon" title="View on site"><?php echo icon('eye'); ?></a>
                            <?php endif; ?>
                            <a href="<?php echo e(route('admin.resource.edit', [$res['key'], $item->id])); ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <?php if(($res['can_delete'] ?? true) !== false): ?>
                                <?php if (! (($p = $res['protect_delete'] ?? null) && $item->{$p})): ?>
                                    <form method="POST" action="<?php echo e(route('admin.resource.destroy', [$res['key'], $item->id])); ?>" data-confirm="Delete this <?php echo e(strtolower($res['singular'])); ?>? This cannot be undone.">
                                        <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                        <button class="btn btn-sm btn-outline-danger btn-icon" title="Delete"><?php echo icon('trash'); ?></button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="<?php echo e(count($res['columns']) + 1); ?>" class="text-center text-secondary py-5">
                        Nothing here yet.
                        <?php if(($res['can_create'] ?? true) !== false): ?><a href="<?php echo e(route('admin.resource.create', $res['key'])); ?>">Add the first <?php echo e(strtolower($res['singular'])); ?></a>.<?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($items->hasPages()): ?>
        <div class="card-footer d-flex align-items-center flex-wrap gap-2">
            <p class="m-0 text-secondary">Showing <?php echo e($items->firstItem()); ?> to <?php echo e($items->lastItem()); ?> of <?php echo e($items->total()); ?></p>
            <div class="ms-auto"><?php echo e($items->links()); ?></div>
        </div>
    <?php else: ?>
        <div class="card-footer text-secondary small"><?php echo e($items->total()); ?> <?php echo e($items->total() === 1 ? 'record' : 'records'); ?></div>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\resource\index.blade.php ENDPATH**/ ?>