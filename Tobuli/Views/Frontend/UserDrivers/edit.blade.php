@extends('Frontend.Layouts.modal')

@section('title')
    {!!trans('global.edit')!!}
@stop

@section('body')
    {!!Form::open(['route' => 'user_drivers.update', 'method' => 'PUT'])!!}
    {!!Form::hidden('id', $item->id)!!}
    <div class="form-group">
        {!!Form::label('name', trans('validation.attributes.name').'*:')!!}
        {!!Form::text('name', $item->name, ['class' => 'form-control'])!!}
    </div>
    @if ((isAdmin() || isManager()) && isset($companies))
        <div class="form-group">
            {!! Form::label('company_id', trans('validation.attributes.company_id') . ':') !!}
            {!! Form::select('company_id', $companies ?? [], $item->company_id, [
                'class' => 'form-control',
                'data-live-search' => 'true',
                'data-branch-filter' => 'true'
            ]) !!}
        </div>
    @endif
    @if ((isAdmin() || isManager()) && isset($branches))
        <div class="form-group">
            {!! Form::label('branch_id', trans('validation.attributes.branch_id') . ':') !!}
            {!! Form::select('branch_id', $branches ?? [], $item->branch_id, [
                'class' => 'form-control',
                'id' => 'branch_id',
                'data-live-search' => 'true',
            ]) !!}
        </div>
    @endif
    <div class="form-group">
        {!!Form::label('employee_number', trans('validation.attributes.employee_number').':')!!}
        {!!Form::text('employee_number', $item->employee_number, ['class' => 'form-control'])!!}
    </div>
    <div class="form-group">
        {!!Form::label('start_shift', trans('validation.attributes.start_shift').':')!!}
        {!!Form::time('start_shift', $item->start_shift ? \Carbon\Carbon::parse($item->start_shift)->format('H:i') : null, ['class' => 'form-control'])!!}
    </div>
    <div class="form-group">
        {!!Form::label('end_shift', trans('validation.attributes.end_shift').':')!!}
        {!!Form::time('end_shift', $item->end_shift ? \Carbon\Carbon::parse($item->end_shift)->format('H:i') : null, ['class' => 'form-control'])!!}
    </div>
    <div class="form-group">
        {!! Form::label('devices', trans('front.devices').':') !!}
        {!! Form::select('devices[]', [], null, [
            'class' => 'form-control',
            'multiple' => 'multiple',
            'data-live-search' => 'true',
            'data-ajax' => route('user_drivers.devices', $item->id)
        ]) !!}
    </div>
    <div class="form-group">
        {!! Form::label('device_id', trans('front.set_as_current').':') !!}
        <div class="input-group">
            <div class="checkbox input-group-btn">
                {!! Form::hidden('current', 0) !!}
                {!! Form::checkbox('current', 1, 0, ['data-disabler' => '#current_device_id;hide-disable']) !!}
                {!! Form::label(null) !!}
            </div>
            {!! Form::select('device_id', [], null, [
                'id' => 'current_device_id',
                'class' => 'form-control',
                'data-live-search' => 'true',
                'data-ajax' => route('devices.index', ['request_key' => 'device_id'] + ($item->device_id ? ['selected_device_id' => ["id;true;$item->device_id"]] : []))
            ]) !!}
        </div>
    </div>
    <div class="form-group">
        {!!Form::label('rfid', trans('validation.attributes.rfid').':')!!}
        {!!Form::text('rfid', $item->rfid, ['class' => 'form-control'])!!}
    </div>
    <div class="form-group">
        {!!Form::label('phone', trans('validation.attributes.phone').':')!!}
        {!!Form::text('phone', $item->phone, ['class' => 'form-control'])!!}
    </div>
    <div class="form-group">
        {!!Form::label('email', trans('validation.attributes.email').':')!!}
        {!!Form::text('email', $item->email, ['class' => 'form-control'])!!}
    </div>
    <div class="form-group">
        {!!Form::label('description', trans('validation.attributes.description').':')!!}
        {!!Form::textarea('description', $item->description, ['class' => 'form-control', 'rows' => 2])!!}
    </div>
    {!!Form::close()!!}
@stop

@if ((isAdmin() || isManager()) && isset($branchesByCompany))
@section('javascript')
<script>
    (function() {
        // Store branches grouped by company
        var branchesByCompany = @json($branchesByCompany ?? []);
        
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
                var selected = (preserveBranch && branchId == currentBranchId) ? 'selected' : '';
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
@stop
@endif