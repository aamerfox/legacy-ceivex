<?php $__env->startSection('content'); ?>

    <div class="panel panel-default" id="table_<?php echo e($section, false); ?>">

        <input type="hidden" name="sorting[sort_by]" value="<?php echo e($items->sorting['sort_by'], false); ?>" data-filter>
        <input type="hidden" name="sorting[sort]" value="<?php echo e($items->sorting['sort'], false); ?>" data-filter>

        <div class="panel-heading">
            <ul class="nav nav-tabs nav-icons pull-right">
                <li role="presentation" class="">
                    <a href="javascript:" type="button" class="" data-modal="<?php echo e($section, false); ?>_create" data-url="<?php echo e(route("admin.{$section}.create"), false); ?>">
                        <i class="icon user-add" title="<?php echo e(trans('admin.add_new_user'), false); ?>"></i>
                    </a>
                </li>
                <?php if( Auth::User()->perm('devices', 'edit') ): ?>
                <li role="presentation" class="">
                    <a href="javascript:" type="button" class="" data-modal="devices_create" data-url="<?php echo e(route("devices.create"), false); ?>">
                        <i class="icon device-add" title="<?php echo e(trans('admin.add_new_device'), false); ?>"></i>
                    </a>
                </li>
                <li role="presentation" class="">
                    <a href="javascript:" type="button" class="" data-modal="devices_import" data-url="<?php echo e(route("admin.objects.import"), false); ?>">
                        <i class="icon device-import" title="<?php echo e(trans('front.import_devices'), false); ?>"></i>
                    </a>
                </li>
                <?php endif; ?>
                <?php if( Auth::User()->perm('geofences', 'view') ): ?>
                <li role="presentation" class="">
                    <a href="javascript:" type="button" class="" data-modal="geofences_import" data-url="<?php echo e(route("admin.clients.import_geofences"), false); ?>">
                        <i class="icon geofence-import" title="<?php echo e(trans('front.import_geofences'), false); ?>"></i>
                    </a>
                </li>
                <?php endif; ?>
                <?php if( Auth::User()->perm('poi', 'view') ): ?>
                <li role="presentation" class="">
                    <a href="javascript:" type="button" class="" data-modal="poi_import" data-url="<?php echo e(route("admin.clients.import_poi"), false); ?>">
                        <i class="icon poi-import" title="<?php echo e(trans('front.import_map_icon'), false); ?>"></i>
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <div class="panel-title"><i class="icon user"></i> <?php echo trans('admin.users'); ?></div>

            <div class="panel-form">
                <div class="form-group search">
                    <?php echo Form::text('search_phrase', null, ['class' => 'form-control', 'placeholder' => trans('admin.search_it'), 'data-filter' => 'true']); ?>

                </div>
                <div class="form-group search">
                    <?php echo Form::text('search_device', null, ['class' => 'form-control', 'placeholder' => trans('admin.search_device_imei'), 'data-filter' => 'true']); ?>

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
    $(document).ready(function() {
        $(document).on('change', 'input[name="enable_devices_limit"]', function() {
            if ($(this).prop('checked'))
                $('input[name="devices_limit"]').removeAttr('disabled');
            else
                $('input[name="devices_limit"]').attr('disabled', 'disabled');
        });

        $(document).on('change', 'input[name="enable_expiration_date"]', function() {
            if ($(this).prop('checked'))
                $('input[name="expiration_date"]').removeAttr('disabled');
            else
                $('input[name="expiration_date"]').attr('disabled', 'disabled');
        });

        $(document).on('change', 'input[name="password_generate"]', function() {
            var
                $this = $(this),
                _checked = $this.is(':checked'),
                $siblings = $('input[name="password_generate"]').not(this);

            if (_checked) {
                $siblings.prop('checked', false);
                $siblings.removeAttr('checked');
                $siblings.trigger('change');

                $this.prop('checked', true);
                $this.attr('checked', 'checked');
            }
        });

        $(document).on('change', 'select[name="billing_plan_id"], select[name="group_id"]', function () {
            var el = $(this);
            var url = el.data('url');
            var parent = el.closest('.modal-dialog');
            var table = parent.find('.user_permissions_ajax');
            var user_id = parent.find('input[name="id"]').val();

            var data = {
                id: el.val(),
                user_id: user_id
            };

            if (el.attr('name') === 'group_id') {
                var billing_plan_select = $('select[name="billing_plan_id"]');

                if (billing_plan_select.length > 0 && billing_plan_select.val() != 0)
                    return;

                data = {
                    group_id: el.val(),
                    user_id: user_id
                };
            }


            $.ajax({
                type: 'GET',
                dataType: "html",
                url: url,
                data: data,
                beforeSend: function() {
                    loader.add( table );
                },
                success: function(res){
                    table.html(res);
                },
                complete: function() {
                    loader.remove( table );
                },
            });
        });
    });

    tables.set_config('table_<?php echo e($section, false); ?>', {
        url:'<?php echo e(route("admin.{$section}.index"), false); ?>',
        do_destroy: {
            url: '<?php echo e(route("admin.{$section}.do_destroy"), false); ?>',
            modal: '<?php echo e($section, false); ?>_delete',
            method: 'POST',
            content: true,
        },
        set_active: {
            url: '<?php echo e(route("admin.{$section}.set_active", 1), false); ?>',
            method: 'POST'
        },
        set_inactive: {
            url: '<?php echo e(route("admin.{$section}.set_active", 0), false); ?>',
            method: 'POST'
        }
    });

    function <?php echo e($section, false); ?>_edit_modal_callback() {
        tables.get('table_<?php echo e($section, false); ?>');
    }

    function <?php echo e($section, false); ?>_create_modal_callback() {
        tables.get('table_<?php echo e($section, false); ?>');
    }


    function <?php echo e($section, false); ?>_delete_modal_callback() {
        tables.get('table_<?php echo e($section, false); ?>');
    }

    function devices_import_modal_callback() {
        tables.get('table_<?php echo e($section, false); ?>');
    }
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('Admin.Layouts.default', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Admin/Clients/index.blade.php ENDPATH**/ ?>