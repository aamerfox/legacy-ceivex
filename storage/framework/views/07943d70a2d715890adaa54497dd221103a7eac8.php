<div class="table-responsive">
    <table class="table table-list" data-toggle="multiCheckbox">
        <thead>
            <tr>
                <?php echo tableHeaderCheckall(['delete_url' => trans('admin.delete_selected')]); ?>

                <?php echo tableHeader('validation.attributes.name'); ?>

                <?php echo tableHeader('validation.attributes.type'); ?>

                <?php echo tableHeader('validation.attributes.format'); ?>

                <?php echo tableHeader('admin.size'); ?>

                <?php echo tableHeader('validation.attributes.send_to_email'); ?>

                <?php echo tableHeader('global.is_send'); ?>

                <?php if($showFtp): ?>
                    <?php echo tableHeader('global.is_uploaded'); ?>

                    <?php echo tableHeader('global.title_danger'); ?>

                <?php endif; ?>
                <th></th>
            </tr>
        </thead>

        <?php
            $yes = trans('global.yes');
            $no = trans('global.no');
        ?>

        <tbody>
        <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
                <td>
                    <div class="checkbox">
                        <input type="checkbox" class="checkboxes" value="<?php echo e($log->id, false); ?>">
                        <label></label>
                    </div>
                </td>
                <td>
                    <?php echo e($log->title, false); ?>

                </td>
                <td>
                    <?php echo e($log->type_text, false); ?>

                </td>
                <td>
                    <?php echo e($log->format_text, false); ?>

                </td>
                <td>
                    <?php echo e(formatBytes( $log->size ), false); ?>

                </td>
                <td class="user-list" title="<?php echo e($log->email, false); ?>">
                    <?php echo e($log->email, false); ?>

                </td>
                <?php if($showFtp): ?>
                    <td>
                        <?php echo e($log->is_send ? $yes : $no, false); ?>

                    </td>
                    <td>
                        <?php echo e($log->is_upload ? $yes : $no, false); ?>

                    </td>
                    <td>
                        <?php echo $log->error ? tooltipMark($log->error) : ''; ?>

                    </td>
                <?php else: ?>
                    <td>
                        <span title="<?php echo e($log->error, false); ?>"><?php echo e($log->is_send ? $yes : $no, false); ?></span>
                    </td>
                <?php endif; ?>
                <td class="actions">
                    <a href="<?php echo e(route('reports.log_download', $log->id), false); ?>"><i class="icon download"></i></a>
                    <a href="<?php echo e(route('reports.log_destroy'), false); ?>" class="js-confirm-link remove-icon" data-confirm="<?php echo e(trans('admin.do_delete'), false); ?>" data-id="<?php echo e($log->id, false); ?>" data-method="DELETE" alt="<?php echo e(trans('global.delete'), false); ?>">
                        <i class="icon delete"></i>
                    </a>
                </td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
                <td colspan="<?php echo e($showFtp ? 10 : 8, false); ?>" class="no-data">
                    <?php echo e(trans('admin.no_data'), false); ?>

                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="nav-pagination">
    <?php echo $logs->setPath(route('reports.logs'))->render(); ?>

</div>

<div class="modal" id="js-confirm-link" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-body">
                loading
            </div>
            <div class="modal-footer">
                <button type="button" value="cancel" class="btn btn-default" data-dismiss="modal"><?php echo e(trans('admin.cancel'), false); ?></button>
                <button type="button" value="confirm" class="btn btn-action submit js-confirm-link-yes"><?php echo e(trans('admin.confirm'), false); ?></button>
            </div>
        </div>
    </div>
</div><?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/Reports/logs.blade.php ENDPATH**/ ?>