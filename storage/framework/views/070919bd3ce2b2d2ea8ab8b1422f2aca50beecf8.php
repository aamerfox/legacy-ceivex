<div class="table_error"></div>
<div class="table-responsive">
    <table class="table table-list" data-toggle="multiCheckbox">
        <thead>
        <tr>
            <?php
                $multiActions = [];
                if (Auth::User()->perm('devices', 'remove')) {
                    $multiActions = array_merge($multiActions, ['do_destroy' => trans('admin.delete_selected')]);
                }
                if (Auth::User()->perm('devices', 'edit')) {
                    $multiActions = array_merge($multiActions, [
                        'assign' => trans('admin.assign_selected'),
                        'set_active' => trans('admin.activate_selected'),
                        'set_inactive' => trans('admin.inactivate_selected')
                    ]);
                }
            ?>

            <?php if( $multiActions ): ?>
                <?php echo tableHeaderCheckall($multiActions); ?>

            <?php endif; ?>
            <?php echo tableHeader('validation.attributes.active'); ?>

            <?php echo tableHeaderSort($items->sorting, 'devices.name', 'validation.attributes.name'); ?>

            <?php echo tableHeaderSort($items->sorting, 'devices.imei', 'validation.attributes.imei'); ?>

            <?php echo tableHeader('global.online', 'style="text-align:center;"'); ?>

            <?php echo tableHeaderSort($items->sorting, 'traccar_devices.server_time', 'admin.last_connection'); ?>

            <?php if(Auth::user()->can('view', new \Tobuli\Entities\Device(), 'expiration_date')): ?>
                    <?php echo tableHeaderSort($items->sorting, 'expiration_date', 'validation.attributes.expiration_date'); ?>

            <?php endif; ?>
            <?php echo tableHeader('validation.attributes.user'); ?>

            <?php echo tableHeader('admin.actions', 'style="text-align: right;"'); ?>

        </tr>
        </thead>

        <tbody>
        <?php if(count($collection = $items->getCollection())): ?>
            <?php $__currentLoopData = $collection; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <?php if( $multiActions ): ?>
                        <td>
                            <div class="checkbox">
                                <input type="checkbox" value="<?php echo $item->id; ?>">
                                <label></label>
                            </div>
                        </td>
                    <?php endif; ?>
                    <td>
                        <span class="label label-sm label-<?php echo $item->active ? 'success' : 'danger'; ?>">
                            <?php echo trans('validation.attributes.active'); ?>

                        </span>
                    </td>
                    <td>
                        <?php echo e($item->name, false); ?>

                    </td>
                    <td>
                        <?php echo e($item->imei, false); ?>

                    </td>
                    <td style="text-align: center">
                        <span
                                class="device-status"
                                style="background-color: <?php echo e($item->getStatusColor(), false); ?>"
                                data-toggle="tooltip"
                                title="<?php echo e(trans("global.{$item->getStatus()}"), false); ?>">
                        </span>
                    </td>
                    <td>
                        <?php echo e($item->server_time ? Formatter::time()->human($item->server_time) : trans('front.not_connected'), false); ?>

                    </td>
                    <?php if(Auth::user()->can('view', $item, 'expiration_date')): ?>
                        <td>
                            <?php echo e($item->hasExpireDate() ? Formatter::time()->human($item->expiration_date) : trans('front.unlimited'), false); ?>

                        </td>
                    <?php endif; ?>
                    <td class="user-list" title="<?php echo e($item->users_list, false); ?>">
                        <?php echo e($item->users_list, false); ?>

                    </td>
                    <td class="actions">
                        <div class="btn-group dropdown droparrow" data-position="fixed">
                            <i class="btn icon edit" data-toggle="dropdown" aria-haspopup="true"
                               aria-expanded="true"></i>
                            <ul class="dropdown-menu">
                                <?php if( Auth::User()->perm('devices', 'edit') ): ?>
                                    <li>
                                        <a href="javascript:" data-modal="devices_edit"
                                           data-url="<?php echo e(route("devices.edit", [$item->id, 1]), false); ?>">
                                            <?php echo e(trans('global.edit'), false); ?>

                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php if( Auth::User()->perm('devices', 'view') ): ?>
                                    <li>
                                        <a href="<?php echo e(route('devices.follow_map', [$item->id]), false); ?>" onClick="dialogWindow(event, '<?php echo e($item->name, false); ?>');" >
                                            <?php echo e(trans('front.follow'), false); ?>

                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php if(Auth::User()->perm('devices', 'view')): ?>
                                    <li>
                                        <a href="javascript:"
                                           data-modal="device_positions_backups"
                                           data-url="<?php echo e(route('admin.objects.positions_backups.index', $item->id), false); ?>">
                                            <?php echo e(trans('front.positions_backups'), false); ?>

                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php if( Auth::User()->perm('devices', 'edit') && $item->app_uuid ): ?>
                                    <li>
                                        <a href="<?php echo e(route("devices.do_reset_app_uuid", $item->id), false); ?>">
                                            <?php echo e(trans('front.reset_app_uuid'), false); ?>

                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php if( Auth::User()->perm('devices', 'remove') ): ?>
                                    <li>
                                        <a href="javascript:" data-modal="devices_delete"
                                           data-url="<?php echo e(route("devices.do_destroy", ['id' => $item->id]), false); ?>">
                                            <?php echo e(trans('global.delete'), false); ?>

                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php else: ?>
            <tr class="">
                <td class="no-data" colspan="7">
                    <?php echo trans('admin.no_data'); ?>

                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php echo $__env->make('admin::Layouts.partials.pagination', ['limitChoice' => 1], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Admin/Objects/table.blade.php ENDPATH**/ ?>