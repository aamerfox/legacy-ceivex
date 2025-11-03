<div class="action-block">
    <a href="javascript:" class="btn btn-action" data-url="<?php echo route('sensors.create', $item->id); ?>"
       data-modal="sensors_create" type="button">
        <i class="icon add"></i> <?php echo e(trans('front.add_sensor'), false); ?>

    </a>
</div>

<div data-table>
    <?php echo $__env->make('Frontend.Sensors.index', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
</div>
<?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Devices/partials/sensors.blade.php ENDPATH**/ ?>