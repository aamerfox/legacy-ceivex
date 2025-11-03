<div class="form-group">
    <?php echo Form::label('device_icons_type', trans('validation.attributes.icon_type').':'); ?>

    <?php echo Form::select('device_icons_type', $icons_type, $item->icon->type ?? null, ['class' => 'form-control']); ?>

</div>

<?php echo Form::hidden('icon_id', 0); ?>

<?php $__currentLoopData = $device_icons_grouped; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group => $icons): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div data-disablable="#device_icons_type;hide-disable;<?php echo e($group, false); ?>">
        <div class="form-group">
            <?php echo Form::label(null, trans('validation.attributes.icon_id').':'); ?>

        </div>
        <div class="icon-list">
            <?php $__currentLoopData = $icons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $icon): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="checkbox-inline">
                    <?php echo Form::radio('icon_id', $icon->id, ($item['icon_id'] == $icon['id'])); ?>

                    <label>
                        <img src="<?php echo asset($icon->path); ?>" alt="ICON"
                             style="width: <?php echo $icon->width; ?>px; height: <?php echo $icon->height; ?>px;"/>
                    </label>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<div data-disablable="#device_icons_type;hide;arrow">
    <div class="form-group">
        <?php echo Form::label('icon_moving', trans('front.moving').':'); ?>

        <?php echo Form::select('icon_moving', $device_icon_colors, $item->icon_colors['moving'] ?? settings('device.status_colors.colors.moving'), ['class' => 'form-control']); ?>

    </div>
    <div class="form-group">
        <?php echo Form::label('icon_stopped', trans('front.stopped').':'); ?>

        <?php echo Form::select('icon_stopped', $device_icon_colors, $item->icon_colors['stopped'] ?? settings('device.status_colors.colors.stopped'), ['class' => 'form-control']); ?>

    </div>
    <div class="form-group">
        <?php echo Form::label('icon_offline', trans('front.offline').':'); ?>

        <?php echo Form::select('icon_offline', $device_icon_colors, $item->icon_colors['offline'] ?? settings('device.status_colors.colors.offline'), ['class' => 'form-control']); ?>

    </div>
    <div class="form-group">
        <?php echo Form::label('icon_engine', trans('front.engine_idle').':'); ?>

        <?php echo Form::select('icon_engine', $device_icon_colors, $item->icon_colors['engine'] ?? settings('device.status_colors.colors.engine'), ['class' => 'form-control']); ?>

    </div>

    <?php if(\Tobuli\Sensors\Types\Blocked::isEnabled()): ?>
        <div class="form-group">
            <?php echo Form::label('icon_blocked', trans('front.blocked').':'); ?>

            <?php echo Form::select('icon_blocked', $device_icon_colors, $item->icon_colors['blocked'] ?? settings('device.status_colors.colors.blocked'), ['class' => 'form-control']); ?>

        </div>
    <?php endif; ?>
</div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Devices/partials/icons.blade.php ENDPATH**/ ?>