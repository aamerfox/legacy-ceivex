<div class="widget widget-device">
    <div class="widget-heading">
        <div class="widget-title">
            <i class="icon driver"></i> <?php echo e(trans('front.driver'), false); ?>

        </div>
    </div>
    <div class="widget-body">
        <table class="table">
            <tbody>
            <tr>
                <td><?php echo e(trans('validation.attributes.name'), false); ?>:</td>
                <td><span data-device="driver.name"></span></td>
            </tr>
            <tr>
                <td><?php echo e(trans('validation.attributes.rfid'), false); ?>:</td>
                <td><span data-device="driver.rfid"></span></td>
            </tr>
            <tr>
                <td><?php echo e(trans('validation.attributes.phone'), false); ?>:</td>
                <td><span data-device="driver.phone"></span></td>
            </tr>
            <tr>
                <td><?php echo e(trans('validation.attributes.email'), false); ?>:</td>
                <td><span data-device="driver.email"></span></td>
            </tr>
            </tbody>
        </table>
    </div>
</div><?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/Widgets/driver.blade.php ENDPATH**/ ?>