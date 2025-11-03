<?php /** @var \Tobuli\Entities\Device $item */?>

<?php if(Auth::user()->can('view', $item, 'active')): ?>
    <div class="form-group">
        <div class="checkbox-inline">
            <?php echo Form::hidden('active', 0); ?>

            <?php echo Form::checkbox('active', 1, $item->active, Auth::user()->can('edit', $item, 'active') ? [] : ['disabled' => 'disabled']); ?>

            <?php echo Form::label(null, trans('validation.attributes.active')); ?>

        </div>
    </div>
<?php endif; ?>

<div class="form-group">
    <?php echo Form::label('name', trans('validation.attributes.name').'*:'); ?>

    <?php echo Form::text('name', $item->name, ['class' => 'form-control']); ?>

</div>


<?php if((isAdmin() || isManager()) && Auth::user()->can('view', $item, 'company_id')): ?>
    <div class="form-group">
        <?php echo Form::label('company_id', trans('validation.attributes.company_id') . ':'); ?>

        <?php echo Form::select('company_id', $companies ?? [], $item->company_id, [
            'class' => 'form-control',
            'data-live-search' => 'true',
            'data-branch-filter' => 'true'
        ]); ?>

    </div>
<?php endif; ?>

<?php if((isAdmin() || isManager()) && Auth::user()->can('view', $item, 'branch_id')): ?>
    <div class="form-group">
        <?php echo Form::label('branch_id', trans('validation.attributes.branch_id') . ':'); ?>

        <?php echo Form::select('branch_id', $branches ?? [], $item->branch_id, [
            'class' => 'form-control',
            'data-live-search' => 'true',
        ]); ?>

    </div>
<?php endif; ?>

<?php if((isAdmin() || isManager()) && Auth::user()->can('view', $item, 'company_id') && Auth::user()->can('view', $item, 'branch_id')): ?>
    <script>
        (function() {
            // Store branches grouped by company
            var branchesByCompany = <?php echo json_encode($branchesByCompany ?? [], 15, 512) ?>;
            
            $(document).on('change', 'select[name="company_id"][data-branch-filter]', function() {
                var $company = $(this);
                var companyId = $company.val();
                var $branch = $('#branch_id');
                
                if (!$branch.length) {
                    return;
                }
                
                // Clear and disable branch select if no company selected
                if (!companyId || companyId === '' || companyId === '0') {
                    $branch.html('<option value=""></option>');
                    $branch.prop('disabled', true);
                    if ($branch.hasClass('selectpicker')) {
                        $branch.selectpicker('refresh');
                    }
                    return;
                }
                
                // Save current selected branch value (to preserve if it belongs to new company)
                var currentBranchId = $branch.val();
                
                // Get branches for selected company
                var branches = branchesByCompany[companyId] || {};
                
                // Check if current branch belongs to the new company
                var preserveBranch = currentBranchId && branches.hasOwnProperty(currentBranchId);
                
                // Build options HTML
                var html = '<option value=""></option>';
                $.each(branches, function(branchId, branchName) {
                    var selected = preserveBranch && currentBranchId == branchId ? 'selected' : '';
                    html += '<option value="' + branchId + '" ' + selected + '>' + $('<div>').text(branchName).html() + '</option>';
                });
                
                // Update branch select
                $branch.html(html);
                $branch.prop('disabled', false);
                
                // Refresh selectpicker if it exists
                if ($branch.hasClass('selectpicker')) {
                    $branch.selectpicker('refresh');
                }
            });
            
            // Initialize on page load if company is already selected
            $(document).ready(function() {
                var $company = $('select[name="company_id"][data-branch-filter]');
                if ($company.length && $company.val()) {
                    $company.trigger('change');
                }
            });
        })();
    </script>
<?php endif; ?>

<?php if(Auth::user()->can('view', $item, 'imei') && !isset($multiItems)): ?>
    <div class="form-group">
        <label for="imei">
            <?php echo e(trans('front.device_imei'), false); ?> <?php echo tooltipMarkImei(asset('assets/images/tracker-imei.jpg'), trans('front.tracker_imei_info')); ?>

            /
            <?php echo e(trans('front.tracker_id'), false); ?> <?php echo tooltipMarkImei(asset('assets/images/tracker-id.jpg'), trans('front.tracker_id_info')); ?>

            :
        </label>
        <?php echo Form::text('imei', $item->imei, ['class' => 'form-control', 'placeholder' => trans('front.imei_placeholder')] + ( ! Auth::user()->can('edit', $item, 'imei') ? ['disabled' => 'disabled'] : []) ); ?>

    </div>
<?php endif; ?>

<?php if(Auth::user()->can('view', $item, 'model_id')): ?>
    <div class="form-group">
        <?php $disabled = !Auth::user()->can('edit', $item, 'model_id') ?>

        <?php echo Form::label('model_id', trans('validation.attributes.model_id')); ?>

        <?php echo Form::select('model_id', $models, $item->model_id, ['class' => 'form-control'] + ($disabled ? ['disabled' => 'disabled'] : [])); ?>

    </div>
<?php endif; ?>

<?php if(isAdmin() && Auth::user()->can('view', $item, 'expiration_date')): ?>
    <div class="form-group">
        <?php echo Form::label('expiration_date', trans('validation.attributes.expiration_date').':'); ?>

        <div class="input-group">
            <?php if($item->exists): ?>
                <div class="checkbox input-group-btn">
                    <?php echo Form::hidden('enable_expiration_date', 0); ?>

                    <?php echo Form::checkbox('enable_expiration_date', 1, $item->hasExpireDate(), Auth::user()->can('edit', $item, 'expiration_date') ? [] : ['disabled' => 'disabled']); ?>

                    <?php echo Form::label(null); ?>

                </div>
                <?php echo Form::text(
                    'expiration_date',
                    $item->hasExpireDate() ? Formatter::time()->convert($item->expiration_date) : null,
                    ['class' => 'form-control datetimepicker', 'disabled' => 'disabled']); ?>

            <?php else: ?>
                <div class="checkbox input-group-btn">
                    <?php echo Form::hidden('enable_expiration_date', 0); ?>

                    <?php echo Form::checkbox('enable_expiration_date', 1, false, Auth::user()->can('edit', $item, 'expiration_date') ? [] : ['disabled' => 'disabled']); ?>

                    <?php echo Form::label(null); ?>

                </div>
                <?php echo Form::text(
                    'expiration_date',
                    \Tobuli\Services\DeviceService::getExpirationDateOffset(),
                    ['class' => 'form-control datetimepicker', 'disabled' => 'disabled']); ?>

            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(!$item->exists && Auth::user()->able('configure_device')): ?>
    <div class="form-group">
        <div class="checkbox-inline">
            <?php echo Form::checkbox('configure_device', 1, false, ['data-disabler' => '#device-form-configurator;hide-disable']); ?>

            <?php echo Form::label(null, trans('front.device_configuration')); ?>

        </div>
    </div>
    <div class="form-group" id="device-form-configurator">
        <?php echo $__env->make('Frontend.DeviceConfig.form', ['showDeviceSelect' => false], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    </div>
<?php endif; ?><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Devices/partials/main.blade.php ENDPATH**/ ?>