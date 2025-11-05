<?php echo $__env->yieldContent('head'); ?>

<div class="modal-dialog <?php echo $__env->yieldContent('modal_class'); ?>">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true"><span>×</span></button>
            <h4 class="modal-title"><?php echo $__env->yieldContent('title'); ?></h4>
        </div>
        <div class="modal-body">
            <?php echo $__env->yieldContent('body'); ?>
            <?php $__env->startSection('content'); ?>
            <div class="buttons">
                <?php $__env->startSection('buttons'); ?>
                    <button type="button" class="btn btn-action" data-submit="modal"><?php echo trans('global.save'); ?></button>
                    <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo trans('global.cancel'); ?></button>
                <?php echo $__env->yieldSection(); ?>
            </div>
            <?php echo $__env->yieldSection(); ?>
        </div>
        <div class="modal-footer">
            
        </div>
    </div>

    <?php echo $__env->yieldContent('scripts'); ?>
</div><?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/Layouts/modal.blade.php ENDPATH**/ ?>