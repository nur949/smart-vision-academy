<?php
    $x = $exam;
    $st = $x->statusLabel();
    $qCount = $x->questions_count ?? $x->questions()->count();
    $palette = ['#b51d21', '#13235f', '#0f766e', '#7c3aed', '#c2410c', '#1d4ed8'];
    $c = $palette[$x->id % count($palette)];
    $words = array_values(array_filter(preg_split('/\s+/', trim(preg_replace('/\b(free|model|test|quick|exam)\b/i', '', $x->title)))));
    $big = \Illuminate\Support\Str::upper(implode(' ', array_slice($words, 0, 2)) ?: 'MODEL');
?>
<article class="test-card">
    <a href="<?php echo e(route('exams.show', $x->slug)); ?>" class="test-thumb" style="--c: <?php echo e($c); ?>" aria-label="<?php echo e($x->title); ?>">
        <span class="lbl"><?php echo e($x->isPublic() ? 'FREE TEST' : ($x->access === 'course' ? 'COURSE TEST' : 'MEMBER TEST')); ?></span>
        <strong><?php echo e($big); ?></strong>
        <em>MODEL TEST</em>
        <span class="inc"><span><b><?php echo e($qCount); ?></b>QUESTIONS</span><span><b><?php echo e($x->duration_minutes); ?></b>MINUTES</span></span>
        <?php if($st === 'Upcoming'): ?><span class="flag">Upcoming</span><?php endif; ?>
    </a>
    <div class="test-body">
        <h3><a href="<?php echo e(route('exams.show', $x->slug)); ?>"><?php echo e($x->title); ?></a></h3>
        <div class="test-stats">
            <span><?php echo icon('timer'); ?> <?php echo e($x->duration_minutes); ?> min</span>
            <span><?php echo icon('list'); ?> <?php echo e($qCount); ?> questions</span>
            <?php if((float) $x->negative_mark > 0): ?><span><?php echo icon('minus'); ?> <?php echo e((float) $x->negative_mark); ?> negative</span><?php endif; ?>
        </div>
        <?php if($st === 'Upcoming'): ?>
            <a href="<?php echo e(route('exams.show', $x->slug)); ?>" class="test-btn line">Starts <?php echo e(dhaka_time($x->starts_at, 'd M, h:i A')); ?></a>
        <?php else: ?>
            <a href="<?php echo e(route('exams.show', $x->slug)); ?>" class="test-btn"><?php echo e($st === 'Ended' ? 'See merit list' : 'Start Test'); ?></a>
        <?php endif; ?>
    </div>
</article>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\partials\test-card.blade.php ENDPATH**/ ?>