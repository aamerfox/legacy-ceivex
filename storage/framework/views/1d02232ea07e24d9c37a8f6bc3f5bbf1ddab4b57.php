<div class="table-responsive">
    <table class="table table-list">
        <thead>
            <tr>
            <?php echo tableHeader('validation.attributes.title'); ?>

            <th></th>
            </tr>
        </thead>
        <tbody>
        <?php if(count($devices_groups)): ?>
            <?php $__currentLoopData = $devices_groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $devices_group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td title="#<?php echo e($devices_group->id, false); ?>">
                        <?php echo e($devices_group->title, false); ?>

                    </td>
                    <td class="actions">
                        <a href="javascript:" class="btn icon edit" data-url="<?php echo route('devices_groups.edit', $devices_group->id); ?>" data-modal="table_devices_groups_edit"></a>
                        <a href="javascript:" class="btn icon delete" data-url="<?php echo route('devices_groups.do_destroy', $devices_group->id); ?>" data-modal="table_devices_groups_destroy"></a>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php else: ?>
            <tr>
                <td class="no-data" colspan="2"><?php echo trans('front.no_data'); ?></td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="nav-pagination">
    <?php echo $devices_groups->setPath(route('devices_groups.table'))->render(); ?>

</div><?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/DevicesGroups/table.blade.php ENDPATH**/ ?>