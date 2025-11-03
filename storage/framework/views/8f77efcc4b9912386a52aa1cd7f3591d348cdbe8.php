

<?php $__env->startSection('title', trans('global.edit')); ?>

<?php $__env->startSection('body'); ?>
    <?php echo Form::open(['route' => 'admin.companies.update', 'method' => 'PUT']); ?>

    <?php echo Form::hidden('id', $item->id); ?>


    <?php if(Auth::user()->isAdmin() && $item->owner): ?>
        <div class="form-group">
            <?php echo Form::label('owner', trans("validation.attributes.manager_id") . ':'); ?>

            <?php echo Form::text('owner', $item->owner->email ?? null, ['class' => 'form-control', 'disabled' => 'disabled']); ?>

        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-sm-12">
            <div class="form-group">
                <?php echo Form::label("name", trans("validation.attributes.name") . ':'); ?>

                <?php echo Form::text("name", $item->name ?? null, ['class' => 'form-control']); ?>

            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <?php echo Form::label("registration_code", trans("validation.attributes.registration_code") . ':'); ?>

                <?php echo Form::text("registration_code", $item->registration_code ?? null, ['class' => 'form-control']); ?>

            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <?php echo Form::label("vat_number", trans("validation.attributes.vat_number") . ':'); ?>

                <?php echo Form::text("vat_number", $item->vat_number ?? null, ['class' => 'form-control']); ?>

            </div>
        </div>
        <div class="col-sm-12">
            <div class="form-group">
                <?php echo Form::label("address", trans("validation.attributes.address") . ':'); ?>

                <?php echo Form::text("address", $item->address ?? null, ['class' => 'form-control']); ?>

            </div>
        </div>
        <div class="col-sm-12">
            <div class="form-group">
                <?php echo Form::label('comment', trans('validation.attributes.comment') . ':'); ?>

                <?php echo Form::textarea('comment', $item->comment ?? null, ['class' => 'form-control']); ?>

            </div>
        </div>
    </div>

    <?php echo Form::close(); ?>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('Frontend.Layouts.modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Admin/Companies/edit.blade.php ENDPATH**/ ?>