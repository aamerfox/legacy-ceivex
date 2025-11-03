<?php $__env->startSection('content'); ?>
    <?php if(Session::has('messages')): ?>
        <div class="alert alert-success">
            <ul>
                <?php $__currentLoopData = Session::get('messages'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $message): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($message, false); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="panel panel-default" id="table_<?php echo e($section, false); ?>">

        <input type="hidden" name="sorting[sort_by]" value="<?php echo e($items->sorting['sort_by'], false); ?>" data-filter>
        <input type="hidden" name="sorting[sort]" value="<?php echo e($items->sorting['sort'], false); ?>" data-filter>

        <div class="panel-heading">
            <ul class="nav nav-tabs nav-icons pull-right">
                <?php if( Auth::User()->perm('devices', 'edit') ): ?>
                <li role="presentation" class="">
                    <a href="javascript:" type="button" class="" data-modal="devices_create" data-url="<?php echo e(route("devices.create"), false); ?>">
                        <i class="icon device-add" title="<?php echo e(trans('admin.add_new_device'), false); ?>"></i>
                    </a>
                </li>
                <li role="presentation" class="">
                    <a href="javascript:" type="button" class="" data-modal="<?php echo e($section, false); ?>_import" data-url="<?php echo e(route("admin.objects.import"), false); ?>">
                        <i class="icon device-import" title="<?php echo e(trans('front.import_devices'), false); ?>"></i>
                    </a>
                </li>
                <li role="presentation" class="">
                    <a href="javascript:" type="button" class="" data-modal="<?php echo e($section, false); ?>_export_modal" data-url="<?php echo e(route("admin.objects.export_modal"), false); ?>">
                        <i class="fa fa-download" title="<?php echo e(trans('admin.export_devices'), false); ?>"></i>
                    </a>
                </li>
                <?php endif; ?>
                <?php if(config('addon.devices_bulk_delete') && Auth::User()->isAdmin()): ?>
                    <li role="presentation" class="">
                        <a href="javascript:" type="button" data-modal="<?php echo e($section, false); ?>_bulk_delete"
                           data-url="<?php echo e(route('admin.objects.bulk_delete'), false); ?>">
                            <i class="fa fa-trash" title="Bulk delete"></i>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="panel-title"><i class="icon device"></i> <?php echo e(trans('admin.'.$section), false); ?></div>

            <div class="panel-form">
                <div class="form-group search">
                    <?php echo Form::text('search_phrase', null, ['class' => 'form-control', 'placeholder' => trans('admin.search_it'), 'data-filter' => 'true']); ?>

                </div>
            </div>
        </div>

        <div class="panel-body" data-table>
            <?php echo $__env->make('Admin.'.ucfirst($section).'.table', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('javascript'); ?>
<script>
    tables.set_config('table_<?php echo e($section, false); ?>', {
        url: '<?php echo e(route("admin.{$section}.index"), false); ?>',
        do_destroy: {
            url: '<?php echo e(route("admin.objects.do_destroy"), false); ?>',
            modal: '<?php echo e($section, false); ?>_delete',
            method: 'POST',
            content: true,
        },
        assign: {
            url: '<?php echo e(route("admin.objects.assignForm"), false); ?>',
            modal: '<?php echo e($section, false); ?>_assign',
            method: 'POST',
            content: true,
        },
        set_active: {
            url: '<?php echo e(route("admin.objects.set_active", 1), false); ?>',
            method: 'POST'
        },
        set_inactive: {
            url: '<?php echo e(route("admin.objects.set_active", 0), false); ?>',
            method: 'POST'
        }
    });

    function <?php echo e($section, false); ?>_assign_modal_callback() {
        tables.get('table_<?php echo e($section, false); ?>');
    }

    function <?php echo e($section, false); ?>_edit_modal_callback() {
        tables.get('table_<?php echo e($section, false); ?>');
    }

    function <?php echo e($section, false); ?>_create_modal_callback() {
        tables.get('table_<?php echo e($section, false); ?>');
    }

    function <?php echo e($section, false); ?>_import_modal_callback() {
        tables.get('table_<?php echo e($section, false); ?>');
    }

    function <?php echo e($section, false); ?>_delete_modal_callback() {
        tables.get('table_<?php echo e($section, false); ?>');
    }

    $(document).on('bulk_delete_object', function (e, res) {
        $('#objects_bulk_delete .alert-success').css('display', 'block').html(res.content);
    });

</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('Admin.Layouts.default', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Admin/Objects/index.blade.php ENDPATH**/ ?>