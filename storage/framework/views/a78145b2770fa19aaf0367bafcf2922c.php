<?php $__env->startSection('title', $course->meta_title ?: $course->title); ?>
<?php $__env->startSection('description', $course->meta_description ?: ($course->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($course->description), 160))); ?>
<?php $__env->startSection('og_image', media($course->thumbnail) ?? ''); ?>
<?php $__env->startSection('body_class', 'has-mobile-cta'); ?>

<?php
    $active = $enrollment && $enrollment->grantsAccess();
    $lessonTotal = $course->modules->sum(fn ($m) => $m->lessons->count());
    $off = $course->hasDiscount() ? round((1 - $course->price() / max(1, $course->fee)) * 100) : 0;
    $features = $course->features ?: array_values(array_filter([
        $course->class_count ? __(':n live classes', ['n' => num($course->class_count)]) : null,
        $course->exam_count ? __(':n exams and quizzes', ['n' => num($course->exam_count)]) : null,
        __('PDF lecture sheets'),
        __('Model tests with leaderboard'),
        $course->bundledBook ? __('Printed book: :t', ['t' => $course->bundledBook->title]) : null,
        __('Recorded classes to watch anytime'),
        $course->access_days ? __('Access for :n days', ['n' => num($course->access_days)]) : null,
    ]));
    $outcomes = $course->outcomes ?: ($course->benefits ?: []);
    $teachers = collect([$course->instructor])->merge($course->openBatches->pluck('instructor'))->filter()->unique('id');
    $ldJson = ['@context' => 'https://schema.org', '@type' => 'Course', 'name' => $course->title, 'description' => \Illuminate\Support\Str::limit(strip_tags($course->excerpt ?: $course->description), 300), 'provider' => ['@type' => 'Organization', 'name' => setting('site_name', 'Smart Vision Academy'), 'sameAs' => url('/')], 'offers' => ['@type' => 'Offer', 'price' => (string) $course->price(), 'priceCurrency' => 'BDT', 'availability' => 'https://schema.org/InStock', 'url' => $course->url()]];
    if ($rating) {
        $ldJson['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $rating, 'reviewCount' => $reviews->count()];
    }
?>

<?php $__env->startPush('head'); ?>
<script type="application/ld+json" nonce="<?php echo e($cspNonce ?? ''); ?>"><?php echo json_encode($ldJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<section class="tc-hero <?php echo e($course->heroImage() ? 'has-photo' : ''); ?>" <?php if($course->heroImage()): ?> style="--hero-img: url('<?php echo e($course->heroImage()); ?>')" <?php endif; ?>>
    <div class="container tc-hero-in">
        <nav class="tl-crumbs light" aria-label="Breadcrumb"><a href="<?php echo e(route('home')); ?>"><?php echo e(__('Home')); ?></a> <?php echo icon('chevron-right'); ?> <a href="<?php echo e(route('courses.index')); ?>"><?php echo e(__('All courses')); ?></a><?php if($course->category): ?> <?php echo icon('chevron-right'); ?> <a href="<?php echo e(route('courses.index', ['category' => $course->category->slug])); ?>"><?php echo e($course->category->label()); ?></a><?php endif; ?></nav>
        <h1><?php echo e($course->title); ?></h1>
        <?php if($course->excerpt): ?><p><?php echo e($course->excerpt); ?></p><?php endif; ?>
        <div class="tc-meta">
            <?php if($rating): ?><span class="rate"><?php echo icon('star'); ?> <?php echo e(num(number_format($rating, 1))); ?> <small>(<?php echo e(__(':count reviews', ['count' => num($reviews->count())])); ?>)</small></span><?php endif; ?>
            <?php if($enrolledCount >= 5): ?><span><?php echo icon('users'); ?> <?php echo e(__(':count students enrolled', ['count' => num($enrolledCount)])); ?></span><?php endif; ?>
            <?php if($course->duration): ?><span><?php echo icon('clock'); ?> <?php echo e(local_duration($course->duration)); ?></span><?php endif; ?>
        </div>
    </div>
</section>

<section class="tc-body">
    <div class="container tc-grid">
        <div class="tc-main">
            <?php if($course->description): ?>
                <div class="tc-block">
                    <h2><?php echo e(__('About the course')); ?></h2>
                    <div class="rm" x-data="readMore" :class="stateClass">
                        <div class="rm-body prose" x-ref="body" id="about-text"><?php echo $course->description; ?></div>
                        <button type="button" class="rm-btn" x-show="tall" @click="toggle" :aria-expanded="expanded" aria-controls="about-text">
                            <span x-show="isClosed"><?php echo e(__('See more')); ?></span><span x-show="open"><?php echo e(__('See less')); ?></span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <?php if($teachers->isNotEmpty()): ?>
                <div class="tc-block">
                    <h2><?php echo e(__('Course instructors')); ?></h2>
                    <div class="tc-teachers">
                        <?php $__currentLoopData = $teachers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="tc-teacher">
                                <span class="av"><?php if($t->avatar): ?><img src="<?php echo e(media($t->avatar)); ?>" alt="<?php echo e($t->name); ?>" loading="lazy" width="64" height="64"><?php else: ?><?php echo e(initials($t->name)); ?><?php endif; ?></span>
                                <div><strong><?php echo e($t->name); ?></strong><?php if($t->designation): ?><span><?php echo e($t->designation); ?></span><?php endif; ?> <?php if($t->bio): ?><small><?php echo e(\Illuminate\Support\Str::limit($t->bio, 120)); ?></small><?php endif; ?></div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if($outcomes): ?>
                <div class="tc-block">
                    <h2><?php echo e(__('What you will learn')); ?></h2>
                    <ul class="tc-learn"><?php $__currentLoopData = $outcomes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo icon('check'); ?> <span><?php echo e($o); ?></span></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
                </div>
            <?php endif; ?>

            <?php if($course->modules->isNotEmpty()): ?>
                <div class="tc-block">
                    <h2><?php echo e(__('Course content')); ?></h2>
                    <p class="tc-sub"><?php echo e(__(':m sections · :l lectures', ['m' => num($course->modules->count()), 'l' => num($lessonTotal)])); ?></p>
                    <div class="tc-acc">
                        <?php $__currentLoopData = $course->modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mi => $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <details <?php if($mi === 0): ?> open <?php endif; ?>>
                                <summary><span class="t"><?php echo e($m->subject?->name ? $m->subject->name.': ' : ''); ?><?php echo e($m->title); ?></span><span class="c"><?php echo e(__(':count lectures', ['count' => num($m->lessons->count())])); ?></span><?php echo icon('chevron-down', 'icon caret'); ?></summary>
                                <ol>
                                    <?php $__currentLoopData = $m->lessons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <li><?php echo icon($l->typeIcon()); ?><span><?php echo e($l->title); ?></span><?php if($l->is_preview && $l->video_url): ?><b class="pv"><?php echo e(__('Preview')); ?></b><?php else: ?><?php echo icon('lock', 'icon lk'); ?><?php endif; ?></li>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </ol>
                            </details>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if($course->syllabus): ?>
                <div class="tc-block"><h2><?php echo e(__('Syllabus')); ?></h2><div class="prose"><?php echo $course->syllabus; ?></div></div>
            <?php endif; ?>

            <?php if($course->eligibility): ?>
                <div class="tc-block"><h2><?php echo e(__('Who can join')); ?></h2><p><?php echo e($course->eligibility); ?></p></div>
            <?php endif; ?>

            <?php if($course->faqs): ?>
                <div class="tc-block">
                    <h2><?php echo e(__('Frequently asked questions')); ?></h2>
                    <div class="faq-list"><?php $__currentLoopData = $course->faqs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><details><summary><?php echo e($f['label']); ?> <?php echo icon('plus'); ?></summary><div class="answer"><?php echo e($f['value']); ?></div></details><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
                </div>
            <?php endif; ?>

            <div class="tc-block" id="reviews">
                <h2><?php echo e(__('Student reviews')); ?></h2>
                <?php if($rating): ?>
                    <div class="tc-rating"><strong><?php echo e(num(number_format($rating, 1))); ?></strong><span class="stars"><?php for($k = 1; $k <= 5; $k++): ?><?php echo icon('star', 'icon '.($k <= round($rating) ? 'on' : '')); ?><?php endfor; ?></span><small><?php echo e(__(':count reviews', ['count' => num($reviews->count())])); ?></small></div>
                <?php endif; ?>
                <?php $__empty_1 = true; $__currentLoopData = $reviews; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="tc-review"><span class="av"><?php echo e(initials($r->name)); ?></span><div><strong><?php echo e($r->name); ?></strong><span class="stars"><?php for($k = 1; $k <= 5; $k++): ?><?php echo icon('star', 'icon '.($k <= $r->rating ? 'on' : '')); ?><?php endfor; ?></span><p><?php echo e($r->body); ?></p><small><?php echo e(local_date($r->created_at)); ?></small></div></div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="tc-sub"><?php echo e(__('No reviews yet.')); ?></p>
                <?php endif; ?>
                <?php if($enrollment && in_array($enrollment->status, ['approved', 'completed', 'expired'], true)): ?>
                    <form method="POST" action="<?php echo e(route('courses.review', $course->slug)); ?>" class="tc-review-form">
                        <?php echo csrf_field(); ?>
                        <h3><?php echo e($myReview ? __('Update your review') : __('Write a review')); ?></h3>
                        <div class="tc-stars-pick"><?php for($k = 5; $k >= 1; $k--): ?><input type="radio" name="rating" id="rt<?php echo e($k); ?>" value="<?php echo e($k); ?>" <?php if(($myReview->rating ?? 5) == $k): echo 'checked'; endif; ?>><label for="rt<?php echo e($k); ?>" title="<?php echo e($k); ?>"><?php echo icon('star'); ?></label><?php endfor; ?></div>
                        <textarea class="textarea" name="body" required minlength="10" maxlength="1000" placeholder="<?php echo e(__('How did this course help you?')); ?>"><?php echo e(old('body', $myReview->body ?? '')); ?></textarea>
                        <button class="tbtn tbtn-green"><?php echo e(__('Submit review')); ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <aside class="tc-side">
            <div class="tc-card">
                <div class="media"><?php if($course->thumbnail): ?><img src="<?php echo e(media($course->thumbnail)); ?>" alt="<?php echo e($course->title); ?>" width="600" height="375"><?php endif; ?></div>
                <div class="body">
                    <div class="tc-price">
                        <?php if($course->isFree()): ?>
                            <strong class="free"><?php echo e(__('Free')); ?></strong>
                        <?php else: ?>
                            <strong><?php echo e(money($course->price())); ?></strong>
                            <?php if($course->hasDiscount()): ?><del><?php echo e(money($course->fee)); ?></del><span class="off"><?php echo e(num($off)); ?>% <?php echo e(__('OFF')); ?></span><?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <?php if($active): ?>
                        <a href="<?php echo e(route('student.courses.show', $enrollment)); ?>" class="tbtn tbtn-green tc-cta"><?php echo icon('play-circle'); ?> <?php echo e(__('Go to course content')); ?></a>
                        <?php if($course->whatsapp_group_url): ?><a href="<?php echo e($course->whatsapp_group_url); ?>" target="_blank" rel="noopener" class="tbtn tc-wa"><?php echo icon('whatsapp'); ?> <?php echo e(__('Join the WhatsApp group')); ?></a><?php endif; ?>
                    <?php elseif($enrollment && $enrollment->isEditable()): ?>
                        <div class="alert alert-warn small mb-2"><?php echo e(__('Your application :no is :status.', ['no' => $enrollment->enrollment_no, 'status' => __(strtolower($enrollment->statusLabel()))])); ?></div>
                        <a href="<?php echo e(route('student.enrollments.edit', $enrollment)); ?>" class="tbtn tbtn-ghostdark tc-cta"><?php echo e(__('View application')); ?></a>
                    <?php elseif($course->isOpen()): ?>
                        <a href="<?php echo e(route('courses.enroll', $course->slug)); ?>" class="tbtn tbtn-green tc-cta"><?php echo e($course->isFree() ? __('Join for free') : __('Enroll now')); ?> <?php echo icon('arrow-right'); ?></a>
                    <?php else: ?>
                        <button class="tbtn tc-cta" disabled><?php echo e(__('Admission closed')); ?></button>
                    <?php endif; ?>
                    <?php if($enrolledCount >= 5): ?><p class="tc-enrolled"><?php echo icon('users'); ?> <?php echo e(__(':count students enrolled', ['count' => num($enrolledCount)])); ?></p><?php endif; ?>

                    <h4><?php echo e(__('This course includes')); ?></h4>
                    <ul class="tc-feat"><?php $__currentLoopData = $features; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ft): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo icon('check-circle'); ?> <?php echo e($ft); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>

                    <?php if(setting('phone')): ?>
                        <a href="tel:<?php echo e(preg_replace('/[^\d+]/', '', setting('phone'))); ?>" class="tc-help"><?php echo icon('phone'); ?><span><small><?php echo e(__('Call for details')); ?></small><b><?php echo e(setting('phone')); ?></b></span></a>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>
</section>

<div class="mobile-cta">
    <div class="price"><?php if($course->isFree()): ?><strong class="free"><?php echo e(__('Free')); ?></strong><?php else: ?><strong><?php echo e(money($course->price())); ?></strong><?php if($course->hasDiscount()): ?><del><?php echo e(money($course->fee)); ?></del><?php endif; ?> <?php endif; ?></div>
    <?php if($active): ?>
        <a href="<?php echo e(route('student.courses.show', $enrollment)); ?>" class="tbtn tbtn-green"><?php echo e(__('Course content')); ?></a>
    <?php elseif($course->isOpen() && ! ($enrollment && $enrollment->isEditable())): ?>
        <a href="<?php echo e(route('courses.enroll', $course->slug)); ?>" class="tbtn tbtn-green"><?php echo e(__('Enroll now')); ?></a>
    <?php endif; ?>
</div>

<?php if($related->isNotEmpty()): ?>
    <section class="tsec tsec-grey">
        <div class="container">
            <div class="thead"><h2><?php echo e(__('Related courses')); ?></h2></div>
            <?php echo $__env->make('site.partials.carousel', ['items' => $related, 'type' => 'course'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </section>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/courses/show.blade.php ENDPATH**/ ?>