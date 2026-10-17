<?php $__env->startSection('title', $lesson->title); ?>

<?php
    $u = auth()->user();
    $embed = $lesson->embedUrl();
    $isYoutube = $embed && str_contains($embed, 'youtube');
    $isPdf = $lesson->file && str_ends_with(strtolower($lesson->file), '.pdf');
    $isImg = $lesson->file && preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $lesson->file);
    $wm = (string) setting('lms_watermark', '1') === '1';
    $block = (string) setting('lms_block_copy', '1') === '1';
    $isDone = in_array($lesson->id, $progress, true);
    $materials = $lesson->materials;
    $flat = $modules->flatMap->lessons;
?>

<?php $__env->startSection('dash'); ?>
<div class="ll-head">
    <a href="<?php echo e(route('student.courses.show', $enrollment)); ?>" class="lc-back"><?php echo icon('arrow-left'); ?> <?php echo e($enrollment->course->title); ?></a>
    <div class="ll-head-row">
        <div>
            <small class="lc-l-no"><?php echo e($lesson->module->subject?->name ? $lesson->module->subject->name.' · ' : ''); ?><?php echo e($lesson->module->title); ?><?php if($number): ?> · <?php echo e(__('Lecture no-:n', ['n' => num(str_pad($number, 2, '0', STR_PAD_LEFT))])); ?><?php endif; ?></small>
            <h1><?php echo e($lesson->title); ?></h1>
        </div>
        <form method="POST" action="<?php echo e(route('student.lessons.complete', $lesson)); ?>">
            <?php echo csrf_field(); ?>
            <?php if($isDone): ?><input type="hidden" name="undo" value="1"><button class="tbtn ll-done"><?php echo icon('check-circle'); ?> <?php echo e(__('Completed')); ?></button><?php else: ?><button class="tbtn tbtn-green"><?php echo icon('check'); ?> <?php echo e(__('Mark as complete')); ?></button><?php endif; ?>
        </form>
    </div>
</div>

<div class="ll-layout">
    <div class="ll-main <?php echo e($block ? 'no-copy' : ''); ?>">
        <?php if($lesson->type === 'live'): ?>
            <div class="ll-livebox">
                <span class="lc-live-ic"><?php echo icon('live'); ?></span>
                <div>
                    <strong><?php echo e(__('Live class')); ?></strong>
                    <span><?php echo e($lesson->live_at ? local_date($lesson->live_at, 'l, d M Y, h:i A') : __('Time will be announced.')); ?></span>
                </div>
                <?php if($lesson->live_url && (! $lesson->live_at || $lesson->live_at->copy()->subMinutes(30)->isPast())): ?>
                    <a href="<?php echo e($lesson->live_url); ?>" target="_blank" rel="noopener" class="tbtn tbtn-red"><?php echo icon('video'); ?> <?php echo e(__('Join live class')); ?></a>
                <?php elseif($lesson->live_url): ?>
                    <span class="ll-note"><?php echo e(__('The join link opens 30 minutes before class.')); ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if($embed): ?>
            <div class="ll-player" <?php if($isYoutube): ?> x-data="lessonPlayer" data-save="<?php echo e(route('student.lessons.position', $lesson)); ?>" data-resume="<?php echo e($resumeAt); ?>" <?php endif; ?>>
                <div class="player">
                    <iframe src="<?php echo e($embed); ?>" title="<?php echo e($lesson->title); ?>" allowfullscreen allow="encrypted-media; picture-in-picture" x-ref="frame"></iframe>
                    <?php if($wm): ?><span class="watermark"><?php echo e($u->name); ?> · <?php echo e($u->phone ?: $u->email); ?></span><?php endif; ?>
                </div>
                <?php if($isYoutube): ?>
                    <div class="ll-controls">
                        <div class="ll-speed" role="group" aria-label="<?php echo e(__('Playback speed')); ?>">
                            <span><?php echo e(__('Speed')); ?></span>
                            <?php $__currentLoopData = [0.75, 1, 1.25, 1.5, 2]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <button type="button" data-rate="<?php echo e($s); ?>" @click="setRate" class="<?php echo e($s == 1 ? 'active' : ''); ?>"><?php echo e(num($s)); ?>x</button>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                        <button type="button" class="ll-resume" x-show="canResume" @click="resume"><?php echo icon('play'); ?> <?php echo e(__('Resume from :t', ['t' => num(gmdate($resumeAt >= 3600 ? 'H:i:s' : 'i:s', $resumeAt))])); ?></button>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if($lesson->file || $materials->isNotEmpty()): ?>
            <section class="lc-block">
                <div class="lc-block-head"><h2><?php echo e(__('Lecture materials')); ?></h2></div>
                <div class="ll-mats">
                    <?php if($lesson->file): ?>
                        <div class="ll-mat">
                            <span class="ll-mat-ic m-pdf"><?php echo icon('file-text'); ?></span>
                            <strong><?php echo e(__('Lecture sheet')); ?></strong>
                            <a href="<?php echo e(route('student.lessons.file', $lesson)); ?>" target="_blank" rel="noopener" class="tbtn tbtn-sm tbtn-ghostdark"><?php echo e(__('Open')); ?></a>
                            <?php if($lesson->allow_download): ?><a href="<?php echo e(route('student.lessons.file', [$lesson, 'download' => 1])); ?>" class="tbtn tbtn-sm tbtn-ghostdark" aria-label="<?php echo e(__('Download')); ?>"><?php echo icon('download'); ?></a><?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php $__currentLoopData = $materials; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="ll-mat">
                            <span class="ll-mat-ic <?php echo e($mat->file ? 'm-doc' : 'm-link'); ?>"><?php echo icon($mat->file ? 'file-text' : 'link'); ?></span>
                            <strong><?php echo e($mat->title); ?></strong>
                            <a href="<?php echo e(route('student.materials.show', $mat)); ?>" target="_blank" rel="noopener" class="tbtn tbtn-sm tbtn-ghostdark"><?php echo e(__('Open')); ?></a>
                            <?php if($mat->file && $mat->allow_download): ?><a href="<?php echo e(route('student.materials.show', [$mat, 'download' => 1])); ?>" class="tbtn tbtn-sm tbtn-ghostdark" aria-label="<?php echo e(__('Download')); ?>"><?php echo icon('download'); ?></a><?php endif; ?>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php if($isPdf && ! $embed): ?>
                    <div class="pdf-frame mt-2">
                        <iframe src="<?php echo e(route('student.lessons.file', $lesson)); ?>#toolbar=<?php echo e($lesson->allow_download ? 1 : 0); ?>&navpanes=0" title="<?php echo e($lesson->title); ?>"></iframe>
                        <?php if($wm): ?><span class="watermark" style="color:rgba(15,42,68,.18)"><?php echo e($u->name); ?> · <?php echo e($u->phone); ?></span><?php endif; ?>
                    </div>
                <?php elseif($isImg): ?>
                    <img src="<?php echo e(route('student.lessons.file', $lesson)); ?>" alt="<?php echo e($lesson->title); ?>" style="border-radius:12px;margin-top:12px">
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if($lesson->exam): ?>
            <div class="ll-quiz">
                <span class="ll-mat-ic"><?php echo icon('clipboard-check'); ?></span>
                <div><strong><?php echo e($lesson->exam->title); ?></strong><small><?php echo e(__(':n min', ['n' => num($lesson->exam->duration_minutes)])); ?> · <?php echo e(__('Test yourself on this lecture')); ?></small></div>
                <a href="<?php echo e(route('exams.show', $lesson->exam->slug)); ?>" class="tbtn tbtn-red"><?php echo icon('timer'); ?> <?php echo e(__('Start quiz')); ?></a>
            </div>
        <?php endif; ?>

        <?php if($lesson->body): ?><section class="lc-block"><div class="prose"><?php echo $lesson->body; ?></div></section><?php endif; ?>

        <?php if(! $embed && ! $lesson->file && $materials->isEmpty() && ! $lesson->body && ! $lesson->exam && $lesson->type !== 'live'): ?>
            <div class="lc-block ll-soon"><?php echo icon($lesson->typeIcon()); ?><h3><?php echo e(__('Content coming soon')); ?></h3><p><?php echo e(__('Your instructor has not uploaded this lesson yet. You will see it here as soon as it is published.')); ?></p></div>
        <?php endif; ?>

        <div class="ll-nav">
            <?php if($prev): ?><a href="<?php echo e(route('student.lessons.show', $prev)); ?>" class="tbtn tbtn-ghostdark"><?php echo icon('arrow-left'); ?> <?php echo e(__('Previous')); ?></a><?php else: ?><span></span><?php endif; ?>
            <?php if($next): ?><a href="<?php echo e(route('student.lessons.show', $next)); ?>" class="tbtn tbtn-red"><?php echo e(__('Next')); ?> <?php echo icon('arrow-right'); ?></a><?php endif; ?>
        </div>
    </div>

    <aside class="ll-list">
        <div class="ll-list-head"><strong><?php echo e(__('Course content')); ?></strong><small><?php echo e(__(':done of :total lessons', ['done' => num(count($progress)), 'total' => num($flat->count())])); ?></small></div>
        <div class="ll-list-body">
            <?php $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="ll-mod"><?php echo e($m->title); ?></div>
                <?php $__currentLoopData = $m->lessons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $d = in_array($l->id, $progress, true); ?>
                    <a href="<?php echo e(route('student.lessons.show', $l)); ?>" class="<?php echo e($l->id === $lesson->id ? 'current' : ''); ?> <?php echo e($d ? 'done' : ''); ?>"><?php echo icon($d ? 'check-circle' : $l->typeIcon()); ?> <span><?php echo e($l->title); ?></span></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </aside>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/student/lesson.blade.php ENDPATH**/ ?>