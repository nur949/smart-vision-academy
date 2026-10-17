<?php $__env->startSection('title', 'Attempt '.$attempt->attempt_code); ?>
<?php $__env->startSection('pretitle', $attempt->exam->title); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.exams.results', $attempt->exam)); ?>" class="btn btn-outline-secondary"><?php echo icon('trophy'); ?> Merit list</a>
    <a href="<?php echo e(route('admin.attempts.index', ['status' => 'submitted'])); ?>" class="btn btn-outline-secondary"><?php echo icon('pen'); ?> Next to mark</a>
<?php $__env->stopSection(); ?>

<?php $L = \App\Models\Question::LETTERS; ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards mb-3">
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-secondary">Candidate</div><div class="fw-semibold"><?php echo e($attempt->candidateName()); ?></div><div class="small"><?php echo e($attempt->candidatePhone()); ?></div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-secondary">Marks</div><div class="kpi-value"><?php echo e((float) $attempt->final_marks); ?> <span class="fs-4 text-secondary">/ <?php echo e((float) $attempt->total_marks); ?></span></div><div class="small">MCQ <?php echo e((float) $attempt->gross_marks); ?>, negative -<?php echo e((float) $attempt->negative_marks); ?>, written <?php echo e((float) $attempt->written_marks); ?></div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-secondary">Status</div><span class="badge <?php echo e(status_badge($attempt->status)); ?>"><?php echo e(\App\Models\ExamAttempt::STATUSES[$attempt->status]); ?></span><div class="small mt-1">Merit <?php echo e($attempt->merit_position ?? '-'); ?>, time <?php echo e($attempt->durationLabel()); ?>, submitted <?php echo e(dhaka_time($attempt->submitted_at)); ?></div></div></div></div>
</div>

<form method="POST" action="<?php echo e(route('admin.attempts.mark', $attempt)); ?>">
    <?php echo csrf_field(); ?>
    <?php $__currentLoopData = $attempt->exam->questions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $q): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php $a = $answers->get($q->id); $max = (float) ($q->pivot->marks ?? $q->marks); ?>
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between gap-3">
                    <div class="fw-medium"><?php echo e($i + 1); ?>. <?php echo e($q->question); ?></div>
                    <span class="badge bg-secondary-lt text-nowrap"><?php echo e($max); ?> marks</span>
                </div>
                <?php if($q->image): ?><img src="<?php echo e(media($q->image)); ?>" alt="" class="mt-2 rounded" style="max-height:200px"><?php endif; ?>
                <?php if($q->isMcq()): ?>
                    <div class="mt-2">
                        <?php $__currentLoopData = $q->options ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $oi => $opt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $chosen = $a && (int) $a->selected_option === $oi && $a->selected_option !== null; $right = (int) $q->correct_option === $oi; ?>
                            <div class="small py-1 px-2 rounded mb-1 <?php echo e($right ? 'bg-green-lt' : ($chosen ? 'bg-red-lt' : '')); ?>"><?php echo e($L[$oi]); ?>. <?php echo e($opt); ?> <?php if($chosen): ?><strong>(chosen)</strong><?php endif; ?></div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <div class="small text-secondary mt-1">
                            <?php if(! $a || $a->selected_option === null): ?> Not answered <?php elseif($a->is_correct): ?> Correct, +<?php echo e($max); ?> <?php else: ?> Wrong, -<?php echo e((float) $attempt->exam->negative_mark); ?> <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="answer-box mt-2"><?php echo e($a?->answer_text ?: 'No written answer.'); ?></div>
                    <?php if($a?->answer_file): ?>
                        <a href="<?php echo e(route('admin.file', ['path' => $a->answer_file])); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary mt-2"><?php echo icon('file-text'); ?> Open uploaded answer</a>
                    <?php endif; ?>
                    <div class="row mt-3">
                        <div class="col-md-3"><label class="form-label">Marks (max <?php echo e($max); ?>)</label><input type="number" step="0.25" min="0" max="<?php echo e($max); ?>" class="form-control" name="marks[<?php echo e($q->id); ?>]" value="<?php echo e($a?->marks_awarded !== null ? (float) $a->marks_awarded : ''); ?>"></div>
                        <div class="col-md-9"><label class="form-label">Feedback</label><input class="form-control" name="feedback[<?php echo e($q->id); ?>]" value="<?php echo e($a?->feedback); ?>"></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <div class="card mb-3"><div class="card-body"><label class="form-label">Overall feedback to the candidate</label><textarea class="form-control" name="overall_feedback" rows="3"><?php echo e($attempt->feedback); ?></textarea></div></div>
    <?php if($attempt->exam->hasWritten()): ?>
        <div class="sticky-actions"><button class="btn btn-primary"><?php echo icon('check'); ?> Save marks</button></div>
    <?php endif; ?>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\attempts\show.blade.php ENDPATH**/ ?>