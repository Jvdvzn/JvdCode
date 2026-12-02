<?php $image = \App\Support\Media::url($article->featured_image); ?>

<?php if($image !== null): ?>
    <figure class="mt-8 max-w-3xl">
        <img src="<?php echo e($image); ?>" alt="<?php echo e($article->title); ?>" loading="eager" decoding="async"
             class="w-full border border-line bg-surface object-cover">
    </figure>
<?php endif; ?>

<?php if(filled($article->body)): ?>
    <div class="mt-8 max-w-3xl text-sm leading-8 text-ink-mute
                [&_a]:text-bronze [&_a]:underline
                [&_blockquote]:border-s-2 [&_blockquote]:border-ink [&_blockquote]:ps-5 [&_blockquote]:text-base [&_blockquote]:leading-8
                [&_h2]:mt-10 [&_h2]:text-title [&_h2]:font-semibold [&_h2]:text-ink
                [&_h3]:mt-8 [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-ink
                [&_img]:mt-6 [&_img]:w-full [&_img]:border [&_img]:border-line
                [&_li]:mt-2 [&_ol]:mt-4 [&_ol]:list-decimal [&_ol]:ps-6
                [&_p]:mt-4 [&_strong]:text-ink [&_ul]:mt-4 [&_ul]:list-disc [&_ul]:ps-6">
        <?php echo $article->body; ?>

    </div>
<?php endif; ?>

<?php if (isset($component)) { $__componentOriginal9be15a6e52018ad01ed21a877f862385 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9be15a6e52018ad01ed21a877f862385 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.article-blocks','data' => ['blocks' => $article->sections ?? []]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('article-blocks'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['blocks' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($article->sections ?? [])]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9be15a6e52018ad01ed21a877f862385)): ?>
<?php $attributes = $__attributesOriginal9be15a6e52018ad01ed21a877f862385; ?>
<?php unset($__attributesOriginal9be15a6e52018ad01ed21a877f862385); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9be15a6e52018ad01ed21a877f862385)): ?>
<?php $component = $__componentOriginal9be15a6e52018ad01ed21a877f862385; ?>
<?php unset($__componentOriginal9be15a6e52018ad01ed21a877f862385); ?>
<?php endif; ?>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/blog/templates/standard.blade.php ENDPATH**/ ?>