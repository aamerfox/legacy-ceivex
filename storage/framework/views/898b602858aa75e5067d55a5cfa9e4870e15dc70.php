<div class="action-block">
    <div class="panel-form">
        <div class="form-group search">
            <?php echo Form::text('search_phrase', null, [
                'class' => 'form-control',
                'placeholder' => trans('front.search'),
                'data-filter' => 'true',
                'role' => 'presentation',
                'autocomplete' => 'off'
            ]); ?>

        </div>
    </div>
    <a href="javascript:" class="btn btn-action" data-url="<?php echo route('devices_groups.create'); ?>" data-modal="table_devices_groups_create" type="button">
        <i class="icon add"></i> <?php echo e(trans('front.add_new'), false); ?>

    </a>
</div>
<div data-table>
    <?php echo $__env->make('Frontend.DevicesGroups.table', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
</div>

<script>
    tables.set_config('setup-form-object-groups', {
        url:'<?php echo e(route('devices_groups.table'), false); ?>'
    });
    function table_devices_groups_create_modal_callback() {
        tables.get('setup-form-object-groups');
        app.devices.list();
    }
    function table_devices_groups_edit_modal_callback() {
        tables.get('setup-form-object-groups');
        app.devices.list();
    }
    function table_devices_groups_destroy_modal_callback() {
        tables.get('setup-form-object-groups');
        app.devices.list();
    }
</script><?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Frontend/DevicesGroups/index.blade.php ENDPATH**/ ?>