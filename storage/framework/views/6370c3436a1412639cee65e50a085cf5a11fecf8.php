<ul class="group-list">
    <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php echo $__env->make('front::Objects.item', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</ul>

<?php if($items->nextPageUrl()): ?>
    <form onSubmit="app.devices.listPage('<?php echo $items->nextPageUrl(); ?>', this); return false;" class="text-center">
        <button class="btn btn-default btn-xs">
            <i class="fa fa-refresh"></i> <?php echo e(trans('front.show_more'), false); ?>

        </button>
    </form>
<?php endif; ?><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Objects/items.blade.php ENDPATH**/ ?>