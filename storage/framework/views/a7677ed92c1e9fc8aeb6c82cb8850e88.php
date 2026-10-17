<?php $__env->startSection('title', $exam->exists ? 'Exam settings' : 'New exam'); ?>
<?php $__env->startSection('pretitle', $exam->exists ? $exam->title : 'Examination'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.exams.index')); ?>" class="btn btn-outline-secondary"><?php echo icon('arrow-left'); ?> Exams</a>
    <?php if($exam->exists): ?>
        <a href="<?php echo e(route('admin.exams.questions', $exam)); ?>" class="btn btn-outline-secondary"><?php echo icon('list'); ?> Questions</a>
        <a href="<?php echo e(route('admin.exams.results', $exam)); ?>" class="btn btn-outline-secondary"><?php echo icon('trophy'); ?> Results</a>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $v = fn ($k, $d = null) => old($k, $exam->{$k} ?? $d); $dt = fn ($k) => old($k, $exam->{$k} ? $exam->{$k}->format('Y-m-d\TH:i') : ''); ?>

<?php $__env->startSection('content'); ?>
<form method="POST" action="<?php echo e($exam->exists ? route('admin.exams.update', $exam) : route('admin.exams.store')); ?>">
    <?php echo csrf_field(); ?>
    <?php if($exam->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="mb-3"><label class="form-label">Exam title <span class="text-danger">*</span></label><input class="form-control" name="title" value="<?php echo e($v('title')); ?>" required placeholder="For example: BNMC Licensing Model Test 05"></div>
                    <div class="mb-3"><label class="form-label">URL</label><div class="input-group"><span class="input-group-text">/tests/</span><input class="form-control" name="slug" value="<?php echo e($v('slug')); ?>" data-slug-source="title" placeholder="Generated automatically"></div></div>
                    <div class="row">
                        <div class="col-md-4 mb-3"><label class="form-label">Question type</label>
                            <select name="type" class="form-select"><?php $__currentLoopData = \App\Models\Exam::TYPES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if($v('type') === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                        </div>
                        <div class="col-md-8 mb-3"><label class="form-label">Who can take it</label>
                            <select name="access" class="form-select"><?php $__currentLoopData = \App\Models\Exam::ACCESS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if($v('access') === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                        </div>
                    </div>
                    <div class="row" data-show-when="access=course,login,public">
                        <div class="col-md-6 mb-3"><label class="form-label">Course</label>
                            <select name="course_id" class="form-select"><option value="">None</option><?php $__currentLoopData = $courses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if($v('course_id') == $id): echo 'selected'; endif; ?>><?php echo e($t); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                            <div class="form-hint">Required for course-only exams.</div>
                        </div>
                        <div class="col-md-6 mb-3"><label class="form-label">Batch (optional)</label>
                            <select name="batch_id" class="form-select"><option value="">All batches</option><?php $__currentLoopData = $batches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if($v('batch_id') == $id): echo 'selected'; endif; ?>><?php echo e($t); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                        </div>
                    </div>
                    <div class="mb-3"><label class="form-label">Subject</label>
                        <select name="subject_id" class="form-select"><option value="">Mixed / none</option><?php $__currentLoopData = $subjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if($v('subject_id') == $id): echo 'selected'; endif; ?>><?php echo e($t); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                    </div>
                    <div class="mb-3"><label class="form-label">Short description</label><textarea class="form-control" name="description" rows="2"><?php echo e($v('description')); ?></textarea></div>
                    <div class="mb-3"><label class="form-label">Instructions shown before starting</label><textarea class="form-control" name="instructions" rows="4" placeholder="One rule per line"><?php echo e($v('instructions')); ?></textarea></div>
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-body">
                    <div class="form-section-title">SEO</div>
                    <div class="mb-3"><label class="form-label">SEO title</label><input class="form-control" name="meta_title" value="<?php echo e($v('meta_title')); ?>"></div>
                    <div class="mb-0"><label class="form-label">SEO description</label><textarea class="form-control" name="meta_description" rows="2"><?php echo e($v('meta_description')); ?></textarea></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-section-title">Timing and attempts</div>
                    <div class="mb-3"><label class="form-label">Duration (minutes)</label><input type="number" min="1" class="form-control" name="duration_minutes" value="<?php echo e($v('duration_minutes', 30)); ?>" required><div class="form-hint">Auto-submits when time runs out.</div></div>
                    <div class="mb-3"><label class="form-label">Opens at</label><input type="datetime-local" class="form-control" name="starts_at" value="<?php echo e($dt('starts_at')); ?>"></div>
                    <div class="mb-3"><label class="form-label">Closes at</label><input type="datetime-local" class="form-control" name="ends_at" value="<?php echo e($dt('ends_at')); ?>"></div>
                    <div class="mb-3"><label class="form-label">Attempts allowed</label><input type="number" min="1" class="form-control" name="max_attempts" value="<?php echo e($v('max_attempts', 1)); ?>"></div>
                    <label class="form-check"><input type="hidden" name="shuffle_questions" value="0"><input type="checkbox" class="form-check-input" name="shuffle_questions" value="1" <?php if($v('shuffle_questions')): echo 'checked'; endif; ?>><span class="form-check-label">Random question order</span></label>
                    <label class="form-check"><input type="hidden" name="shuffle_options" value="0"><input type="checkbox" class="form-check-input" name="shuffle_options" value="1" <?php if($v('shuffle_options')): echo 'checked'; endif; ?>><span class="form-check-label">Random option order</span></label>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-section-title">Marking</div>
                    <div class="mb-3"><label class="form-label">Negative mark per wrong MCQ</label><input type="number" step="0.01" min="0" class="form-control" name="negative_mark" value="<?php echo e((float) $v('negative_mark', 0)); ?>"><div class="form-hint">For example 0.25. Use 0 for none.</div></div>
                    <div class="mb-3"><label class="form-label">Tab switch limit</label><input type="number" min="0" max="20" class="form-control" name="tab_switch_limit" value="<?php echo e((int) $v('tab_switch_limit', 3)); ?>"><div class="form-hint">Answers are submitted automatically after the student leaves the exam screen this many times. 0 turns it off.</div></div>
                    <div class="mb-3"><label class="form-label">Pass mark</label><input type="number" step="0.01" min="0" class="form-control" name="pass_mark" value="<?php echo e($v('pass_mark')); ?>"></div>
                    <div class="mb-3"><label class="form-label">Show result</label>
                        <select name="result_mode" class="form-select"><?php $__currentLoopData = \App\Models\Exam::RESULT_MODES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if($v('result_mode') === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                    </div>
                    <div class="mb-0"><label class="form-label">Show explanations</label>
                        <select name="show_explanation" class="form-select"><?php $__currentLoopData = \App\Models\Exam::EXPLANATION; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if($v('show_explanation') === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="form-section-title">Publishing</div>
                    <label class="form-check"><input type="hidden" name="collect_guest_info" value="0"><input type="checkbox" class="form-check-input" name="collect_guest_info" value="1" <?php if($v('collect_guest_info', true)): echo 'checked'; endif; ?>><span class="form-check-label">Ask guests for name and mobile (public tests)</span></label>
                    <label class="form-check"><input type="hidden" name="is_featured" value="0"><input type="checkbox" class="form-check-input" name="is_featured" value="1" <?php if($v('is_featured')): echo 'checked'; endif; ?>><span class="form-check-label">Feature on home page</span></label>
                    <label class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" class="form-check-input" name="is_active" value="1" <?php if($v('is_active', true)): echo 'checked'; endif; ?>><span class="form-check-label">Active</span></label>
                </div>
            </div>
        </div>
    </div>
    <div class="sticky-actions mt-3 d-flex gap-2">
        <button class="btn btn-primary"><?php echo icon('check'); ?> <?php echo e($exam->exists ? 'Save exam' : 'Create and add questions'); ?></button>
        <?php if($exam->exists): ?>
            <button form="delete-exam" class="btn btn-outline-danger ms-auto"><?php echo icon('trash'); ?> Delete exam</button>
        <?php endif; ?>
    </div>
</form>
<?php if($exam->exists): ?>
    <form id="delete-exam" method="POST" action="<?php echo e(route('admin.exams.destroy', $exam)); ?>" data-confirm="Delete this exam and all its attempts and results?"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?></form>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\exams\form.blade.php ENDPATH**/ ?>