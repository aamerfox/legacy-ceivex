<div id="widget-location" class="widget widget-device">
    <div class="widget-heading">
        <div class="widget-title">
            <i class="icon address"></i> <?php echo e(trans('front.location'), false); ?>

        </div>
    </div>

    <div class="widget-body">
        <table class="table">
            <tbody>
            <tr>
                <td><?php echo e(trans('front.city'), false); ?>:</td>
                <td><?php echo e($location['city'] ?? '-', false); ?></td>
            </tr>
            <tr>
                <td><?php echo e(trans('front.road'), false); ?>:</td>
                <td><?php echo e($location['road'] ?? '-', false); ?></td>
            </tr>
            <tr>
                <td><?php echo e(trans('front.house'), false); ?>:</td>
                <td><?php echo e($location['house'] ?? '-', false); ?></td>
            </tr>
            <tr>
                <td><?php echo e(trans('front.zip'), false); ?>:</td>
                <td><?php echo e($location['zip'] ?? '-', false); ?></td>
            </tr>
            </tbody>
        </table>
        <table class="table">
            <tbody>
            <tr>
                <td><?php echo e(trans('front.country'), false); ?>:</td>
                <td><?php echo e($location['country'] ?? '-', false); ?></td>
            </tr>
            <tr>
                <td><?php echo e(trans('front.county'), false); ?>:</td>
                <td><?php echo e($location['county'] ?? '-', false); ?></td>
            </tr>
            <tr>
                <td><?php echo e(trans('front.state'), false); ?>:</td>
                <td><?php echo e($location['state'] ?? '-', false); ?></td>
            </tr>
            <tr>
                <td><?php echo e(trans('front.address'), false); ?>:</td>
                <td>
                    <?php if( ! (empty($location['lat']) && empty($location['lng']))): ?>
                        <span class="pull-right p-relative">
                        <a href="//maps.google.com/maps?q=<?php echo e($location['lat'], false); ?>,<?php echo e($location['lng'], false); ?>&amp;t=m&amp;hl=en" target="_blank" class="btn btn-xs btn-default"><i class="icon eye"></i></a>
                    </span>
                    <?php endif; ?>
                    <?php echo e($location['address'] ?? '-', false); ?>

                </td>
            </tr>
            </tbody>
        </table>
    </div>
</div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Widgets/location.blade.php ENDPATH**/ ?>