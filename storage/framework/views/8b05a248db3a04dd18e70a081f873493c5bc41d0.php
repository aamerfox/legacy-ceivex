<div class="widget widget-device">
    <div class="widget-heading">
        <div class="widget-title">
            <div class="widget-actions">
                <span data-device="status"></span> <span data-device="status-text"></span>
            </div>
            <i class="icon device"></i>
            <span data-device="name"></span>
        </div>
    </div>
    <div class="widget-body">
        <table class="table">
            <tbody>
            <tr>
                <td><?php echo e(trans('front.address'), false); ?>:</td>
                <td class="<?php echo e(settings('plugins.device_widget_full_address.status') ? 'full-text' : '', false); ?>">
                    <span class="pull-right p-relative"><span data-device="preview"></span></span>
                    <span data-device="address" data-preview="true"></span>
                </td>
            </tr>
            <tr>
                <td><?php echo e(trans('front.time'), false); ?>:</td>
                <td><span data-device="time"></span></td>
            </tr>
            <tr>
                <td><?php echo e(trans('front.stop_duration'), false); ?>:</td>
                <td><span data-device="stop_duration"></span></td>
            </tr>
            <tr>
                <td><?php echo e(trans('front.driver'), false); ?>:</td>
                <td><span data-device="driver.name"></span></td>
            </tr>
            </tbody>
        </table>
    </div>
</div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Widgets/device.blade.php ENDPATH**/ ?>