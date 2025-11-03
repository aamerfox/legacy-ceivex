<div class="table-responsive">
    <table class="table table-list">
        <thead>
            <tr>
                <?php echo tableHeader('validation.attributes.name'); ?>

                <?php echo tableHeader('validation.attributes.expiration_date'); ?>

                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php if(count($services)): ?>
            <?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td>
                        <?php echo e($service->name, false); ?>

                    </td>
                    <td>
                        <?php echo e($service->expires, false); ?>

                    </td>
                    <td class="actions">
                        <a href="javascript:" class="btn icon edit" data-url="<?php echo route('services.edit', $service->id); ?>" data-modal="services_edit"></a>
                        <a href="javascript:" class="btn icon delete" data-url="<?php echo route('services.do_destroy', $service->id); ?>" data-modal="services_destroy"></a>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php else: ?>
            <tr>
                <td colspan="3"><?php echo trans('front.no_services'); ?></td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="nav-pagination">
    <?php echo $services->setPath(route('services.table', $device_id))->render(); ?>

</div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Services/table.blade.php ENDPATH**/ ?>