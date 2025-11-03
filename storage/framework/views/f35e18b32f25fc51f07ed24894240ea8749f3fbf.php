<div class="table_error"></div>
<div class="table-responsive">
    <table class="table table-list" data-toggle="multiCheckbox">
        <thead>
        <tr>
            <?php echo tableHeaderCheckall([
                'do_destroy' => trans('admin.delete_selected'),
                'set_active' => trans('admin.activate_selected'),
                'set_inactive' => trans('admin.inactivate_selected'),
            ]); ?>

            <?php echo tableHeaderSort($items->sorting, 'active', NULL); ?>

            <?php echo tableHeaderSort($items->sorting, 'email'); ?>

            <?php if(Auth::User()->isAdmin()): ?>
                <?php echo tableHeaderSort($items->sorting, 'group_id'); ?>

                <?php echo tableHeaderSort($items->sorting, 'manager_id', trans('validation.attributes.manager_id')); ?>

            <?php endif; ?>
            <?php echo tableHeaderSort($items->sorting, 'devices_count', trans('front.devices')); ?>

            <?php if(Auth::User()->isAdmin()): ?>
                <?php echo tableHeaderSort($items->sorting, 'subusers_count', trans('admin.subusers')); ?>

            <?php endif; ?>
            <?php echo tableHeaderSort($items->sorting, 'devices_limit'); ?>

            <?php echo tableHeaderSort($items->sorting, 'subscription_expiration', trans('validation.attributes.expiration_date')); ?>

            <?php echo tableHeaderSort($items->sorting, 'loged_at'); ?>

            <?php echo tableHeader('admin.actions', 'style="text-align: right;"'); ?>

        </tr>
        </thead>

        <tbody>
        <?php if(count($collection = $items->getCollection())): ?>
            <?php $__currentLoopData = $collection; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td>
                        <div class="checkbox">
                            <input type="checkbox" value="<?php echo $item->id; ?>">
                            <label></label>
                        </div>
                    </td>
                    <td>
                        <span class="label label-sm label-<?php echo $item->active ? 'success' : 'danger'; ?>">
                            <?php echo trans('validation.attributes.active'); ?>

                        </span>
                    </td>
                    <td>
                        <?php echo $item->email; ?>

                    </td>
                    <?php if(Auth::User()->isAdmin()): ?>
                        <td>
                            <?php echo trans('admin.group_'.$item->group_id); ?>

                        </td>
                        <td>
                            <?php echo $item->manager->email ?? ''; ?>

                        </td>
                    <?php endif; ?>
                    <td>
                        <?php echo e($item->devices_count, false); ?>

                    </td>
                    <?php if(Auth::User()->isAdmin()): ?>
                        <td>
                            <?php echo e($item->subusers_count, false); ?>

                        </td>
                    <?php endif; ?>
                    <td>
                        <?php echo is_null($item->devices_limit) ? trans('front.unlimited') : $item->devices_limit; ?>

                        <?php echo e(!empty($item->billing_plan) ? "({$item->billing_plan->title})" : '', false); ?>

                    </td>
                    <td>
                        <?php echo $item->hasExpiration()
                                ? Formatter::time()->human($item->subscription_expiration)
                                : trans('front.unlimited'); ?>

                    </td>
                    <td>
                        <?php echo Formatter::time()->human($item->loged_at); ?>

                    </td>
                    <td class="actions">
                        <?php
                            $canEdit = auth()->user()->can('edit', $item);
                            $canLogin = auth()->user()->can('login_as', $item);
                        ?>

                        <?php if($canEdit || $canLogin): ?>
                            <div class="btn-group dropdown droparrow" data-position="fixed">
                                <i class="btn icon edit" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true"></i>
                                <ul class="dropdown-menu">
                                    <?php if($canEdit): ?>
                                        <li>
                                            <a href="javascript:" data-modal="<?php echo $section; ?>_edit" data-url="<?php echo route("admin.{$section}.edit", $item->id); ?>">
                                                <?php echo trans('global.edit'); ?>

                                            </a>
                                        </li>
                                    <?php endif; ?>

                                    <?php if($canLogin): ?>
                                        <li>
                                            <a href="javascript:" data-modal="<?php echo $section; ?>_login_as" data-url="<?php echo route("admin.{$section}.login_as", $item->id); ?>">
                                                <?php echo trans('front.login_as'); ?>

                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        <i class="btn icon ico-arrow-down"
                           type="button"
                           data-url="<?php echo e(route('admin.clients.get_devices', $item->id), false); ?>"
                           data-toggle="collapse"
                           data-target="#user-devices-<?php echo e($item->id, false); ?>">
                        </i>
                    </td>
                </tr>
                <tr class="row-table-inner">
                    <td colspan="13" id="user-devices-<?php echo e($item->id, false); ?>" aria-expanded="false" class="collapse"></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php else: ?>
            <tr class="">
                <td class="no-data" colspan="13">
                    <?php echo trans('admin.no_data'); ?>

                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php echo $__env->make('admin::Layouts.partials.pagination', ['limitChoice' => 1], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Admin/Clients/table.blade.php ENDPATH**/ ?>