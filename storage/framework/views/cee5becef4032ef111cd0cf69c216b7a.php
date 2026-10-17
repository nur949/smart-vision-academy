<?php $__env->startSection('title', $book->meta_title ?: $book->title); ?>
<?php $__env->startSection('description', $book->meta_description ?: ($book->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($book->description), 160))); ?>
<?php $__env->startSection('og_image', media($book->cover) ?? ''); ?>
<?php $__env->startSection('og_type', 'product'); ?>

<?php $__env->startPush('head'); ?>
<script type="application/ld+json" nonce="<?php echo e($cspNonce ?? ''); ?>"><?php echo json_encode(array_filter(['<?php $__contextArgs = [];
if (context()->has($__contextArgs[0])) :
if (isset($value)) { $__contextPrevious[] = $value; }
$value = context()->get($__contextArgs[0]); ?>' => 'https://schema.org', '@type' => in_array($book->book_type, ['omr'], true) ? 'Product' : 'Book', 'name' => $book->title, 'author' => $book->author ? ['@type' => 'Person', 'name' => $book->author] : null, 'isbn' => $book->isbn, 'image' => media($book->cover), 'description' => $book->excerpt, 'offers' => ['@type' => 'Offer', 'price' => $book->price(), 'priceCurrency' => 'BDT', 'availability' => $book->inStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => url()->current()]]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
<?php $__env->stopPush(); ?>

<?php
    // Preview: the uploaded sample pages, or the book's public sample chapter.
    $chapter = $book->sample_file ? null : $book->resources->first(fn ($r) => $r->type === 'sample_chapter' && $r->access === 'public' && $r->file);
    $sample = $book->sample_file ? media($book->sample_file) : ($chapter ? route('resources.file', $chapter->slug) : null);
    $isPdf = $sample && str_ends_with(strtolower($book->sample_file ?: (string) $chapter?->file), '.pdf');
    $specs = [__('Author') => $book->author, __('Editor') => $book->editor, __('Edition') => $book->edition, __('Year') => $book->publish_year ? num($book->publish_year) : null, __('Pages') => $book->pages ? num($book->pages) : null, __('Language') => $book->language ? __($book->language) : null, 'ISBN' => $book->isbn, __('Specialty') => $book->specialty, __('Subject') => $book->subject?->label()];
?>

<?php $__env->startSection('content'); ?>
<section class="tb-wrap">
    <div class="container">
        <nav class="tl-crumbs"><a href="<?php echo e(route('home')); ?>"><?php echo e(__('Home')); ?></a><?php echo icon('chevron-right'); ?><a href="<?php echo e(route('books.index')); ?>"><?php echo e(__('Shop')); ?></a><?php if($book->category): ?><?php echo icon('chevron-right'); ?><a href="<?php echo e(route('books.index', ['category' => $book->category->slug])); ?>"><?php echo e($book->category->label()); ?></a><?php endif; ?></nav>
        <div class="tb-grid">
            <div class="tb-media">
                <div class="tb-cover"><?php echo $__env->make('site.partials.book-cover', ['book' => $book], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                <?php if($sample): ?>
                    <button type="button" class="tbtn tbtn-ghostdark tb-peek" data-peek><?php echo icon('book-open'); ?> <?php echo e(__('Read a few pages')); ?></button>
                <?php endif; ?>
            </div>

            <div class="tb-info">
                <div class="tb-tags">
                    <?php if($book->category): ?><span><?php echo e($book->category->label()); ?></span><?php endif; ?>
                    <?php if($book->typeLabel()): ?><span><?php echo e($book->typeLabel()); ?></span><?php endif; ?>
                    <?php if($book->edition): ?><span><?php echo e($book->edition); ?></span><?php endif; ?>
                </div>
                <h1><?php echo e($book->title); ?></h1>
                <?php if($book->subtitle): ?><p class="tb-sub"><?php echo e($book->subtitle); ?></p><?php endif; ?>
                <?php if($book->author || $book->editor): ?><p class="tb-by"><?php echo e($book->author ? __('By :a', ['a' => $book->author]) : ''); ?><?php echo e($book->editor ? ($book->author ? ' · ' : '').__('Edited by :e', ['e' => $book->editor]) : ''); ?></p><?php endif; ?>

                <div class="tb-buy">
                    <div class="tc-price">
                        <strong><?php echo e(money($book->price())); ?></strong>
                        <?php if($book->hasDiscount()): ?><del><?php echo e(money($book->price)); ?></del><span class="off"><?php echo e(__(':p% off', ['p' => num(round(($book->price - $book->price()) / max(1, $book->price) * 100))])); ?></span><?php endif; ?>
                    </div>
                    <p class="tb-stock">
                        <?php if($book->stock <= 0): ?><span class="out"><?php echo e(__('Out of stock')); ?></span>
                        <?php elseif($book->isLowStock()): ?><span class="low"><?php echo e(__('Only :n left', ['n' => num($book->stock)])); ?></span>
                        <?php else: ?><span class="ok"><?php echo icon('check-circle'); ?> <?php echo e(__('In stock')); ?></span><?php endif; ?>
                    </p>
                    <?php if($book->inStock()): ?>
                        <form method="POST" action="<?php echo e(route('cart.add')); ?>" data-add-to-cart class="tb-actions">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="book_id" value="<?php echo e($book->id); ?>">
                            <div class="qty" data-qty>
                                <button type="button" data-step="-1" aria-label="<?php echo e(__('Less')); ?>"><?php echo icon('minus'); ?></button>
                                <input type="number" name="qty" value="1" min="1" max="<?php echo e(min(20, $book->stock)); ?>" aria-label="<?php echo e(__('Quantity')); ?>">
                                <button type="button" data-step="1" aria-label="<?php echo e(__('More')); ?>"><?php echo icon('plus'); ?></button>
                            </div>
                            <button class="tbtn tbtn-ghostdark"><?php echo icon('cart'); ?> <?php echo e(__('Add to cart')); ?></button>
                        </form>
                        <form method="POST" action="<?php echo e(route('cart.add')); ?>">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="book_id" value="<?php echo e($book->id); ?>"><input type="hidden" name="goto" value="checkout">
                            <button class="tbtn tbtn-green tb-now"><?php echo e(__('Buy now')); ?> <?php echo icon('arrow-right'); ?></button>
                        </form>
                    <?php endif; ?>
                    <ul class="tb-perks">
                        <li><?php echo icon('truck'); ?> <span><b><?php echo e(__('Delivery charge')); ?></b> <?php echo e(__('Inside Dhaka :in, outside Dhaka :out', ['in' => money(setting('delivery_inside', 70)), 'out' => money(setting('delivery_outside', 130))])); ?></span></li>
                        <li><?php echo icon('clock'); ?> <span><?php echo e(__(setting('delivery_time_text', 'Inside Dhaka 1 to 2 days, outside Dhaka 2 to 4 days'))); ?></span></li>
                        <li><?php echo icon('cash'); ?> <span><?php echo e(__('Cash on delivery, bKash, Nagad and Rocket')); ?></span></li>
                        <?php if($book->resources->isNotEmpty()): ?><li><?php echo icon('qr'); ?> <span><?php echo e(__('Includes QR-linked videos and supplements')); ?></span></li><?php endif; ?>
                    </ul>
                </div>

                <?php if($courses->isNotEmpty()): ?>
                    <div class="tb-bundle">
                        <?php echo icon('gift'); ?>

                        <div><strong><?php echo e(__('Free with these courses')); ?></strong><?php $__currentLoopData = $courses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="<?php echo e($c->url()); ?>"><?php echo e($c->title); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="tb-body">
            <div class="tb-main">
                <?php if($book->highlights): ?>
                    <div class="tc-block"><h2><?php echo e(__('Inside this book')); ?></h2><ul class="tc-learn"><?php $__currentLoopData = $book->highlights; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo icon('check'); ?> <?php echo e($h); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div>
                <?php endif; ?>
                <?php if($book->description): ?>
                    <div class="tc-block"><h2><?php echo e(__('About the book')); ?></h2><div class="prose"><?php echo $book->description; ?></div></div>
                <?php endif; ?>
                <?php if($book->resources->isNotEmpty()): ?>
                    <div class="tc-block"><h2><?php echo e(__('Book resources')); ?></h2><div class="grid" style="gap:12px"><?php $__currentLoopData = $book->resources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.partials.resource-card', ['resource' => $r], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div></div>
                <?php endif; ?>
            </div>
            <aside class="tb-specs">
                <div class="tc-block">
                    <h2><?php echo e(__('Details')); ?></h2>
                    <dl>
                        <?php $__currentLoopData = $specs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if($v): ?><div><dt><?php echo e($k); ?></dt><dd><?php echo e($v); ?></dd></div><?php endif; ?> <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php if($book->course): ?><div><dt><?php echo e(__('Related course')); ?></dt><dd><a href="<?php echo e($book->course->url()); ?>"><?php echo e($book->course->title); ?></a></dd></div><?php endif; ?>
                    </dl>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php if($related->isNotEmpty()): ?>
    <section class="tsec tsec-grey">
        <div class="container">
            <div class="thead"><h2><?php echo e(__('You may also need')); ?></h2><a href="<?php echo e(route('books.index')); ?>" class="ld-link"><?php echo e(__('All books')); ?> <?php echo icon('arrow-right'); ?></a></div>
            <div class="ts-grid"><?php $__currentLoopData = $related; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.partials.book-card', ['book' => $b], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
        </div>
    </section>
<?php endif; ?>

<?php if($sample): ?>
    <div class="tb-modal" data-peek-modal hidden role="dialog" aria-modal="true" aria-label="<?php echo e(__('Read a few pages')); ?>">
        <div class="tb-modal-box">
            <div class="tb-modal-head"><strong><?php echo e($book->title); ?></strong><button type="button" data-peek-close aria-label="<?php echo e(__('Close')); ?>"><?php echo icon('x'); ?></button></div>
            <?php if($isPdf): ?>
                <iframe data-src="<?php echo e($sample); ?>#toolbar=0&navpanes=0" title="<?php echo e(__('Sample pages')); ?>"></iframe>
            <?php else: ?>
                <div class="tb-modal-img"><img data-src="<?php echo e($sample); ?>" alt="<?php echo e(__('Sample pages')); ?>"></div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script nonce="<?php echo e($cspNonce ?? ''); ?>">
(function () {
    var m = document.querySelector('[data-peek-modal]');
    if (!m) return;
    var open = function () {
        var f = m.querySelector('[data-src]');
        if (f && !f.src) f.src = f.dataset.src;
        m.hidden = false; document.body.style.overflow = 'hidden';
    };
    var close = function () { m.hidden = true; document.body.style.overflow = ''; };
    document.querySelectorAll('[data-peek]').forEach(function (b) { b.addEventListener('click', open); });
    m.querySelectorAll('[data-peek-close]').forEach(function (b) { b.addEventListener('click', close); });
    m.addEventListener('click', function (e) { if (e.target === m) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !m.hidden) close(); });
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/shop/show.blade.php ENDPATH**/ ?>