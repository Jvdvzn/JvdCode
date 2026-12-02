<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['blocks' => []]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['blocks' => []]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $blocks = is_array($blocks) ? $blocks : [];
?>

<?php $__currentLoopData = $blocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $block): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php
        $type = is_array($block) ? ($block['type'] ?? null) : null;
    ?>

    <?php switch($type):
        case ('text'): ?>
            <section class="mt-10">
                <?php if(! empty($block['title'])): ?>
                    <h2 class="text-title font-semibold text-ink"><?php echo e($block['title']); ?></h2>
                <?php endif; ?>
                <?php if(! empty($block['content'])): ?>
                    <div class="mt-3 space-y-4 text-sm leading-8 text-ink-mute"><?php echo nl2br(e($block['content'])); ?></div>
                <?php endif; ?>
            </section>
            <?php break; ?>

        <?php case ('image'): ?>
            <?php if(! empty($block['url'])): ?>
                <figure class="mt-10">
                    <img src="<?php echo e($block['url']); ?>" alt="<?php echo e($block['alt'] ?? ''); ?>"
                         loading="lazy" decoding="async"
                         class="w-full border border-line bg-surface object-cover">
                    <?php if(! empty($block['caption'])): ?>
                        <figcaption class="mt-2 text-xs text-muted"><?php echo e($block['caption']); ?></figcaption>
                    <?php endif; ?>
                </figure>
            <?php endif; ?>
            <?php break; ?>

        <?php case ('gallery'): ?>
            <?php $images = array_values(array_filter((array) ($block['images'] ?? []))); ?>
            <?php if($images !== []): ?>
                <div class="mt-10 grid gap-3 sm:grid-cols-2 <?php echo e(count($images) > 2 ? 'lg:grid-cols-3' : ''); ?>">
                    <?php $__currentLoopData = $images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <img src="<?php echo e($image); ?>" alt="<?php echo e($block['caption'] ?? ''); ?>"
                             loading="lazy" decoding="async"
                             class="aspect-square w-full border border-line bg-surface object-cover">
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php if(! empty($block['caption'])): ?>
                    <p class="mt-2 text-xs text-muted"><?php echo e($block['caption']); ?></p>
                <?php endif; ?>
            <?php endif; ?>
            <?php break; ?>

        <?php case ('video'): ?>
            <?php $embed = \App\Support\Embed::videoUrl($block['url'] ?? null); ?>
            <?php if($embed !== null): ?>
                <div class="mt-10 aspect-video w-full border border-line bg-ink">
                    <iframe src="<?php echo e($embed); ?>" title="<?php echo e($block['title'] ?? 'ویدیو'); ?>"
                            class="h-full w-full" loading="lazy" allowfullscreen
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                </div>
            <?php endif; ?>
            <?php break; ?>

        <?php case ('callout'): ?>
            <aside class="mt-10 border-s-2 border-bronze bg-surface px-5 py-4">
                <?php if(! empty($block['title'])): ?>
                    <p class="text-sm font-semibold text-ink"><?php echo e($block['title']); ?></p>
                <?php endif; ?>
                <?php if(! empty($block['text'])): ?>
                    <p class="mt-1.5 text-sm leading-7 text-ink-mute"><?php echo e($block['text']); ?></p>
                <?php endif; ?>
            </aside>
            <?php break; ?>

        <?php case ('quote'): ?>
            <blockquote class="mt-10 border-s-2 border-ink ps-5">
                <p class="text-lg leading-9 text-ink">«<?php echo e($block['text'] ?? ''); ?>»</p>
                <?php if(! empty($block['cite'])): ?>
                    <cite class="mt-2 block text-xs not-italic text-muted">— <?php echo e($block['cite']); ?></cite>
                <?php endif; ?>
            </blockquote>
            <?php break; ?>

        <?php case ('table'): ?>
            <?php
                $headings = array_values(array_filter((array) ($block['headings'] ?? [])));
                $rows = array_filter((array) ($block['rows'] ?? []), fn ($row) => is_array($row) && $row !== []);
            ?>
            <?php if($headings !== [] || $rows !== []): ?>
                <div class="mt-10 overflow-x-auto border border-line">
                    <table class="w-full text-sm">
                        <?php if($headings !== []): ?>
                            <thead class="bg-surface text-xs text-muted">
                                <tr>
                                    <?php $__currentLoopData = $headings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $heading): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <th class="px-4 py-2.5 text-start font-normal"><?php echo e($heading); ?></th>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tr>
                            </thead>
                        <?php endif; ?>
                        <tbody class="divide-y divide-line">
                            <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <?php $__currentLoopData = (array) $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <td class="px-4 py-2.5 text-ink-mute"><?php echo e($cell); ?></td>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php break; ?>

        <?php case ('cta'): ?>
            <aside class="mt-10 border border-line bg-ink px-6 py-7 text-ivory">
                <p class="text-title font-semibold"><?php echo e($block['title'] ?? 'مشاهده محصولات'); ?></p>
                <?php if(! empty($block['text'])): ?>
                    <p class="mt-2 text-sm leading-7 text-ivory/75"><?php echo e($block['text']); ?></p>
                <?php endif; ?>
                <?php if(! empty($block['url'])): ?>
                    <a href="<?php echo e($block['url']); ?>"
                       class="mt-4 inline-flex items-center gap-2 bg-ivory px-4 py-2 text-sm font-medium text-ink transition-opacity hover:opacity-90">
                        <?php echo e($block['button'] ?? 'مشاهده'); ?>

                    </a>
                <?php endif; ?>
            </aside>
            <?php break; ?>
    <?php endswitch; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/components/article-blocks.blade.php ENDPATH**/ ?>