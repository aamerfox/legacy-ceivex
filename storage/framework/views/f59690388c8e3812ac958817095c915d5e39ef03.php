<div class="nav-pagination">
    <?php if(!empty($limitChoice)): ?>
        <div class="pull-left">
            <div class="btn-group bootstrap-select form-control">
                <select class="form-control" name="limit" data-filter>
                    <?php $__currentLoopData = $limitOptions ?? [10, 25, 50, 100, 500, 1000]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($option, false); ?>" <?php if($items->perPage() == $option): ?> selected <?php endif; ?>>
                            <?php echo e($option, false); ?>

                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
        </div>
    <?php endif; ?>

    <?php echo $items->render(); ?>

</div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Admin/Layouts/partials/pagination.blade.php ENDPATH**/ ?>