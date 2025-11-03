

<?php $__env->startSection('title', trans('global.edit') . ' - ' . $company->name); ?>

<?php $__env->startSection('body'); ?>
    <?php echo Form::open(['route' => ['admin.branches.update', $company->id, $item->id], 'method' => 'PUT']); ?>

    <?php echo Form::hidden('id', $item->id); ?>

    <?php echo Form::hidden('company_id', $company->id); ?>


    <div class="row">
        <div class="col-sm-12">
            <div class="form-group">
                <?php echo Form::label("name", trans("validation.attributes.name") . '*:'); ?>

                <?php echo Form::text("name", $item->name ?? null, ['class' => 'form-control']); ?>

            </div>
        </div>
        <div class="col-sm-12">
            <div class="form-group">
                <?php echo Form::label("address", trans("validation.attributes.address") . ':'); ?>

                <?php echo Form::textarea("address", $item->address ?? null, ['class' => 'form-control', 'rows' => 3]); ?>

            </div>
        </div>
        <div class="col-sm-12">
            <div class="form-group">
                <?php echo Form::label('comment', trans('validation.attributes.comment') . ':'); ?>

                <?php echo Form::textarea('comment', $item->comment ?? null, ['class' => 'form-control', 'rows' => 3]); ?>

            </div>
        </div>
    </div>

    <?php echo Form::close(); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('buttons'); ?>
    <button type="button" class="btn btn-action update"><?php echo trans('global.save'); ?></button>
    <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo trans('global.cancel'); ?></button>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('Frontend.Layouts.modal', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Admin/Branches/edit.blade.php ENDPATH**/ ?>