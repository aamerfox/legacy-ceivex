<div class="action-block">
    <a href="javascript:" class="btn btn-action" data-url="<?php echo route('device_camera.create', $item->id); ?>"
       data-modal="device_camera_create" type="button">
        <i class="icon add"></i> <?php echo e(trans('front.add_camera'), false); ?>

    </a>
</div>

<div data-table>
    <?php echo $__env->make('Frontend.DeviceMedia.partials.cameras.index', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
</div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Devices/partials/cameras.blade.php ENDPATH**/ ?>