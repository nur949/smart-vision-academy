<?php $__env->startSection('title', 'Free model tests and exams'); ?>
<?php $__env->startSection('description', setting('tests_text', 'Free online model tests with timer, negative marking, instant results and merit lists.')); ?>

<?php $__env->startSection('content'); ?>
<?php if($hub): ?>
    <section class="tx-hero-wrap">
        <div class="container">
            <div class="tx-hero">
                <?php if(! empty($heroMosaic)): ?><div class="hero-mosaic" aria-hidden="true"><?php $__currentLoopData = $heroMosaic; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><img src="<?php echo e(media($m)); ?>" alt="" loading="lazy" width="300" height="188"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?>
                <div class="tx-text">
                    <h1><span>Test your preparation.</span> Model tests for every exam in one place</h1>
                    <p>MCQ and written tests for admission, BNMC licensing, recruitment and academic subjects. Timed like the real exam, with negative marking, instant results and a merit list.</p>
                    <a href="#tests" class="ml-btn ml-btn-white">Start now</a>
                </div>
                <div class="tx-chips">
                    <a href="<?php echo e(route('exams.index', ['access' => 'public'])); ?>"><?php echo icon('gift'); ?> Free tests</a>
                    <a href="<?php echo e(route('exams.index', ['access' => 'login'])); ?>"><?php echo icon('user'); ?> Member tests</a>
                    <a href="<?php echo e(route('exams.index', ['access' => 'course'])); ?>"><?php echo icon('graduation'); ?> Course tests</a>
                    <a href="<?php echo e(route('exams.lookup')); ?>"><?php echo icon('trophy'); ?> Find result</a>
                </div>
            </div>
        </div>
    </section>

    <div id="tests">
        <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $access => [$label, $items]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <section class="ml-sec <?php echo e($access === 'login' ? 'ml-grey' : ($access === 'course' ? 'ml-dark' : '')); ?>">
                <div class="container">
                    <div class="ml-head"><h2><?php echo e($label); ?></h2></div>
                    <div class="ml-carousel" data-carousel>
                        <button type="button" class="ml-arrow prev" data-prev aria-label="Previous"><?php echo icon('chevron-left'); ?></button>
                        <div class="ml-track" data-track>
                            <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $exam): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="ml-item"><?php echo $__env->make('site.partials.test-card', ['exam' => $exam], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                        <button type="button" class="ml-arrow next" data-next aria-label="Next"><?php echo icon('chevron-right'); ?></button>
                    </div>
                </div>
            </section>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php if(empty($rows)): ?>
            <section class="ml-sec"><div class="container"><div class="empty"><?php echo icon('timer'); ?><h3>No tests here yet</h3><p>New model tests are added every week.</p></div></div></section>
        <?php endif; ?>
    </div>

    <section class="ml-sec ml-grey">
        <div class="container">
            <div class="tx-how">
                <?php $__currentLoopData = [['Subject-wise tests', 'Separate tests for every subject and chapter, following the syllabus.'], ['Just like the real exam', 'A timer, negative marking and automatic submission when time is up.'], ['Instant results', 'See correct, wrong and skipped answers with explanations.'], ['Merit list', 'Ranked by higher marks, then fewer wrong answers, then less time.']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => [$t, $d]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div><span class="n"><?php echo e($i + 1); ?></span><h3><?php echo e($t); ?></h3><p><?php echo e($d); ?></p></div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    </section>
<?php else: ?>
    <?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Tests' => route('exams.index'), 'Search' => null], 'title' => 'Model tests', 'text' => 'Search and filter every test.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <section class="page-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
        <div class="container">
            <div class="list-toolbar">
                <div class="chips">
                    <a href="<?php echo e(route('exams.index')); ?>" class="chip <?php echo e(request('access') ? '' : 'active'); ?>">All tests</a>
                    <a href="<?php echo e(request()->fullUrlWithQuery(['access' => 'public', 'page' => null])); ?>" class="chip <?php echo e(request('access') === 'public' ? 'active' : ''); ?>">Free for everyone</a>
                    <a href="<?php echo e(request()->fullUrlWithQuery(['access' => 'login', 'page' => null])); ?>" class="chip <?php echo e(request('access') === 'login' ? 'active' : ''); ?>">Members</a>
                    <a href="<?php echo e(request()->fullUrlWithQuery(['access' => 'course', 'page' => null])); ?>" class="chip <?php echo e(request('access') === 'course' ? 'active' : ''); ?>">Course students</a>
                </div>
                <form method="GET" class="search-inline" style="max-width:420px">
                    <?php $__currentLoopData = request()->except(['q', 'subject', 'page']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($v); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php if($subjects->isNotEmpty()): ?>
                        <select name="subject" class="select" data-autosubmit style="max-width:180px"><option value="">All subjects</option><?php $__currentLoopData = $subjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(request('subject') == $id): echo 'selected'; endif; ?>><?php echo e($n); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                    <?php endif; ?>
                    <input type="search" name="q" value="<?php echo e(request('q')); ?>" class="input" placeholder="Search tests">
                    <button class="btn btn-dark"><?php echo icon('search'); ?></button>
                </form>
            </div>
            <?php if($exams->count()): ?>
                <div class="test-grid"><?php $__currentLoopData = $exams; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $exam): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.partials.test-card', ['exam' => $exam], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
                <?php echo e($exams->links()); ?>

            <?php else: ?>
                <div class="empty"><?php echo icon('timer'); ?><h3>No tests found</h3><p>Try another filter.</p></div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<section class="ml-sec">
    <div class="container grid grid-2">
        <div class="form-card">
            <h2 style="font-size:1.3rem"><?php echo icon('trophy'); ?> Find your result</h2>
            <p class="muted">Took a free test? Enter your Attempt ID and mobile number.</p>
            <a href="<?php echo e(route('exams.lookup')); ?>" class="btn btn-accent">Find result</a>
        </div>
        <div class="form-card">
            <h2 style="font-size:1.3rem"><?php echo icon('list'); ?> Recent merit lists</h2>
            <?php $__empty_1 = true; $__currentLoopData = $published; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <a href="<?php echo e(route('exams.merit', $p->slug)); ?>" class="filter-opt"><?php echo e($p->title); ?> <small><?php echo e(dhaka_date($p->result_published_at)); ?></small></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="muted mb-0">Merit lists appear here when results are published.</p>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\exams\index.blade.php ENDPATH**/ ?>