<?php if(!empty($items)): ?>
    <div class="history">
        <table class="table">
            <tbody>
            <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr data-history-id="<?php echo $key; ?>" class="<?php echo e($classes[$item['status']]['tr'], false); ?>" onClick="app.history.select( <?php echo $key; ?> );">
                    <td>
                        <span class="<?php echo e($classes[$item['status']]['class'], false); ?>">
                            <?php echo $classes[$item['status']]['sym']; ?>

                            <?php if(!empty($item['index'])): ?>
                                <span class="badge-history"><?php echo e($item['index'], false); ?></span>
                            <?php endif; ?>
                        </span>
                    </td>
                    <td>
                        <div class="row">
                            <div class="col-xs-12 col-sm-6 datetime">
                                <span class="time"><?php echo e($item['start']['time'], false); ?></span>
                                <span class="date"><?php echo e($item['start']['date'], false); ?></span>
                            </div>
                            <?php if(!empty($item['metas'])): ?>
                            <div class="col-xs-12 col-sm-6 duration">

                                <?php $__currentLoopData = $item['metas']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $meta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php if(in_array($key, ['duration', 'message'])): ?>
                                    <span><?php echo e($meta['value'], false); ?></span>
                                    <?php endif; ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if(settings('plugins.history_section_address.status')): ?>
                        <div class="row">
                            <div class="col-sm-12">
                                <br>
                                <span data-device="address" data-lat="<?php echo e($item['start']['lat'], false); ?>" data-lng="<?php echo e($item['start']['lng'], false); ?>"></span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>

    <script>
        window.history_items = <?php echo json_encode($items); ?>;
        window.history_sensors = <?php echo json_encode($sensors); ?>;
        initComponents($('.history'));
    </script>
<?php else: ?>
    <p class="no-results"><?php echo trans('front.no_history'); ?></p>

    <script>
        window.history_items = null;
        window.history_sensors = null;
    </script>
<?php endif; ?><?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Frontend/History/index.blade.php ENDPATH**/ ?>