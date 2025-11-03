<?php $__env->startSection('content'); ?>
    <div class="panel panel-default" id="table_companies">

        <input type="hidden" name="sorting[sort_by]" value="<?php echo e($items->sorting['sort_by'], false); ?>" data-filter>
        <input type="hidden" name="sorting[sort]" value="<?php echo e($items->sorting['sort'], false); ?>" data-filter>

        <div class="panel-heading">
            <ul class="nav nav-tabs nav-icons pull-right">
                <li role="presentation" class="">
                    <a href="javascript:" type="button" class="" data-modal="companies_create" data-url="<?php echo e(route("admin.companies.create"), false); ?>">
                        <i class="icon add" title="<?php echo e(trans('admin.add_new'), false); ?>"></i>
                    </a>
                </li>
            </ul>

            <div class="panel-title"><?php echo e(trans('admin.companies'), false); ?></div>

            <div class="panel-form">
                <div class="form-group search">
                    <?php echo Form::text('search_phrase', null, ['class' => 'form-control', 'placeholder' => trans('admin.search_it'), 'data-filter' => 'true']); ?>

                </div>
            </div>
        </div>

        <div class="panel-body" data-table>
            <?php echo $__env->make('Admin.Companies.table', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('javascript'); ?>
<script>
    tables.set_config('table_companies', {
        url:'<?php echo e(route("admin.companies.index"), false); ?>',
        delete_url:'<?php echo e(route("admin.companies.destroy"), false); ?>'
    });

    function companies_edit_modal_callback() {
        tables.get('table_companies');
    }

    function companies_create_modal_callback() {
        tables.get('table_companies');
    }
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('Admin.Layouts.default', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Admin/Companies/index.blade.php ENDPATH**/ ?>