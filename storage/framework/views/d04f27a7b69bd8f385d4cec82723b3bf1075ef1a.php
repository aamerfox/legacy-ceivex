<?php $__env->startSection('title'); ?>
    <i class="icon device"></i> <?php echo trans('global.add_new'); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('body'); ?>
    <ul class="nav nav-tabs nav-default" role="tablist">
        <li class="active"><a href="#device-add-form-main" role="tab" data-toggle="tab"><?php echo trans('front.main'); ?></a></li>
        <?php if(isAdmin() && Auth::User()->can('view', new \Tobuli\Entities\User())): ?>
            <li><a href="#device-add-form-users" role="tab" data-toggle="tab"><?php echo trans('front.users'); ?></a></li>
        <?php endif; ?>
        <li><a href="#device-add-form-icons" role="tab" data-toggle="tab"><?php echo trans('front.icons'); ?></a></li>
        <li><a href="#device-add-form-advanced" role="tab" data-toggle="tab"><?php echo trans('front.advanced'); ?></a></li>
        <?php if(isAdmin()): ?>
            <li><a href="#device-add-form-sensors" role="tab" data-toggle="tab"><?php echo e(trans('front.sensors'), false); ?></a></li>
        <?php endif; ?>
        <li><a href="#device-add-form-accuracy" role="tab" data-toggle="tab"><?php echo trans('front.accuracy'); ?></a></li>
        <li><a href="#device-add-form-tail" role="tab" data-toggle="tab"><?php echo trans('front.tail'); ?></a></li>
        <li><a href="javascript:" role="tab" class="disabled"><?php echo trans('front.services'); ?></a></li>
        <?php if(Auth::user()->can('view', $item, 'custom_fields') && $item->hasCustomFields()): ?>
            <li><a href="#device-custom-fields" role="tab" data-toggle="tab"><?php echo trans('admin.custom_fields'); ?></a></li>
        <?php endif; ?>
        <?php if(Auth::User()->can('edit', $item, 'tags')): ?>
            <li><a href="#device-form-tags" role="tab" data-toggle="tab"><?php echo trans('front.tags'); ?></a></li>
        <?php endif; ?>
    </ul>

    <?php echo Form::open(['route' => 'devices.store', 'method' => 'POST']); ?>


    <?php echo Form::hidden('id'); ?>


    <div class="tab-content">
        <div id="device-add-form-main" class="tab-pane active">
            <?php echo $__env->make('Frontend.Devices.partials.main', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>

        <?php if(isAdmin() && Auth::User()->can('view', new \Tobuli\Entities\User())): ?>
            <div id="device-add-form-users" class="tab-pane">
                <?php echo $__env->make('Frontend.Devices.partials.users', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            </div>
        <?php endif; ?>

        <div id="device-add-form-icons" class="tab-pane">
            <?php echo $__env->make('Frontend.Devices.partials.icons', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>

        <div id="device-add-form-advanced" class="tab-pane">
            <?php echo $__env->make('Frontend.Devices.partials.advanced', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>

        <div id="device-add-form-sensors" class="tab-pane">
            <?php echo $__env->make('Frontend.Devices.partials.sensor_group', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>

        <div id="device-add-form-accuracy" class="tab-pane">
            <?php echo $__env->make('Frontend.Devices.partials.accuracy', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>

        <div id="device-add-form-tail" class="tab-pane">
            <?php echo $__env->make('Frontend.Devices.partials.tail', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>

        <?php if(Auth::user()->can('view', $item, 'custom_fields') && $item->hasCustomFields()): ?>
            <div id="device-custom-fields" class="tab-pane">
                <?php echo $__env->make('Frontend.CustomFields.panel', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            </div>
        <?php endif; ?>

        <?php if(Auth::user()->can('edit', $item, 'tags')): ?>
            <div id="device-form-tags" class="tab-pane">
                <?php echo $__env->make('Frontend.Devices.partials.tags', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            </div>
        <?php endif; ?>
    </div>
    <?php echo Form::close(); ?>


    <script>
        $(document).ready(function() {
            var measurements = <?php echo json_encode($device_fuel_measurements); ?>;

            $(document).on('change', '#devices_create select[name="fuel_measurement_id"]', function () {
                var val = $(this).val();

                $.each(measurements, function (index, value) {
                    if (value.id == val) {
                        $('.distance_title').html(value.distance_title);
                        $('.fuel_title').html(value.fuel_title);
                        $('.cost_title').html(value.cost_title);

                    }
                });
            });

            $(document).on('change', '#devices_create input[name="enable_expiration_date"]', function () {
                if ($(this).prop('checked'))
                    $('input[name="expiration_date"]').removeAttr('disabled');
                else
                    $('input[name="expiration_date"]').attr('disabled', 'disabled');
            });

            $(document).on('change', '#devices_create input[name="forward[active]"]', function () {
                if ($(this).prop('checked'))
                    $('input[name^="forward["]:not([name="forward[active]"])').removeAttr('disabled');
                else
                    $('input[name^="forward["]:not([name="forward[active]"])').attr('disabled', 'disabled');
            });

            $('select[name="device_icons_type"]').trigger('change');

            $('#devices_create input[name="forward[active]"]').trigger('change');

            $('#devices_create select[name="fuel_measurement_id"]').trigger('change');

            $('#devices_create input[name="enable_expiration_date"]').trigger('change');
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('Frontend.Layouts.modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Devices/create.blade.php ENDPATH**/ ?>