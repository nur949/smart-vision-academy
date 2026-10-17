<?php $__env->startSection('title', $course->title); ?>

<?php
    $allLessons = $modules->flatMap->lessons;
    $modsDone = $modules->filter(fn ($m) => $m->lessons->isNotEmpty() && $m->lessons->every(fn ($l) => $progress[$l->id]->completed_at ?? null))->count();
    $taken = $myAttempts->flatten()->where('status', '!=', 'in_progress');
    $marked = $taken->where('status', 'marked');
    $today = $live->filter(fn ($l) => $l->live_at->copy()->tz('Asia/Dhaka')->isToday())->first();
    $wa = $course->whatsapp_group_url;
?>

<?php $__env->startSection('dash'); ?>
<div class="lc-head">
    <div class="lc-head-main">
        <a href="<?php echo e(route('student.courses')); ?>" class="lc-back"><?php echo icon('arrow-left'); ?> <?php echo e(__('My courses')); ?></a>
        <h1><?php echo e($course->title); ?></h1>
        <div class="lc-sub"><?php echo e($enrollment->batch?->name ?? __('All batches')); ?> · <?php echo e(__('Access until :date', ['date' => $enrollment->access_ends_at ? local_date($enrollment->access_ends_at, 'd M Y') : __('course end')])); ?></div>
        <div class="lc-bar"><span style="width:<?php echo e($percent); ?>%"></span></div>
        <div class="lc-sub"><b><?php echo e(num($percent)); ?>%</b> <?php echo e(__('complete')); ?> · <?php echo e(__(':done of :total lessons', ['done' => num($done), 'total' => num($allLessons->count())])); ?></div>
    </div>
    <div class="lc-head-actions">
        <?php if($next): ?><a href="<?php echo e(route('student.lessons.show', $next)); ?>" class="tbtn tbtn-red"><?php echo icon('play'); ?> <?php echo e($done ? __('Continue') : __('Start learning')); ?></a><?php endif; ?>
        <?php if($wa): ?><a href="<?php echo e($wa); ?>" target="_blank" rel="noopener" class="tbtn lc-wa"><?php echo icon('whatsapp'); ?> <?php echo e(__('WhatsApp group')); ?></a><?php endif; ?>
    </div>
</div>

<?php if($today): ?>
    <div class="lc-live">
        <span class="lc-live-ic"><?php echo icon('live'); ?></span>
        <div class="lc-live-t">
            <small><?php echo e(__("Today's live class")); ?></small>
            <strong><?php echo e($today->title); ?></strong>
            <span><?php echo e(local_date($today->live_at, 'h:i A')); ?></span>
        </div>
        <a href="<?php echo e(route('student.lessons.show', $today)); ?>" class="tbtn tbtn-red"><?php echo e(__('Join class')); ?></a>
    </div>
<?php endif; ?>

<div class="lc-stats">
    <div><small><?php echo e(__('Chapters completed')); ?></small><strong><?php echo e(num($modsDone)); ?> / <?php echo e(num($modules->count())); ?></strong></div>
    <div><small><?php echo e(__('Lectures viewed')); ?></small><strong><?php echo e(num($progress->whereNotNull('viewed_at')->count())); ?></strong></div>
    <div><small><?php echo e(__('Exams taken')); ?></small><strong><?php echo e(num($taken->count())); ?> / <?php echo e(num($exams->count())); ?></strong></div>
    <div><small><?php echo e(__('Average score')); ?></small><strong><?php echo e($marked->count() ? num(round($marked->avg('percentage'), 1)).'%' : '-'); ?></strong></div>
</div>

<section class="lc-block">
    <div class="lc-block-head"><h2><?php echo e(__('Course content')); ?></h2><?php if($enrollment->batch?->schedule): ?><span class="lc-chip"><?php echo icon('calendar'); ?> <?php echo e($enrollment->batch->schedule); ?></span><?php endif; ?></div>
    <?php if($modules->isEmpty()): ?>
        <p class="lc-empty"><?php echo e(__('Lessons will appear here when your instructor publishes them.')); ?></p>
    <?php else: ?>
        <div class="lc-acc">
            <?php $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php $mDone = $m->lessons->filter(fn ($l) => $progress[$l->id]->completed_at ?? null)->count(); $mTotal = $m->lessons->count(); ?>
                <details <?php if($m->lessons->contains(fn ($l) => $next && $l->id === $next->id) || ($loop->first && ! $next)): ?> open <?php endif; ?>>
                    <summary>
                        <span class="lc-acc-ic"><?php echo icon($mTotal && $mDone === $mTotal ? 'check-circle' : 'book-open'); ?></span>
                        <span class="lc-acc-t"><strong><?php echo e($m->subject?->name ? $m->subject->name.': ' : ''); ?><?php echo e($m->title); ?></strong><small><?php echo e(__(':done of :total done', ['done' => num($mDone), 'total' => num($mTotal)])); ?></small></span>
                        <?php echo icon('chevron-down', 'icon caret'); ?>

                    </summary>
                    <div class="lc-lectures">
                        <?php $__empty_1 = true; $__currentLoopData = $m->lessons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php
                                $isDone = (bool) ($progress[$l->id]->completed_at ?? null);
                                $no = $numbers[$l->id] ?? null;
                                $hasVideo = $l->video_url || $l->type === 'live';
                                $mat = $l->materials_count + ($l->file ? 1 : 0);
                            ?>
                            <a href="<?php echo e(route('student.lessons.show', $l)); ?>" class="lc-lecture <?php echo e($isDone ? 'done' : ''); ?>">
                                <span class="lc-l-ic"><?php echo icon($isDone ? 'check' : $l->typeIcon()); ?></span>
                                <span class="lc-l-body">
                                    <?php if($no): ?><small class="lc-l-no"><?php echo e(__('Lecture no-:n', ['n' => num(str_pad($no, 2, '0', STR_PAD_LEFT))])); ?></small><?php else: ?><small class="lc-l-no"><?php echo e(__($l->typeLabel())); ?></small><?php endif; ?>
                                    <strong><?php echo e($l->title); ?></strong>
                                    <span class="lc-l-chips">
                                        <?php if($hasVideo): ?><span class="c-video"><?php echo icon($l->type === 'live' ? 'live' : 'play-circle'); ?> <?php echo e($l->type === 'live' ? __('Live class') : __('Video')); ?></span><?php endif; ?>
                                        <?php if($mat): ?><span class="c-mat"><?php echo icon('file-text'); ?> <?php echo e(__('Material')); ?><?php if($mat > 1): ?> <?php echo e(num($mat)); ?><?php endif; ?></span><?php endif; ?>
                                        <?php if($l->exam_id): ?><span class="c-quiz"><?php echo icon('clipboard-check'); ?> <?php echo e(__('Quiz')); ?></span><?php endif; ?>
                                        <?php if($l->type === 'live' && $l->live_at): ?><span><?php echo icon('calendar'); ?> <?php echo e(local_date($l->live_at, 'd M, h:i A')); ?></span><?php elseif($l->duration_minutes): ?><span><?php echo icon('clock'); ?> <?php echo e(__(':n min', ['n' => num($l->duration_minutes)])); ?></span><?php endif; ?>
                                    </span>
                                </span>
                                <?php echo icon('chevron-right', 'icon lc-l-go'); ?>

                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <p class="lc-empty"><?php echo e(__('No lessons published yet.')); ?></p>
                        <?php endif; ?>
                    </div>
                </details>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>
</section>

<div class="lc-two">
    <section class="lc-block">
        <div class="lc-block-head"><h2><?php echo e(__('Course exams')); ?></h2></div>
        <?php $__empty_1 = true; $__currentLoopData = $exams; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $x): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php $mine = $myAttempts->get($x->id, collect())->where('status', '!=', 'in_progress')->sortByDesc('id')->first(); ?>
            <div class="lc-row">
                <span class="lc-row-n"><b><?php echo e(num($x->questions_count)); ?></b><small><?php echo e(__('Qs')); ?></small></span>
                <div class="lc-row-t"><strong><?php echo e($x->title); ?></strong><small><?php echo e(__(':n min', ['n' => num($x->duration_minutes)])); ?><?php if($mine): ?> · <?php echo e($mine->resultVisible() ? __('Scored :m', ['m' => num((float) $mine->final_marks)]) : __('Submitted')); ?><?php endif; ?></small></div>
                <a href="<?php echo e($mine ? route('exams.result', $mine->attempt_code) : route('exams.show', $x->slug)); ?>" class="tbtn tbtn-sm <?php echo e($mine ? 'tbtn-ghostdark' : 'tbtn-green'); ?>"><?php echo e($mine ? __('Result') : __('Start')); ?></a>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="lc-empty"><?php echo e(__('No exams yet.')); ?></p>
        <?php endif; ?>
    </section>
    <section class="lc-block">
        <div class="lc-block-head"><h2><?php echo e(__('Notices')); ?></h2></div>
        <?php $__empty_1 = true; $__currentLoopData = $notices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="lc-notice">
                <small><?php echo e($n->categoryLabel()); ?> · <?php echo e(local_date($n->publishedAt(), 'd M Y')); ?></small>
                <strong><?php echo e($n->title); ?></strong>
                <?php if($n->body): ?><p><?php echo e(\Illuminate\Support\Str::limit(strip_tags($n->body), 200)); ?></p><?php endif; ?>
                <?php if($n->attachment): ?><a href="<?php echo e(media($n->attachment)); ?>" target="_blank" rel="noopener"><?php echo icon('download'); ?> <?php echo e(__('Attachment')); ?></a><?php endif; ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="lc-empty"><?php echo e(__('No notices for this course.')); ?></p>
        <?php endif; ?>
    </section>
</div>

<?php if($resources->isNotEmpty()): ?>
    <section class="lc-block">
        <div class="lc-block-head"><h2><?php echo e(__('Course resources')); ?></h2></div>
        <div class="res-grid" style="grid-template-columns:repeat(auto-fill,minmax(240px,1fr))"><?php $__currentLoopData = $resources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.partials.resource-card', ['resource' => $r], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
    </section>
<?php endif; ?>

<?php if($discussions): ?>
    <section class="lc-block" id="discussion">
        <div class="lc-block-head"><h2><?php echo e(__('Batch discussion')); ?></h2></div>
        <form method="POST" action="<?php echo e(route('student.discussion.post', $enrollment)); ?>" class="mb-2">
            <?php echo csrf_field(); ?>
            <textarea name="body" class="textarea" rows="3" style="min-height:80px" placeholder="<?php echo e(__('Ask a question or share something with your batch')); ?>" required maxlength="3000"></textarea>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:.6rem;gap:1rem"><span class="small muted"><?php echo e(__('Be respectful. Moderators can hide posts.')); ?></span><button class="tbtn tbtn-red tbtn-sm"><?php echo icon('send'); ?> <?php echo e(__('Post')); ?></button></div>
        </form>
        <?php $__empty_1 = true; $__currentLoopData = $discussions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="discussion-item">
                <div class="head"><strong><?php echo e($d->user->name); ?></strong><?php if($d->user->isStaff()): ?><span class="staff-tag"><?php echo e(__('Team')); ?></span><?php endif; ?> <?php if($d->is_pinned): ?><span class="tag tag-dark"><?php echo e(__('Pinned')); ?></span><?php endif; ?> <span class="small muted"><?php echo e($d->created_at->diffForHumans()); ?></span><?php if (! ($d->is_approved)): ?><span class="tag tag-orange"><?php echo e(__('Waiting for approval')); ?></span><?php endif; ?></div>
                <div style="white-space:pre-line"><?php echo e($d->body); ?></div>
                <?php if($d->replies->isNotEmpty()): ?>
                    <div class="replies">
                        <?php $__currentLoopData = $d->replies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="discussion-item" style="padding:.6rem 0"><div class="head"><strong><?php echo e($r->user->name); ?></strong><?php if($r->user->isStaff()): ?><span class="staff-tag"><?php echo e(__('Team')); ?></span><?php endif; ?> <span class="small muted"><?php echo e($r->created_at->diffForHumans()); ?></span></div><div style="white-space:pre-line"><?php echo e($r->body); ?></div></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
                <details class="mt-1"><summary class="small" style="cursor:pointer;color:var(--t-red, #E5383B);font-weight:700"><?php echo e(__('Reply')); ?></summary>
                    <form method="POST" action="<?php echo e(route('student.discussion.post', $enrollment)); ?>" class="mt-1"><?php echo csrf_field(); ?><input type="hidden" name="parent_id" value="<?php echo e($d->id); ?>"><textarea name="body" class="textarea" rows="2" style="min-height:60px" required></textarea><button class="tbtn tbtn-ghostdark tbtn-sm mt-1"><?php echo e(__('Reply')); ?></button></form>
                </details>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="lc-empty"><?php echo e(__('No posts yet. Start the conversation.')); ?></p>
        <?php endif; ?>
        <?php echo e($discussions->fragment('discussion')->links()); ?>

    </section>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\student\course.blade.php ENDPATH**/ ?>