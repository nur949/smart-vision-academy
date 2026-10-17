<?php $__env->startSection('title', 'Dashboard'); ?>
<?php $__env->startSection('pretitle', 'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.auth()->user()->name); ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards mb-3">
    <?php $__currentLoopData = $kpi; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $ic, $url, $tone]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-6 col-xl-3">
            <a href="<?php echo e($url); ?>" class="card card-link stat-card text-reset">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="stat-icon <?php echo e($tone); ?>"><?php echo icon($ic, 'icon icon-lg'); ?></span>
                    <div>
                        <div class="kpi-value"><?php echo e($value); ?></div>
                        <div class="text-secondary small"><?php echo e($label); ?></div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="row row-cards">
    <div class="col-lg-8">
        <?php if($seriesColors): ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Last 14 days</h3>
                    <div class="card-actions small text-secondary d-flex gap-3 flex-wrap">
                        <?php $__currentLoopData = $seriesColors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $color): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><span class="d-inline-flex align-items-center gap-1"><span style="width:10px;height:10px;border-radius:3px;background:<?php echo e($color); ?>"></span><?php echo e($name); ?></span><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
                <div class="card-body">
                    <?php $max = max(1, $trend->max(fn ($t) => max($t['values'] ?: [0]))); ?>
                    <div class="dash-chart">
                        <?php $__currentLoopData = $trend; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="col-day" title="<?php echo e($t['label']); ?>: <?php echo e(collect($t['values'])->map(fn ($v, $k) => $v.' '.strtolower($k))->join(', ')); ?>">
                                <div class="bars">
                                    <?php $__currentLoopData = $t['values']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><span style="background:<?php echo e($seriesColors[$name]); ?>;height:<?php echo e(max(3, $v / $max * 100)); ?>%"></span><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                                <small><?php echo e(\Illuminate\Support\Str::before($t['label'], ' ')); ?></small>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if(isset($lists['attempts'])): ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Latest test submissions</h3>
                    <div class="card-actions"><a href="<?php echo e(route('admin.attempts.index')); ?>" class="btn btn-sm btn-outline-secondary">View all</a></div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $lists['attempts']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $at): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><a href="<?php echo e(route('admin.attempts.show', $at)); ?>" class="fw-medium text-reset"><?php echo e($at->user?->name ?? $at->guest_name ?? 'Candidate'); ?></a><div class="small text-secondary"><code><?php echo e($at->attempt_code); ?></code></div></td>
                                <td class="text-secondary"><?php echo e(\Illuminate\Support\Str::limit($at->exam?->title, 40)); ?></td>
                                <td><span class="badge <?php echo e($at->status === 'submitted' ? 'bg-orange-lt' : 'bg-green-lt'); ?>"><?php echo e($at->status === 'submitted' ? 'To mark' : 'Marked'); ?></span></td>
                                <td class="text-secondary small text-nowrap"><?php echo e(dhaka_time($at->submitted_at ?? $at->created_at)); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td class="text-secondary text-center py-4">No submissions yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if(isset($lists['enrollments'])): ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Latest enrollments</h3>
                    <div class="card-actions"><a href="<?php echo e(route('admin.enrollments.index')); ?>" class="btn btn-sm btn-outline-secondary">View all</a></div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $lists['enrollments']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><a href="<?php echo e(route('admin.enrollments.show', $e)); ?>" class="fw-medium text-reset"><?php echo e($e->user?->name); ?></a><div class="small text-secondary text-nowrap"><code><?php echo e($e->enrollment_no); ?></code></div></td>
                                <td class="text-secondary"><?php echo e(\Illuminate\Support\Str::limit($e->course?->title, 40)); ?></td>
                                <td><?php echo e(money($e->amount)); ?></td>
                                <td><span class="badge <?php echo e(status_badge($e->status)); ?>"><?php echo e($e->statusLabel()); ?></span></td>
                                <td class="text-secondary small text-nowrap"><?php echo e(dhaka_time($e->created_at)); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td class="text-secondary text-center py-4">No enrollments yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if(isset($lists['orders'])): ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Latest book orders</h3>
                    <div class="card-actions"><a href="<?php echo e(route('admin.orders.index')); ?>" class="btn btn-sm btn-outline-secondary">View all</a></div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $lists['orders']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><a href="<?php echo e(route('admin.orders.show', $o)); ?>" class="fw-medium text-reset"><code><?php echo e($o->order_no); ?></code></a><div class="small text-secondary"><?php echo e($o->name); ?>, <?php echo e($o->phone); ?></div></td>
                                <td><?php echo e(money($o->total)); ?></td>
                                <td><span class="badge <?php echo e(status_badge($o->payment_status)); ?>"><?php echo e($o->paymentLabel()); ?></span></td>
                                <td><span class="badge <?php echo e(status_badge($o->status)); ?>"><?php echo e($o->statusLabel()); ?></span></td>
                                <td class="text-secondary small text-nowrap"><?php echo e(dhaka_time($o->created_at)); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td class="text-secondary text-center py-4">No orders yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <?php if(isset($lists['live'])): ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Upcoming live classes</h3>
                    <div class="card-actions"><a href="<?php echo e(route('admin.resource.index', 'lessons')); ?>" class="btn btn-sm btn-outline-secondary">Lessons</a></div>
                </div>
                <div class="list-group list-group-flush">
                    <?php $__empty_1 = true; $__currentLoopData = $lists['live']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <a href="<?php echo e(route('admin.resource.edit', ['lessons', $l->id])); ?>" class="list-group-item list-group-item-action d-flex gap-3 align-items-center">
                            <span class="dash-date"><b><?php echo e(dhaka_time($l->live_at, 'd')); ?></b><?php echo e(dhaka_time($l->live_at, 'M')); ?></span>
                            <span class="min-w-0"><strong class="small d-block text-truncate"><?php echo e($l->title); ?></strong><span class="small text-secondary d-block text-truncate"><?php echo e(dhaka_time($l->live_at, 'D, h:i A')); ?> · <?php echo e($l->module?->course?->title); ?></span></span>
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="list-group-item text-secondary small">No live classes scheduled.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if(isset($lists['exams'])): ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">My exams</h3>
                    <div class="card-actions"><a href="<?php echo e(route('admin.exams.index')); ?>" class="btn btn-sm btn-outline-secondary">All exams</a></div>
                </div>
                <div class="list-group list-group-flush">
                    <?php $__empty_1 = true; $__currentLoopData = $lists['exams']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $x): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <a href="<?php echo e(route('admin.exams.edit', $x)); ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                            <span class="small text-truncate"><?php echo e($x->title); ?></span>
                            <span class="badge bg-secondary-lt"><?php echo e($x->attempts_count); ?> attempts</span>
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="list-group-item text-secondary small">No exams yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        <?php if($topCourses->isNotEmpty()): ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Top courses</h3></div>
                <div class="list-group list-group-flush">
                    <?php $topMax = max(1, $topCourses->max('enrollments_count')); ?>
                    <?php $__currentLoopData = $topCourses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between small mb-1"><span class="text-truncate me-2"><?php echo e($c->title); ?></span><strong><?php echo e($c->enrollments_count); ?></strong></div>
                            <div class="bar"><span style="width:<?php echo e($c->enrollments_count / $topMax * 100); ?>%"></span></div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if(isset($lists['lowStock'])): ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Low stock</h3>
                    <div class="card-actions"><a href="<?php echo e(route('admin.stock.index')); ?>" class="btn btn-sm btn-outline-secondary">Stock</a></div>
                </div>
                <div class="list-group list-group-flush">
                    <?php $__empty_1 = true; $__currentLoopData = $lists['lowStock']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <span class="text-truncate me-2 small"><?php echo e($b->title); ?></span>
                            <span class="badge <?php echo e($b->stock <= 0 ? 'bg-red-lt' : 'bg-yellow-lt'); ?>"><?php echo e($b->stock <= 0 ? 'Out' : $b->stock.' left'); ?></span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="list-group-item text-secondary small">All books are well stocked.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if(isset($lists['inquiries'])): ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Recent inquiries</h3></div>
                <div class="list-group list-group-flush">
                    <?php $__empty_1 = true; $__currentLoopData = $lists['inquiries']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <a href="<?php echo e(route('admin.resource.edit', ['inquiries', $i->id])); ?>" class="list-group-item list-group-item-action">
                            <div class="d-flex justify-content-between"><strong class="small"><?php echo e($i->name); ?></strong><span class="badge <?php echo e(status_badge($i->status)); ?>"><?php echo e($i->status); ?></span></div>
                            <div class="small text-secondary text-truncate"><?php echo e($i->departmentLabel()); ?>: <?php echo e($i->subject ?: \Illuminate\Support\Str::limit($i->message, 50)); ?></div>
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="list-group-item text-secondary small">No inquiries yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if($topQr->isNotEmpty()): ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Most scanned QR codes</h3></div>
                <div class="list-group list-group-flush">
                    <?php $__currentLoopData = $topQr; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $q): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="list-group-item d-flex justify-content-between small"><span class="text-truncate me-2"><?php echo e($q->title); ?></span><strong><?php echo e($q->scan_count); ?></strong></div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\dashboard.blade.php ENDPATH**/ ?>