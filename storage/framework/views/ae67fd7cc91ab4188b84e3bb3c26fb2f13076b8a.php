<div class="modal-dialog">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h4 class="modal-title"><?php echo e(trans('global.title_'.$type), false); ?></h4>
        </div>
        <div class="modal-body">
            <div class="alert alert-<?php echo e($type, false); ?>" role="alert"><?php echo e($message, false); ?></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-primary" data-dismiss="modal"><?php echo e(trans('global.close'), false); ?></button>
        </div>
    </div>
</div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Layouts/partials/modal_warning.blade.php ENDPATH**/ ?>