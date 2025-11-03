<div class="widget widget-gprs-command" id="widget-gprs-command">
    <?php echo Form::hidden('device_id', $device_id ?? null); ?>


    <div class="widget-heading">
        <div class="widget-title">
            <i class="icon send-command"></i> <?php echo e(trans('front.gprs_command'), false); ?>

        </div>
    </div>
    <div class="widget-body">
        <?php if(isset($commands) && count($commands)): ?>
            <table class="table">
                <tbody>
                    <?php $__currentLoopData = $commands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $command): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <?php echo Form::hidden('type', $command['type']); ?>


                            <?php if(isset($command['attributes'])): ?>
                                <?php $__currentLoopData = $command['attributes']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attribute): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php echo Form::hidden($attribute->getName(), $attribute->getDefault()); ?>

                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php endif; ?>
                            <td rel="tooltip" data-placement="top" title="<?php echo e($command['title'], false); ?>">
                                <?php echo e($command['title'], false); ?>

                            </td>
                            <td>
                                <button type="button" class="btn btn-default btn-xs send-command"><i class="icon send-command"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Widgets/gprs_command.blade.php ENDPATH**/ ?>