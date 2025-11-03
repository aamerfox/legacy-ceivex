<div class="widget widget-locking" id="widget-locking">
    <div class="widget-heading">
        <div class="widget-title">
            <i class="icon lock"></i> <?php echo e(trans('front.locking_widget'), false); ?>

        </div>
    </div>
    <div class="widget-body">
        <table class="table">
            <tbody>
                <tr>
                    <td><?php echo e(trans('validation.attributes.status'), false); ?></td>
                    <td>
                        <span class="status-message"><?php echo e(trans('front.locked'), false); ?></span>

                        <span class="pull-right p-relative">
                            <a href="javascript:" data-url="" data-modal="unlock_lock" class="btn btn-xs btn-default" role="button" rel="tooltip" title="<?php echo trans('front.unlock'); ?>">
                                <i class="icon lock" id="lock-status-icon"></i>
                            </a>
                        </span>
                    </td>
                </tr>
                <tr><td colspan="2">&nbsp;</td></tr>
                <tr>
                    <td colspan="2">
                        <a href="javascript:" class="btn btn-default center-block" data-url="" data-modal="lock_history" type="button">
                            <?php echo e(trans('front.history'), false); ?>

                        </a>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/Widgets/locking.blade.php ENDPATH**/ ?>