<?php $__env->startSection('content'); ?>
<div class="panel panel-default">
    <div class="panel-heading">
        <div class="panel-title"><i class="<?php echo e($lookup->getIcon(), false); ?>"></i> <?php echo e($lookup->getTitle(), false); ?></div>
    </div>
    <div class="panel-body">
        <?php echo $__env->make('front::Lookup.partials.table', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    </div>
</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('Frontend.Layouts.default', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Frontend/Lookup/index.blade.php ENDPATH**/ ?>