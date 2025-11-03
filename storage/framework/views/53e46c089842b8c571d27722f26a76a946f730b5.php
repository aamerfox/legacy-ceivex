<div class="form-group">
    <?php echo Form::label('sensor_group_id', trans('validation.attributes.sensor_group_id').':'); ?>

    <?php echo Form::select('sensor_group_id', $sensor_groups, null, ['class' => 'form-control']); ?>

</div>
<?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/Devices/partials/sensor_group.blade.php ENDPATH**/ ?>