<div class="form-group">
    <div class="checkbox">
        <?php echo Form::hidden('valid_by_avg_speed', 0); ?>

        <?php echo Form::checkbox('valid_by_avg_speed', 1, $item->valid_by_avg_speed); ?>

        <?php echo Form::label('valid_by_avg_speed', trans('front.valid_by_avg_speed')); ?>

    </div>
</div>

<?php if(!empty($detectionFields)): ?>
    <div class="form-group">
        <?php echo Form::label('engine_hours', trans('validation.attributes.ignition_detection').':'); ?>

        <?php echo Form::select('engine_hours', $engine_hours, $item->engine_hours, ['class' => 'form-control']); ?>

    </div>

    <div class="form-group ignition_detection_engine">
        <?php echo Form::label('detect_engine', trans('validation.attributes.detect_engine').':'); ?>

        <?php echo Form::select('detect_engine', $detect_engine, $item->detect_engine, ['class' => 'form-control']); ?>

    </div>

    <div class="form-group">
        <?php echo Form::label('detect_speed', trans('validation.attributes.detect_speed').':'); ?>

        <?php echo Form::select('detect_speed', $detect_speed, $item->detect_speed, ['class' => 'form-control']); ?>

    </div>
<?php endif; ?>

<?php if(Auth::user()->can('view', $item, 'max_speed')): ?>
    <div class="form-group">
        <?php $disabled = !Auth::user()->can('edit', $item, 'max_speed') ?>

        <?php echo Form::label('max_speed', trans('validation.attributes.max_speed') . ':'); ?>

        <div class="input-group">
            <div class="checkbox input-group-btn">
                <?php echo Form::hidden('max_speed'); ?>

                <?php echo Form::checkbox('enable_max_speed', 1, (bool)$item->max_speed, ['data-disabler' => '#max_speed_input;disable'] + ($disabled ? ['disabled' => 'disabled'] : [])); ?>

                <?php echo Form::label(null); ?>

            </div>
            <?php echo Form::text('max_speed', $item->max_speed, ['class' => 'form-control', 'id' => 'max_speed_input'] + ($disabled ? ['disabled' => 'disabled'] : [])); ?>

        </div>
    </div>
<?php endif; ?>

<div class="form-group">
    <?php echo Form::label('min_moving_speed', trans('validation.attributes.min_moving_speed').' ('.trans('front.affects_stops_track',['default'=>6]).'):'); ?>

    <?php echo Form::text('min_moving_speed', $item->min_moving_speed, ['class' => 'form-control']); ?>

</div>
<div class="form-group">
    <?php echo Form::label('min_fuel_fillings', trans('validation.attributes.min_fuel_fillings').' ('.trans('front.default_value',['default'=>10]).'):'); ?>

    <?php echo Form::text('min_fuel_fillings', $item->min_fuel_fillings, ['class' => 'form-control']); ?>

</div>
<div class="form-group">
    <?php echo Form::label('min_fuel_thefts', trans('validation.attributes.min_fuel_thefts').' ('.trans('front.default_value',['default'=>10]).'):'); ?>

    <?php echo Form::text('min_fuel_thefts', $item->min_fuel_thefts, ['class' => 'form-control']); ?>

</div>
<div class="form-group">
    <?php echo Form::label('fuel_detect_sec_after_stop', trans('validation.attributes.fuel_detect_sec_after_stop').':'); ?>

    <div class="input-group">
        <div class="checkbox input-group-btn">
            <?php echo Form::hidden('fuel_detect_sec_after_stop'); ?>

            <?php echo Form::checkbox('enable_fuel_detect_sec_after_stop', 1, (bool)$item->fuel_detect_sec_after_stop, ['data-disabler' => 'select[name="fuel_detect_sec_after_stop"];disable']); ?>

            <?php echo Form::label(null); ?>

        </div>
        <?php echo Form::select('fuel_detect_sec_after_stop', $fuel_detect_sec_after_stop_options, $item->fuel_detect_sec_after_stop, ['class' => 'form-control']); ?>

    </div>
</div>

<?php if(Auth::user()->can('view', $item, 'lbs')): ?>
    <div class="form-group">
        <?php if(Auth::user()->can('edit', $item, 'lbs')): ?>
            <div class="checkbox">
                <?php echo Form::hidden('lbs', 0); ?>

                <?php echo Form::checkbox('lbs', 1, (bool)$item->lbs); ?>

                <?php echo Form::label(null, trans('validation.attributes.lbs')); ?>

            </div>
        <?php else: ?>
            <div class="checkbox">
                <?php echo Form::checkbox('lbs', 1, (bool)$item->lbs, ['disabled' => 'disabled']); ?>

                <?php echo Form::label(null, trans('validation.attributes.lbs')); ?>

            </div>
        <?php endif; ?>
        <small><?php echo trans('front.lbs_explanation'); ?></small>
    </div>
<?php endif; ?><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Devices/partials/accuracy.blade.php ENDPATH**/ ?>