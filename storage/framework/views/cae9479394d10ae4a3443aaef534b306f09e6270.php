<?php $__env->startSection('title'); ?>
    <?php echo trans('global.add'); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('body'); ?>

    <?php echo Form::open(['route' => ['devices_groups.store'], 'method' => 'POST']); ?>

    <div class="form-group">
        <?php echo Form::label('title', trans('validation.attributes.title').':'); ?>

        <?php echo Form::text('title', null, ['class' => 'form-control']); ?>

    </div>

    <?php if((isAdmin() || isManager()) && Auth::User()->perm('branches', 'view')): ?>
        <div class="form-group">
            <?php echo Form::label('branch_id', trans('validation.attributes.branch_id').':'); ?>

            <?php echo Form::select('branch_id', $branches ?? [], null, [
                'class' => 'form-control',
                'data-live-search' => 'true'
            ]); ?>

        </div>
    <?php endif; ?>

    <?php if(Auth::User()->perm('forwards', 'view')): ?>
        <div class="form-group">
            <?php echo Form::label('forwards', trans('validation.attributes.forwards').':'); ?>

            <?php echo Form::select('forwards[]', $forwards->pluck('title', 'id'), null, ['class' => 'form-control', 'multiple' => 'multiple', 'data-live-search' => 'true']); ?>

        </div>
    <?php endif; ?>

    <div class="form-group">
        <?php echo Form::label('devices', trans('validation.attributes.devices').':'); ?>

        <?php echo Form::select('devices[]', [], null, [
            'class' => 'form-control multiexpand',
            'multiple' => 'multiple',
            'data-live-search' => 'true',
            'data-actions-box' => 'true',
            'data-ajax' => route('devices_groups.devices')
        ]); ?>

    </div>
    <?php echo Form::close(); ?>


    <script>
        function devices_groups_create_modal_callback() {
            app.devices.list();
        }
    </script>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('buttons'); ?>
    <button type="button" class="btn btn-action update"><?php echo trans('global.save'); ?></button>
    <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo trans('global.cancel'); ?></button>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('Frontend.Layouts.modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/DevicesGroups/create.blade.php ENDPATH**/ ?>