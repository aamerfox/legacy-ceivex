<?php $__env->startSection('title'); ?>
    <i class="icon device"></i> <?php echo trans('global.edit'); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('body'); ?>
    <ul class="nav nav-tabs nav-default" role="tablist">
        <li class="active"><a href="#device-form-main" role="tab" data-toggle="tab"><?php echo trans('front.main'); ?></a></li>
        <?php if(isAdmin() && Auth::User()->can('view', new \Tobuli\Entities\User())): ?>
            <li><a href="#device-form-users" role="tab" data-toggle="tab"><?php echo trans('front.users'); ?></a></li>
        <?php endif; ?>
        <li><a href="#device-form-icons" role="tab" data-toggle="tab"><?php echo trans('front.icons'); ?></a></li>
        <li><a href="#device-form-advanced" role="tab" data-toggle="tab"><?php echo trans('front.advanced'); ?></a></li>
        <li><a href="#device-form-sensors" role="tab" data-toggle="tab"><?php echo trans('front.sensors'); ?></a></li>
        <li><a href="#device-form-services" role="tab" data-toggle="tab"><?php echo trans('front.services'); ?></a></li>
        <li><a href="#device-form-accuracy" role="tab" data-toggle="tab"><?php echo trans('front.accuracy'); ?></a></li>
        <li><a href="#device-form-tail" role="tab" data-toggle="tab"><?php echo trans('front.tail'); ?></a></li>
        <?php if(expensesTypesExist()): ?>
            <li><a href="#device-form-expenses" role="tab" data-toggle="tab" data-url="<?php echo e(route('device_expenses.index', $item->id), false); ?>"><?php echo trans('front.expenses'); ?></a></li>
        <?php endif; ?>
        <?php if(Auth::User()->perm('device_camera', 'view')): ?>
            <li><a href="#device-form-cameras" role="tab" data-toggle="tab"><?php echo trans('front.cameras'); ?></a></li>
        <?php endif; ?>
        <?php if(Auth::user()->can('view', $item, 'custom_fields') && $item->hasCustomFields()): ?>
            <li><a href="#device-custom-fields" role="tab" data-toggle="tab"><?php echo trans('admin.custom_fields'); ?></a></li>
        <?php endif; ?>
        <?php if(Auth::user()->can('edit', $item, 'tags')): ?>
            <li><a href="#device-form-tags" role="tab" data-toggle="tab"><?php echo trans('front.tags'); ?></a></li>
        <?php endif; ?>
    </ul>

    <?php echo Form::open(['route' => 'devices.update', 'method' => 'PUT']); ?>

    <?php echo Form::hidden('id', $item->id); ?>


    <div class="tab-content">
        <div id="device-form-main" class="tab-pane active">
            <?php echo $__env->make('Frontend.Devices.partials.main', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>

        <?php if(isAdmin() && Auth::User()->can('view', new \Tobuli\Entities\User())): ?>
            <div id="device-form-users" class="tab-pane">
                <?php echo $__env->make('Frontend.Devices.partials.users', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            </div>
        <?php endif; ?>

        <div id="device-form-icons" class="tab-pane">
            <?php echo $__env->make('Frontend.Devices.partials.icons', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>

        <div id="device-form-advanced" class="tab-pane">
            <?php echo $__env->make('Frontend.Devices.partials.advanced', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>

        <div id="device-form-sensors" class="tab-pane">
            <?php echo $__env->make('Frontend.Devices.partials.sensors', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            <?php echo $__env->renderWhen(isAdmin(), 'Frontend.Devices.partials.sensor_group', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path'])); ?>
        </div>

        <div id="device-form-services" class="tab-pane">
            <?php echo $__env->make('Frontend.Devices.partials.services', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>

        <div id="device-form-accuracy" class="tab-pane">
            <?php echo $__env->make('Frontend.Devices.partials.accuracy', ['detectionFields' => true], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>

        <div id="device-form-tail" class="tab-pane">
            <?php echo $__env->make('Frontend.Devices.partials.tail', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>

        <?php if(expensesTypesExist()): ?>
            <div id="device-form-expenses" class="tab-pane"></div>
        <?php endif; ?>

        <?php if(Auth::User()->perm('device_camera', 'view')): ?>
            <div id="device-form-cameras" class="tab-pane">
                <?php echo $__env->make('Frontend.Devices.partials.cameras', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            </div>
        <?php endif; ?>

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
        $(document).ready(function () {

            var measurements = <?php echo json_encode($device_fuel_measurements); ?>;

            $(document).on('change', '#devices_edit select[name="fuel_measurement_id"]', function () {
                var val = $(this).val();

                $.each(measurements, function (index, value) {
                    if (value.id == val) {
                        $('.distance_title').html(value.distance_title);
                        $('.fuel_title').html(value.fuel_title);
                        $('.cost_title').html(value.cost_title);
                    }
                });
            });

            $(document).on('change', '#devices_edit input[name="enable_expiration_date"]', function () {
                if ($(this).prop('checked'))
                    $('input[name="expiration_date"]').removeAttr('disabled');
                else
                    $('input[name="expiration_date"]').attr('disabled', 'disabled');
            });

            $(document).on('change', '#devices_edit input[name="forward[active]"]', function () {
                if ($(this).prop('checked'))
                    $('input[name^="forward["]:not([name="forward[active]"])').removeAttr('disabled');
                else
                    $('input[name^="forward["]:not([name="forward[active]"])').attr('disabled', 'disabled');
            });


            $('select[name="device_icons_type"]').trigger('change');

            $('#devices_edit input[name="forward[active]"]').trigger('change');

            $('#devices_edit select[name="engine_hours"]').trigger('change');

            $('#devices_edit input[name="enable_expiration_date"]').trigger('change');

            $('#devices_edit select[name="fuel_measurement_id"]').trigger('change');
        });

        tables.set_config('device-form-services', {
            url: '<?php echo route('services.table', $item->id); ?>'
        });

        function services_create_modal_callback() {
            tables.get('device-form-services');
        }

        function services_edit_modal_callback() {
            tables.get('device-form-services');
        }

        function services_destroy_modal_callback() {
            tables.get('device-form-services');
        }

        tables.set_config('device-form-sensors', {
            url: '<?php echo route('sensors.index', $item->id); ?>'
        });

        function sensors_create_modal_callback() {
            tables.get('device-form-sensors');
        }

        function sensors_edit_modal_callback() {
            tables.get('device-form-sensors');
        }

        function sensors_destroy_modal_callback() {
            tables.get('device-form-sensors');
        }

        tables.set_config('device-form-cameras', {
            url: '<?php echo route('device_camera.index', $item->id); ?>'
        });

        function device_camera_create_modal_callback() {
            tables.get('device-form-cameras');
        }

        function device_camera_edit_modal_callback() {
            tables.get('device-form-cameras');
        }

        function device_camera_destroy_modal_callback() {
            tables.get('device-form-cameras');
        }

        function set_engine_hours_modal_callback() {
            app.devices.loadData(<?php echo e($item->id, false); ?>);
        }
    </script>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('buttons'); ?>
    <button type="button" class="btn btn-action update"><?php echo trans('global.save'); ?></button>
    <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo trans('global.cancel'); ?></button>
    <?php if(Auth::User()->perm('devices', 'remove')): ?>
        <a href="javascript:" data-modal="objects_delete" class="btn btn-danger"
           data-url="<?php echo e(route("devices.do_destroy", ['id' => $item->id]), false); ?>">
            <?php echo e(trans('global.delete'), false); ?>

        </a>
    <?php endif; ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('Frontend.Layouts.modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Devices/edit.blade.php ENDPATH**/ ?>