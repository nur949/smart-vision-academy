<?php $__env->startSection('body_class', 'page-home'); ?>

<?php $__env->startPush('head'); ?>
<?php if($slides->first()?->image): ?><link rel="preload" as="image" href="<?php echo e(media($slides->first()->image)); ?>"><?php endif; ?>
<?php $__env->stopPush(); ?>

<?php
    $heroTitle = __(setting('hero_title', 'Nursing admission and job preparation, now *everything in one platform*'));
    $loop5 = [
        ['play-circle', 'Class', 'Live and recorded classes with PDF lecture sheets'],
        ['pen', 'Practice', 'Chapter-wise MCQ practice with explanations'],
        ['timer', 'Exam', 'Timed model tests just like the real exam'],
        ['bar-chart', 'Analysis', 'See every mistake with the right answer'],
        ['trophy', 'Progress', 'Track your rank and improvement over time'],
    ];
    $why = [
        ['video', 'The right classes', 'Structured live and recorded classes by experienced teachers, following the exam syllabus.'],
        ['pen', 'Regular practice', 'Thousands of MCQs by subject and lecture, with practice mode and instant feedback.'],
        ['timer', 'Exams again and again', 'Weekly model tests and lecture quizzes with negative marking and a timer.'],
        ['lightbulb', 'Explanation of every mistake', 'Each question comes with a short explanation, so you learn from every wrong answer.'],
        ['trophy', 'Know your position', 'A leaderboard after every exam shows where you stand among all candidates.'],
        ['bar-chart', 'Track your progress', 'Subject-wise accuracy, weak topics and score trend in your dashboard.'],
    ];
    $questionCount = \App\Models\Question::count();
?>

<?php $__env->startSection('content'); ?>

<section class="th-hero">
    <div class="container th-hero-grid">
        <div class="th-hero-copy">
            <p class="th-eyebrow"><?php echo icon('graduation'); ?> <?php echo e(__(setting('hero_kicker', 'For nursing, midwifery and health job candidates'))); ?></p>
            <h1><?php echo accent($heroTitle); ?></h1>
            <p class="th-lead"><?php echo e(__(setting('hero_text', 'Live classes, lecture sheets, MCQ practice, model tests with leaderboards and printed books, all designed for Bangladeshi nursing and health exams.'))); ?></p>
            <div class="th-actions">
                <a href="<?php echo e(route('courses.index')); ?>" class="tbtn tbtn-green"><?php echo e(__('Explore courses')); ?> <?php echo icon('arrow-right'); ?></a>
                <a href="<?php echo e(route('exams.index')); ?>" class="tbtn tbtn-ghost"><?php echo icon('pen'); ?> <?php echo e(__('Free MCQ practice')); ?></a>
            </div>
            <ul class="th-proof">
                <?php $__currentLoopData = $stats->take(3); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><strong><?php echo e(num($st->value)); ?></strong><span><?php echo e(__($st->label)); ?></span></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
        <?php if($slides->isNotEmpty()): ?>
            <div class="th-slider" data-slider data-auto="5500" aria-roledescription="carousel" aria-label="<?php echo e(__('Offers and announcements')); ?>">
                <div class="th-slides">
                    <?php $__currentLoopData = $slides; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e($s->button_url ?: route('courses.index')); ?>" class="th-slide <?php echo e($i === 0 ? 'is-active' : ''); ?>" data-slide aria-hidden="<?php echo e($i === 0 ? 'false' : 'true'); ?>">
                            <?php if($s->image): ?><img src="<?php echo e(media($s->image)); ?>" alt="<?php echo e(__($s->title)); ?>" width="1200" height="750" <?php if($i === 0): ?> fetchpriority="high" <?php else: ?> loading="lazy" <?php endif; ?>><?php endif; ?>
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php if($slides->count() > 1): ?>
                    <div class="th-dots"><?php $__currentLoopData = $slides; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><button type="button" data-dot="<?php echo e($i); ?>" class="<?php echo e($i === 0 ? 'is-active' : ''); ?>" aria-label="<?php echo e(__('Slide')); ?> <?php echo e(num($i + 1)); ?>"></button><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>


<section class="th-loop-wrap">
    <div class="container">
        <ol class="th-loop">
            <?php $__currentLoopData = $loop5; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => [$ic, $t, $d]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li>
                    <span class="ic"><?php echo icon($ic); ?></span>
                    <strong><?php echo e(__($t)); ?></strong>
                    <small><?php echo e(__($d)); ?></small>
                </li>
                <?php if(! $loop->last): ?><li class="arr" aria-hidden="true"><?php echo icon('arrow-right'); ?></li><?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ol>
    </div>
</section>


<?php if(section_on('home_categories_show') && $groups->isNotEmpty()): ?>
    <section class="tsec">
        <div class="container">
            <div class="thead"><h2><?php echo e(__('What are you preparing for?')); ?></h2><a href="<?php echo e(route('courses.index')); ?>" class="tlink"><?php echo e(__('All courses')); ?> <?php echo icon('arrow-right'); ?></a></div>
            <div class="th-cats">
                <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('courses.index', ['category' => $g->slug])); ?>" class="th-cat" style="--c: <?php echo e($g->color ?: '#E5383B'); ?>">
                        <span class="ic"><?php echo icon($g->icon ?: 'graduation'); ?></span>
                        <span class="tx"><strong><?php echo e($g->label()); ?></strong><small><?php echo e(__(':count courses', ['count' => num($g->homeCourses->count())])); ?></small></span>
                        <?php echo icon('chevron-right', 'icon go'); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    </section>
<?php endif; ?>


<?php if(section_on('home_courses_show') && $courses->isNotEmpty()): ?>
    <section class="tsec tsec-grey">
        <div class="container">
            <div class="thead"><div><h2><?php echo e(__('Popular courses')); ?></h2><p><?php echo e(__('Live classes, recordings, lecture sheets and chapter tests in every course.')); ?></p></div><a href="<?php echo e(route('courses.index')); ?>" class="tlink"><?php echo e(__('View all')); ?> <?php echo icon('arrow-right'); ?></a></div>
            <?php echo $__env->make('site.partials.carousel', ['items' => $courses, 'type' => 'course'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </section>
<?php endif; ?>


<section class="tsec">
    <div class="container">
        <div class="thead thead-c"><h2><?php echo e(__('Why choose us')); ?></h2><p><?php echo e(__('Everything you need to prepare, from the first class to the final exam.')); ?></p></div>
        <div class="th-why">
            <?php $__currentLoopData = $why; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => [$ic, $t, $d]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="th-why-item">
                    <span class="ic"><?php echo icon($ic); ?></span>
                    <strong><?php echo e(__($t)); ?></strong>
                    <p><?php echo e(__($d)); ?></p>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</section>


<section class="tsec tsec-tight">
    <div class="container">
        <div class="th-mcq">
            <div class="tx">
                <span class="tag"><?php echo e(__('Free')); ?></span>
                <h2><?php echo e(__('Free MCQ practice, set it up your way')); ?></h2>
                <p><?php echo e(__('Pick subjects and lectures, choose the number of questions, time and negative marking, then practise with instant feedback or take a timed exam with a leaderboard.')); ?></p>
                <div class="th-actions">
                    <a href="<?php echo e(route('exams.index')); ?>" class="tbtn tbtn-white"><?php echo e(__('Start practice')); ?> <?php echo icon('arrow-right'); ?></a>
                    <a href="<?php echo e(route('exams.index', ['access' => 'public'])); ?>" class="tbtn tbtn-line"><?php echo e(__('Start an exam')); ?></a>
                </div>
            </div>
            <ul class="nums">
                <li><strong><?php echo e(num($questionCount)); ?>+</strong><span><?php echo e(__('questions with explanations')); ?></span></li>
                <li><strong><?php echo e(num($tests->count())); ?>+</strong><span><?php echo e(__('free model tests')); ?></span></li>
                <li><strong><?php echo e(num('0.25')); ?></strong><span><?php echo e(__('negative marking, like the real exam')); ?></span></li>
            </ul>
        </div>
    </div>
</section>


<?php if(section_on('home_books_show') && $books->isNotEmpty()): ?>
    <section class="tsec tsec-grey">
        <div class="container">
            <div class="thead"><div><h2><?php echo e(__('Books from our shop')); ?></h2><p><?php echo e(__('Admission books, question banks, model test books and OMR sheets. Cash on delivery across Bangladesh.')); ?></p></div><a href="<?php echo e(route('books.index')); ?>" class="tlink"><?php echo e(__('Visit the shop')); ?> <?php echo icon('arrow-right'); ?></a></div>
            <?php echo $__env->make('site.partials.carousel', ['items' => $books, 'type' => 'book'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </section>
<?php endif; ?>


<?php if(section_on('home_stories_show') && $stories->isNotEmpty()): ?>
    <?php $palette = ['#E5383B', '#5B3DF5', '#1CAB55', '#0EA5E9', '#F59E0B', '#D946EF']; $avg = round($stories->avg('rating'), 1); ?>
    <section class="tsec rv-sec">
        <div class="container">
            <div class="thead thead-c">
                <h2><?php echo e(__('Success stories')); ?></h2>
                <div class="rv-summary"><span class="score"><?php echo e(num(number_format($avg, 1))); ?></span><span class="stars" aria-hidden="true"><?php for($k = 1; $k <= 5; $k++): ?><svg viewBox="0 0 24 24" class="<?php echo e($k <= round($avg) ? 'on' : ''); ?>"><path d="M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4L2.8 9.5l6.4-.8z"/></svg><?php endfor; ?></span><span class="txt"><?php echo e(__(':count student reviews', ['count' => num($stories->count())])); ?></span></div>
            </div>
            <div class="rv" x-data="reviews" data-total="<?php echo e($stories->count()); ?>" @mouseenter="pause" @mouseleave="play" @focusin="pause" @focusout="play" @keydown.arrow-left="prev" @keydown.arrow-right="next" @touchstart.passive="touchStart" @touchend="touchEnd" @click="onClick" tabindex="0" aria-roledescription="carousel" aria-label="<?php echo e(__('Success stories')); ?>">
                <button type="button" class="rv-nav prev" @click.stop="prev" aria-label="<?php echo e(__('Previous')); ?>"><?php echo icon('chevron-left'); ?></button>
                <div class="rv-stage">
                    <?php $__currentLoopData = $stories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <figure class="rv-card" data-rv="<?php echo e($i); ?>" data-pos="<?php echo e($i === 0 ? 'center' : ($i === 1 ? 'right' : ($i === $stories->count() - 1 ? 'left' : 'hidden'))); ?>">
                            <div class="rv-photo" style="--c: <?php echo e($palette[$i % count($palette)]); ?>">
                                <?php if($s->photo): ?><img src="<?php echo e(media($s->photo)); ?>" alt="<?php echo e($s->name); ?>" loading="lazy" width="320" height="320"><?php else: ?><span><?php echo e(initials($s->name)); ?></span><?php endif; ?>
                                <i class="rv-q" aria-hidden="true">&ldquo;</i>
                            </div>
                            <div class="rv-body">
                                <div class="rv-who"><strong><?php echo e($s->name); ?></strong><?php if($s->role): ?><span><?php echo e($s->role); ?></span><?php endif; ?></div>
                                <div class="rv-stars" aria-label="<?php echo e($s->rating); ?>/5"><?php for($k = 1; $k <= 5; $k++): ?><svg viewBox="0 0 24 24" class="<?php echo e($k <= $s->rating ? 'on' : ''); ?>"><path d="M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4L2.8 9.5l6.4-.8z"/></svg><?php endfor; ?></div>
                                <blockquote class="rv-text"><?php echo e($s->quote); ?></blockquote>
                                <?php if(mb_strlen($s->quote) > 150): ?><button type="button" class="rv-more" data-more><?php echo e(__('See more')); ?></button><?php endif; ?>
                                <?php if($s->achievement): ?><div class="rv-foot"><span class="rv-ach"><?php echo icon('trophy'); ?> <?php echo e($s->achievement); ?></span></div><?php endif; ?>
                            </div>
                        </figure>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <button type="button" class="rv-nav next" @click.stop="next" aria-label="<?php echo e(__('Next')); ?>"><?php echo icon('chevron-right'); ?></button>
                <div class="rv-dots"><?php $__currentLoopData = $stories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><button type="button" data-dot="<?php echo e($i); ?>" class="<?php echo e($i === 0 ? 'on' : ''); ?>" aria-label="<?php echo e(num($i + 1)); ?>"></button><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
            </div>
        </div>
    </section>
<?php endif; ?>


<?php if(section_on('home_faculty_show') && $faculty->isNotEmpty()): ?>
    <section class="tsec tsec-grey">
        <div class="container">
            <div class="thead"><div><h2><?php echo e(__('Our teachers')); ?></h2><p><?php echo e(__('Senior nurses, educators and specialists who know the exam inside out.')); ?></p></div><a href="<?php echo e(route('about')); ?>" class="tlink"><?php echo e(__('About us')); ?> <?php echo icon('arrow-right'); ?></a></div>
            <div class="th-teachers">
                <?php $__currentLoopData = $faculty; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="th-teacher">
                        <div class="ph"><?php if($f->photo): ?><img src="<?php echo e(media($f->photo)); ?>" alt="<?php echo e($f->name); ?>" loading="lazy" width="400" height="440"><?php else: ?><span><?php echo e(initials($f->name)); ?></span><?php endif; ?></div>
                        <strong><?php echo e($f->name); ?></strong>
                        <span><?php echo e($f->designation); ?></span>
                        <?php if($f->qualification): ?><small><?php echo e($f->qualification); ?></small><?php endif; ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    </section>
<?php endif; ?>


<?php if(section_on('home_app_show')): ?>
    <section class="tsec">
        <div class="container">
            <div class="th-app">
                <div class="tx">
                    <h2><?php echo e(__('Learn anywhere with our app')); ?></h2>
                    <p><?php echo e(__('Classes, MCQ practice, exams and book orders on your phone. Log in with the same mobile number you use on the website.')); ?></p>
                    <ul class="pts">
                        <li><?php echo icon('check-circle'); ?> <?php echo e(__('Watch classes even on slow internet')); ?></li>
                        <li><?php echo icon('check-circle'); ?> <?php echo e(__('Get class and result notifications')); ?></li>
                        <li><?php echo icon('check-circle'); ?> <?php echo e(__('Practise MCQs anytime')); ?></li>
                    </ul>
                    <div class="th-stores">
                        <?php if(setting('app_android_url')): ?>
                            <a href="<?php echo e(setting('app_android_url')); ?>" target="_blank" rel="noopener" class="store"><?php echo icon('smartphone'); ?><span><small><?php echo e(__('Get it on')); ?></small><b>Google Play</b></span></a>
                        <?php else: ?>
                            <span class="store"><?php echo icon('smartphone'); ?><span><small><?php echo e(__('Coming soon on')); ?></small><b>Google Play</b></span></span>
                        <?php endif; ?>
                        <span class="store"><?php echo icon('smartphone'); ?><span><small><?php echo e(__('Coming soon on')); ?></small><b>App Store</b></span></span>
                    </div>
                </div>
                <div class="th-phone" aria-hidden="true">
                    <div class="screen">
                        <div class="bar"><small><?php echo e(__('Good evening')); ?></small><strong><?php echo e(__('My courses')); ?></strong></div>
                        <?php $__currentLoopData = $courses->take(3); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="row"><?php if($c->thumbnail): ?><img src="<?php echo e(media($c->thumbnail)); ?>" alt="" loading="lazy" width="60" height="38"><?php endif; ?><span><?php echo e(\Illuminate\Support\Str::limit($c->title, 30)); ?><small><?php echo e(__(':count classes', ['count' => num($c->class_count ?? 0)])); ?></small></span></div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <div class="live"><?php echo icon('live'); ?> <?php echo e(__('Live class tonight at 8 PM')); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\home.blade.php ENDPATH**/ ?>