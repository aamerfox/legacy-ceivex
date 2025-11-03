<div class="form-group">
    <?php echo Form::label('user_id', trans('validation.attributes.user').':'); ?>

    <?php echo Form::select('user_id[]', [], auth()->user()->id, [
        'class' => 'form-control multiexpand half',
        'multiple' => 'multiple',
        'data-live-search' => 'true',
        'data-actions-box' => 'true',
        'data-ajax' => isset($item->id) ? route('devices.users.get', $item->id) : route('devices.users.index')
        ]); ?>

</div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Devices/partials/users.blade.php ENDPATH**/ ?>