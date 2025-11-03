<div class="widget widget-recent-events" id="widget-recent-events" data-id="<?php echo e($device->id ?? '', false); ?>">
    <div class="widget-heading">
        <div class="widget-title">
            <i class="icon event"></i> <?php echo e(trans('front.recent_events'), false); ?>

        </div>
    </div>

    <div class="widget-body">
        <?php if(isset($recent_events) && count($recent_events)): ?>
            <table class="table">
                <tbody>
                    <?php $__currentLoopData = $recent_events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr onclick="app.events.select(<?php echo e($event->id, false); ?>);">
                            <td><?php echo e($event->timePassed, false); ?></td>
                            <td rel="tooltip" data-placement="top" title="<?php echo $event->title; ?>"><?php echo e($event->title, false); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        <?php endif; ?>
        <div class="widget-empty">
            <p><?php echo e(trans('front.no_events'), false); ?></p>
        </div>
    </div>
</div>
<?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Widgets/recent_events.blade.php ENDPATH**/ ?>