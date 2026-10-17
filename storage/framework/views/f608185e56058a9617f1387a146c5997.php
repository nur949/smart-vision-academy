<?php $__env->startSection('body_class', 'page-home'); ?>

<?php $__env->startPush('head'); ?>
<?php if($slides->first()?->image): ?><link rel="preload" as="image" href="<?php echo e(media($slides->first()->image)); ?>"><?php endif; ?>
<?php $__env->stopPush(); ?>

<?php
    $heroTitle = __(setting('hero_title', 'Nursing admission and job preparation, now *everything in one platform*'));
    $phone = setting('phone');
    $nextBatch = $batches->first(fn ($b) => $b->start_date);
    $heroPoints = $batches->pluck('course')->filter()->merge($courses)->unique('id')->take(4)->values();
    $L = is_bn() ? ['ক', 'খ', 'গ', 'ঘ', 'ঙ', 'চ'] : \App\Models\Question::LETTERS;
    $notesList = [
        __('Every class follows the exam syllabus, chapter by chapter. Nothing extra, nothing missing.'),
        __('After each lecture there is a short quiz. Every question has a written explanation.'),
        __('Every week a full model test, then a merit list, so you always know where you stand.'),
    ];
?>

<?php $__env->startSection('content'); ?>

<section class="hv">
    <div class="container hv-grid">
        <div class="hv-copy">
            <p class="hv-kicker"><?php echo e(__(setting('hero_kicker', 'For nursing, midwifery and health job candidates'))); ?></p>
            <h1><?php echo accent($heroTitle); ?></h1>
            <?php if($heroPoints->isNotEmpty()): ?>
                <ul class="hv-list">
                    <?php $__currentLoopData = $heroPoints; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6l2.7 6 6.5.6-4.9 4.3 1.4 6.4L12 16.6l-5.7 3.3 1.4-6.4-4.9-4.3 6.5-.6z"/></svg><a href="<?php echo e(route('courses.show', $p->slug)); ?>"><?php echo e($p->title); ?></a></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            <?php else: ?>
                <p class="hv-lead"><?php echo e(__(setting('hero_text', 'Live classes, lecture sheets, MCQ practice, model tests with leaderboards and printed books, all designed for Bangladeshi nursing and health exams.'))); ?></p>
            <?php endif; ?>
            <div class="th-actions">
                <a href="<?php echo e(route('courses.index')); ?>" class="tbtn tbtn-red"><?php echo e(__('Explore courses')); ?> <?php echo icon('arrow-right'); ?></a>
                <a href="<?php echo e(route('practice.index')); ?>" class="tbtn tbtn-ghostdark"><?php echo e(__('Free MCQ practice')); ?></a>
            </div>
            <?php if($phone): ?><p class="hv-call"><?php echo e(__('Questions about admission? Call')); ?> <a href="tel:<?php echo e(preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo e($phone); ?></a></p><?php endif; ?>
        </div>
        <div class="hv-media"><?php echo $__env->make('site.partials.hero-art', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    </div>
</section>


<?php if($slides->isNotEmpty()): ?>
<section class="hv-offers">
    <div class="container">
    <?php if($slides->isNotEmpty()): ?>
        <div class="hb" data-slider data-auto="6500" aria-roledescription="carousel" aria-label="<?php echo e(__('Offers and announcements')); ?>">
            <div class="hb-track">
                <?php $__currentLoopData = $slides; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $c = $s->course;
                        $url = $s->button_url ?: ($c ? route('courses.show', $c->slug) : route('courses.index'));
                        $meta = $c ? array_filter([
                            $c->class_count ? __(':n classes', ['n' => num($c->class_count)]) : null,
                            $c->exam_count ? __(':n exams', ['n' => num($c->exam_count)]) : null,
                            $c->duration ? local_duration($c->duration) : null,
                        ]) : [];
                    ?>
                    <?php if(($s->layout ?? 'image') === 'card'): ?>
                        <a href="<?php echo e($url); ?>" class="hb-card <?php echo e($i === 0 ? 'is-active' : ''); ?>" data-slide aria-hidden="<?php echo e($i === 0 ? 'false' : 'true'); ?>" style="--c: <?php echo e($s->color ?: '#C62F33'); ?>">
                            <span class="hb-text">
                                <?php if($s->tag): ?><span class="hb-tag"><?php echo e($s->tag); ?></span><?php endif; ?>
                                <strong class="hb-title"><?php echo e($s->title); ?></strong>
                                <?php if($s->subtitle): ?><span class="hb-sub"><?php echo e($s->subtitle); ?></span><?php endif; ?>
                                <?php if($meta): ?><span class="hb-meta"><?php echo e(implode(' · ', $meta)); ?></span><?php endif; ?>
                                <span class="hb-foot">
                                    <?php if($c): ?>
                                        <span class="hb-price"><?php if($c->isFree()): ?><?php echo e(__('Free')); ?><?php else: ?><?php echo e(money($c->price())); ?><?php if($c->hasDiscount()): ?><del><?php echo e(money($c->fee)); ?></del><?php endif; ?> <?php endif; ?></span>
                                    <?php endif; ?>
                                    <span class="hb-btn"><?php echo e($s->button_text ?: __('See details')); ?> <?php echo icon('arrow-right'); ?></span>
                                </span>
                            </span>
                            <?php if($s->image): ?><span class="hb-photo"><img src="<?php echo e(media($s->image)); ?>" alt="" width="640" height="640" <?php if($i === 0): ?> fetchpriority="high" <?php else: ?> loading="lazy" <?php endif; ?>></span><?php endif; ?>
                        </a>
                    <?php else: ?>
                        <a href="<?php echo e($url); ?>" class="hb-card hb-image <?php echo e($i === 0 ? 'is-active' : ''); ?>" data-slide aria-hidden="<?php echo e($i === 0 ? 'false' : 'true'); ?>">
                            <?php if($s->image): ?><img src="<?php echo e(media($s->image)); ?>" alt="<?php echo e($s->title); ?>" width="1200" height="750" <?php if($i === 0): ?> fetchpriority="high" <?php else: ?> loading="lazy" <?php endif; ?>><?php endif; ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <?php if($slides->count() > 1): ?>
                <div class="hb-nav">
                    <button type="button" data-prev aria-label="<?php echo e(__('Previous')); ?>"><?php echo icon('chevron-left'); ?></button>
                    <span class="hb-dots"><?php $__currentLoopData = $slides; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><button type="button" data-dot="<?php echo e($i); ?>" class="<?php echo e($i === 0 ? 'is-active' : ''); ?>" aria-label="<?php echo e(__('Slide')); ?> <?php echo e(num($i + 1)); ?>"></button><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></span>
                    <button type="button" data-next aria-label="<?php echo e(__('Next')); ?>"><?php echo icon('chevron-right'); ?></button>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    </div>
</section>
<?php endif; ?>


<?php if($ticker->isNotEmpty()): ?>
    <section class="hm-notice">
        <div class="container hm-notice-in">
            <strong><?php echo e(__('Notice')); ?></strong>
            <ul>
                <?php $__currentLoopData = $ticker->take(3); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><a href="<?php echo e(route('notices.show', $n->slug)); ?>"><?php echo e($n->title); ?></a></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
            <a href="<?php echo e(route('notices.index')); ?>" class="hm-more"><?php echo e(__('All notices')); ?></a>
        </div>
    </section>
<?php endif; ?>


<?php if(section_on('home_categories_show') && $groups->isNotEmpty()): ?>
    <?php
        $liveCats = $groups->filter(fn ($g) => $g->homeCourses->isNotEmpty());
        $soonCats = $groups->filter(fn ($g) => $g->homeCourses->isEmpty());
    ?>
    <section class="tsec">
        <div class="container">
            <div class="hm-head"><h2><?php echo e(__('What are you preparing for?')); ?></h2><a href="<?php echo e(route('courses.index')); ?>"><?php echo e(__('All courses')); ?></a></div>
            <div class="hc-grid">
                <?php $__currentLoopData = $liveCats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $pic = $g->homeCourses->first(fn ($c) => $c->thumbnail)?->thumbnail; $n = $g->homeCourses->count(); ?>
                    <a href="<?php echo e(route('courses.index', ['category' => $g->slug])); ?>" class="hc">
                        <span class="hc-pic"><?php if($pic): ?><img src="<?php echo e(media($pic)); ?>" alt="" loading="lazy" width="400" height="250"><?php endif; ?></span>
                        <span class="hc-txt"><strong><?php echo e($g->label()); ?></strong><small><?php echo e(__(':count courses', ['count' => num($n)])); ?></small></span>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <?php if($soonCats->isNotEmpty()): ?>
                <p class="hc-soon"><b><?php echo e(__('Coming soon')); ?>:</b> <?php echo e($soonCats->map->label()->implode(', ')); ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>


<?php if(section_on('home_courses_show') && $courses->isNotEmpty()): ?>
    <section class="tsec tsec-grey">
        <div class="container">
            <div class="hm-head"><h2><?php echo e(__('Popular courses')); ?></h2><a href="<?php echo e(route('courses.index')); ?>"><?php echo e(__('View all')); ?></a></div>
            <?php echo $__env->make('site.partials.carousel', ['items' => $courses, 'type' => 'course'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </section>
<?php endif; ?>


<?php if($batches->isNotEmpty() || $tests->isNotEmpty()): ?>
    <section class="tsec">
        <div class="container hm-two">
            <?php if($batches->isNotEmpty()): ?>
                <div>
                    <h2 class="hm-h2"><?php echo e(__('Admission open')); ?></h2>
                    <ul class="hm-rows">
                        <?php $__currentLoopData = $batches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li>
                                <span class="d"><?php if($b->start_date): ?><b><?php echo e(local_date($b->start_date, 'd')); ?></b><?php echo e(local_date($b->start_date, 'M')); ?><?php else: ?><b>-</b><?php endif; ?></span>
                                <a href="<?php echo e(route('courses.show', $b->course->slug)); ?>"><strong><?php echo e($b->course->title); ?></strong><small><?php echo e($b->name); ?><?php if($b->schedule): ?> · <?php echo e($b->schedule); ?><?php endif; ?></small></a>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endif; ?>
            <?php if($tests->isNotEmpty()): ?>
                <div>
                    <h2 class="hm-h2"><?php echo e(__('Free model tests')); ?></h2>
                    <ul class="hm-rows">
                        <?php $__currentLoopData = $tests->take(4); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $x): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li>
                                <span class="d"><b><?php echo e(num($x->questions_count)); ?></b><?php echo e(__('Qs')); ?></span>
                                <a href="<?php echo e(route('exams.show', $x->slug)); ?>"><strong><?php echo e($x->title); ?></strong><small><?php echo e(__(':n min', ['n' => num($x->duration_minutes)])); ?><?php if((float) $x->negative_mark > 0): ?> · <?php echo e(__('Negative -:n', ['n' => num((float) $x->negative_mark)])); ?><?php endif; ?></small></a>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                    <a href="<?php echo e(route('exams.index')); ?>" class="hm-more"><?php echo e(__('All model tests')); ?></a>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>


<?php if($sampleQ): ?>
    <section class="tsec tsec-grey">
        <div class="container hm-try">
            <div class="hm-try-copy">
                <h2 class="hm-h2"><?php echo e(__('Try one question')); ?></h2>
                <p><?php echo e(__('This is how practice works here. Pick an answer and you see the right one with a short explanation. Build a set of your own with the subjects, number of questions and time you want.')); ?></p>
                <a href="<?php echo e(route('practice.index')); ?>" class="tbtn tbtn-purple"><?php echo e(__('Build a practice set')); ?></a>
            </div>
            <div class="hm-q" data-sample data-correct="<?php echo e((int) $sampleQ->correct_option); ?>">
                <small><?php echo e($sampleQ->subject?->label()); ?><?php if($sampleQ->topic): ?> · <?php echo e($sampleQ->topic); ?><?php endif; ?></small>
                <p class="q"><?php echo e($sampleQ->question); ?></p>
                <div class="opts">
                    <?php $__currentLoopData = $sampleQ->options ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $oi => $opt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <button type="button" data-opt="<?php echo e($oi); ?>"><span><?php echo e($L[$oi] ?? $oi + 1); ?></span><?php echo e($opt); ?></button>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <p class="ex" data-ex hidden><?php echo e($sampleQ->explanation); ?></p>
            </div>
        </div>
    </section>
<?php endif; ?>


<section class="tsec">
    <div class="container hm-note">
        <div>
            <h2 class="hm-h2"><?php echo e(__(setting('home_note_title', 'How we teach'))); ?></h2>
            <p><?php echo e(__(setting('home_note_text', 'Most of our students study while working a shift or living far from Dhaka. So we keep classes short, put every class online the same night, and make sure a student who misses a week can still catch up from the recordings and lecture sheets.'))); ?></p>
            <p class="sign"><?php echo e(__('Smart Vision Academy team')); ?></p>
        </div>
        <ol>
            <?php $__currentLoopData = $notesList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($t); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ol>
    </div>
</section>


<?php if(section_on('home_books_show') && $books->isNotEmpty()): ?>
    <section class="tsec tsec-grey">
        <div class="container">
            <div class="hm-head"><h2><?php echo e(__('Books from our shop')); ?></h2><a href="<?php echo e(route('books.index')); ?>"><?php echo e(__('Visit the shop')); ?></a></div>
            <?php echo $__env->make('site.partials.carousel', ['items' => $books, 'type' => 'book'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </section>
<?php endif; ?>


<?php if(section_on('home_stories_show') && $stories->isNotEmpty()): ?>
    <section class="tsec">
        <div class="container">
            <div class="hm-head"><h2><?php echo e(__('From our students')); ?></h2></div>
            <div class="hm-quotes">
                <?php $__currentLoopData = $stories->take(6); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <figure>
                        <blockquote><?php echo e($s->quote); ?></blockquote>
                        <figcaption>
                            <?php if($s->photo): ?><img src="<?php echo e(media($s->photo)); ?>" alt="" loading="lazy" width="40" height="40"><?php else: ?><span class="av"><?php echo e(initials($s->name)); ?></span><?php endif; ?>
                            <span><strong><?php echo e($s->name); ?></strong><?php echo e($s->achievement ?: $s->role); ?></span>
                        </figcaption>
                    </figure>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    </section>
<?php endif; ?>


<?php if(section_on('home_faculty_show') && $faculty->isNotEmpty()): ?>
    <section class="tsec tsec-grey">
        <div class="container">
            <div class="hm-head"><h2><?php echo e(__('Our teachers')); ?></h2><a href="<?php echo e(route('about')); ?>"><?php echo e(__('About us')); ?></a></div>
            <div class="hm-teachers">
                <?php $__currentLoopData = $faculty; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div>
                        <?php if($f->photo): ?><img src="<?php echo e(media($f->photo)); ?>" alt="<?php echo e($f->name); ?>" loading="lazy" width="72" height="72"><?php else: ?><span class="av"><?php echo e(initials($f->name)); ?></span><?php endif; ?>
                        <span><strong><?php echo e($f->name); ?></strong><em><?php echo e($f->designation); ?></em><?php if($f->qualification): ?><small><?php echo e($f->qualification); ?></small><?php endif; ?></span>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    </section>
<?php endif; ?>


<?php if(section_on('home_app_show') && setting('app_android_url')): ?>
    <section class="hm-app">
        <div class="container hm-app-in">
            <p><strong><?php echo e(__('Mobile app')); ?></strong> <?php echo e(setting('app_android_url') ? __('Classes, practice and results on your phone.') : __('We are building the Android app. Until then the website works fully on your phone.')); ?></p>
            <?php if(setting('app_android_url')): ?><a href="<?php echo e(setting('app_android_url')); ?>" target="_blank" rel="noopener" class="tbtn tbtn-ghostdark">Google Play</a><?php endif; ?>
        </div>
    </section>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script nonce="<?php echo e($cspNonce ?? ''); ?>">
(function () {
    var box = document.querySelector('[data-sample]');
    if (!box) return;
    var right = parseInt(box.dataset.correct, 10);
    box.querySelectorAll('[data-opt]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (box.classList.contains('done')) return;
            box.classList.add('done');
            var pick = parseInt(b.dataset.opt, 10);
            box.querySelectorAll('[data-opt]').forEach(function (o) {
                var v = parseInt(o.dataset.opt, 10);
                if (v === right) o.classList.add('right');
                else if (v === pick) o.classList.add('wrong');
                o.disabled = true;
            });
            box.querySelector('[data-ex]').hidden = false;
        });
    });
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/home.blade.php ENDPATH**/ ?>