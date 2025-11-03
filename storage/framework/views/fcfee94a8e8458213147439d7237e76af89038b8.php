<div class="form-group">
    <?php echo Form::label('tail_color', trans('validation.attributes.tail_color').':'); ?>

    <?php echo Form::text('tail_color', $item->tail_color, ['class' => 'form-control colorpicker']); ?>

</div>

<div class="form-group">
    <?php echo Form::label('tail_length', trans('validation.attributes.tail_length').' (0-10 '.trans('front.last_points').'):'); ?>

    <?php echo Form::text('tail_length', $item->tail_length, ['class' => 'form-control']); ?>

</div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Devices/partials/tail.blade.php ENDPATH**/ ?>