<?php $__env->startSection('title', 'About us'); ?>
<?php $__env->startSection('description', setting('about_intro', 'Smart Vision Academy connects nursing coaching, online examinations and publications in one platform.')); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['About' => null], 'kicker' => 'About Smart Vision Academy', 'title' => setting('about_title', 'An academy built *by nurses, for nurses*'), 'text' => setting('about_intro', 'Institution, coaching and publications working together so every nursing and midwifery student can prepare with confidence.')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="section">
    <div class="container split">
        <div data-reveal>
            <div class="media-frame">
                <?php if(setting('about_image')): ?><img src="<?php echo e(media(setting('about_image'))); ?>" alt="Smart Vision Academy"><?php else: ?><?php echo icon('graduation', 'icon art-icon'); ?><?php endif; ?>
            </div>
        </div>
        <div>
            <span class="kicker">Who we are</span>
            <div class="prose"><?php echo setting('about_body', '<p>Smart Vision Academy prepares nursing and midwifery students for admission tests, BNMC licensing, government and private recruitment, and year-wise academic exams.</p><p>Our coaching, online examinations and Smart Vision Publications share one platform, so a student can join a batch, practise with model tests, order the right books and get supplementary material from a QR code in the book.</p>'); ?></div>
            <div class="mv-grid mt-3">
                <div class="mv"><h3><?php echo icon('target'); ?> Mission</h3><p class="mb-0"><?php echo e(setting('about_mission', 'Make quality exam preparation affordable and reachable for every nursing student in Bangladesh.')); ?></p></div>
                <div class="mv"><h3><?php echo icon('eye'); ?> Vision</h3><p class="mb-0"><?php echo e(setting('about_vision', 'A trusted national platform for nursing education, careers and research.')); ?></p></div>
            </div>
        </div>
    </div>
</section>

<?php if($stats->isNotEmpty()): ?>
    <section class="section-sm"><div class="container"><div class="stats-band">
        <?php $__currentLoopData = $stats->take(4); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="stat"><span class="s-icon"><?php echo icon($s->icon ?: 'chart'); ?></span><div><strong><?php echo e($s->value); ?></strong><span><?php echo e($s->label); ?></span></div></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div></div></section>
<?php endif; ?>

<?php if(setting('chairman_message')): ?>
    <section class="section">
        <div class="container">
            <div class="chairman" data-reveal>
                <div class="pic"><?php if(setting('chairman_photo')): ?><img src="<?php echo e(media(setting('chairman_photo'))); ?>" alt="<?php echo e(setting('chairman_name')); ?>"><?php else: ?><?php echo icon('user'); ?><?php endif; ?></div>
                <div>
                    <span class="kicker">Message from the Chairman</span>
                    <blockquote style="margin:0 0 1rem;font-size:1.12rem;color:var(--ink);line-height:1.7"><?php echo nl2br(e(setting('chairman_message'))); ?></blockquote>
                    <?php ($chair = trim((string) setting('chairman_name'))); ?><strong style="color:var(--ink)"><?php echo e($chair !== '' && ! str_starts_with(strtolower($chair), 'chairman') ? $chair : setting('site_name', 'Smart Vision Academy')); ?></strong><div class="small muted">Chairman, <?php echo e(setting('site_name', 'Smart Vision Academy')); ?></div>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php $__currentLoopData = \App\Models\TeamMember::GROUPS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php if($team->has($key)): ?>
        <section class="section <?php echo e($loop->odd ? 'section-soft' : ''); ?>">
            <div class="container">
                <div class="section-head"><h2><?php echo e($label === 'Faculty / instructor' ? 'Our faculty' : \Illuminate\Support\Str::plural($label)); ?></h2></div>
                <div class="faculty-grid" data-reveal-stagger>
                    <?php $__currentLoopData = $team[$key]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="faculty">
                            <div class="faculty-photo"><?php if($f->photo): ?><img src="<?php echo e(media($f->photo)); ?>" alt="<?php echo e($f->name); ?>" loading="lazy"><?php else: ?><?php echo e(initials($f->name)); ?><?php endif; ?></div>
                            <h3><?php echo e($f->name); ?></h3><div class="role"><?php echo e($f->designation); ?></div>
                            <?php if($f->qualification): ?><div class="qual"><?php echo e($f->qualification); ?></div><?php endif; ?>
                            <?php if($f->bio): ?><p class="small muted mt-1 mb-0"><?php echo e($f->bio); ?></p><?php endif; ?>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

<?php if($faqs->isNotEmpty()): ?>
    <section class="section">
        <div class="container container-sm">
            <div class="section-head center"><h2>Frequently asked questions</h2></div>
            <div class="faq-list"><?php $__currentLoopData = $faqs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><details><summary><?php echo e($f->question); ?> <?php echo icon('plus'); ?></summary><div class="answer"><?php echo nl2br(e($f->answer)); ?></div></details><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
        </div>
    </section>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\pages\about.blade.php ENDPATH**/ ?>