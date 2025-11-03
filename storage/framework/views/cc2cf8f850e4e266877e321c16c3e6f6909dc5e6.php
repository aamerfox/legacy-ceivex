<div class="panel panel-default" style="margin:10px 0;">
    <div class="panel-heading clearfix">
        <div class="pull-left"><?php echo e(trans('admin.branches'), false); ?> — <?php echo e($company->name, false); ?></div>
        <div class="pull-right">
            <a href="javascript:" class="btn btn-action btn-sm" data-modal="table_branches_create" data-url="<?php echo e(route('admin.branches.create', $company->id), false); ?>">
                <i class="icon add"></i> <?php echo e(trans('front.add_new'), false); ?>

            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-list table-condensed">
            <thead>
            <tr>
                <th><?php echo e(trans('validation.attributes.name'), false); ?></th>
                <th><?php echo e(trans('validation.attributes.address'), false); ?></th>
                <th><?php echo e(trans('validation.attributes.created_at'), false); ?></th>
                <th class="action-column"><?php echo e(trans('global.action'), false); ?></th>
            </tr>
            </thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><?php echo e($item->name, false); ?></td>
                    <td><?php echo e(Str::limit($item->address, 80), false); ?></td>
                    <td><?php echo e(Formatter::time()->convert($item->created_at), false); ?></td>
                    <td>
                        <div class="btn-group">
                            <a href="javascript:" class="btn btn-sm btn-action" data-modal="table_branches_edit" data-url="<?php echo e(route('admin.branches.edit', [$company->id, $item->id]), false); ?>">
                                <i class="icon edit"></i>
                            </a>
                            <a href="<?php echo e(route('admin.branches.destroy', [$company->id, $item->id]), false); ?>" class="btn btn-sm btn-action js-confirm-link" data-method="DELETE" data-confirm="<?php echo e(trans('admin.do_delete'), false); ?>?">
                                <i class="icon delete"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="4"><?php echo e(trans('admin.no_data'), false); ?></td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Admin/Branches/inline_table.blade.php ENDPATH**/ ?>