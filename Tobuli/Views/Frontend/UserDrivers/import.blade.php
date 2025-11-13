@extends('Frontend.Layouts.modal')

@section('title')
    {{ trans('front.import') }} {{ trans('front.drivers') }}
@stop

@section('body')
    {!! Form::open(['route' => 'user_drivers.import_set', 'method' => 'POST', 'files' => true, 'id' => 'driver_import_form']) !!}
        @if ((isAdmin() || isManager()) && isset($companies) && count($companies) > 1)
            <div class="form-group">
                {!! Form::label('company_id', trans('validation.attributes.company_id') . ':') !!}
                {!! Form::select('company_id', $companies ?? [], null, [
                    'class' => 'form-control',
                    'id' => 'import_company_id',
                    'data-live-search' => 'true',
                    'name' => 'company_id'
                ]) !!}
            </div>
            <div class="form-group" id="branch_group">
                {!! Form::label('branch_id', trans('validation.attributes.branch_id') . ':') !!}
                {!! Form::select('branch_id', [], null, [
                    'class' => 'form-control',
                    'id' => 'import_branch_id',
                    'data-live-search' => 'true',
                    'name' => 'branch_id'
                ]) !!}
            </div>
            <div id="vehicles_count_info" class="alert alert-info" style="display: none;">
                <span id="vehicles_count_text"></span>
            </div>
        @endif
        
        <div class="form-group">
            {!! Form::label('file', trans('validation.attributes.file').'*:') !!}
            {!! Form::file('file', [
                'class' => 'form-control',
                'accept' => '.xlsx, .xls'
            ]) !!}
        </div>

        <div class="form-group">
            <a href="{{ route('user_drivers.download_example', 'xlsx') }}" id="download_xlsx_link" class="btn btn-sm btn-default" download>
                <i class="icon download"></i> {{ trans('front.download_example') }} (.xlsx)
            </a>
        </div>
    {!! Form::close() !!}
@stop

@section('buttons')
    <button type="button" class="btn btn-action update_with_files">{{ trans('front.import') }}</button>
    <button type="button" class="btn btn-default" data-dismiss="modal">{{ trans('global.cancel') }}</button>
@stop

@if ((isAdmin() || isManager()) && isset($companies) && count($companies) > 1)
@section('javascript')
<script>
    (function() {
        'use strict';
        
        var $companySelect = $('#import_company_id');
        var $branchSelect = $('#import_branch_id');
        var $branchGroup = $('#branch_group');
        var $xlsxLink = $('#download_xlsx_link');
        var $vehiclesInfo = $('#vehicles_count_info');
        var $vehiclesText = $('#vehicles_count_text');
        var isLoadingBranches = false;
        
        /**
         * Reset branch dropdown to empty state
         */
        function resetBranchDropdown() {
            $branchSelect.html('<option value=""></option>');
            $branchSelect.val('');
            $branchSelect.prop('disabled', true);
            $branchGroup.hide();
            
            if ($branchSelect.hasClass('selectpicker')) {
                $branchSelect.selectpicker('refresh');
            }
        }
        
        /**
         * Populate branch dropdown with branches data
         * @param {Object} branches - Object with format {id: name}
         */
        function populateBranchDropdown(branches) {
            // Clear existing options
            $branchSelect.html('');
            
            // Add default empty option
            $branchSelect.append('<option value=""></option>');
            
            // Check if branches object is valid and has data
            if (!branches || typeof branches !== 'object' || Object.keys(branches).length === 0) {
                $branchSelect.append('<option value="">{{ trans("front.no_data_found") }}</option>');
                $branchSelect.prop('disabled', true);
                $branchGroup.show();
                
                if ($branchSelect.hasClass('selectpicker')) {
                    $branchSelect.selectpicker('refresh');
                }
                return;
            }
            
            // Populate branches
            $.each(branches, function(branchId, branchName) {
                var $option = $('<option></option>')
                    .attr('value', branchId)
                    .text(branchName);
                $branchSelect.append($option);
            });
            
            $branchSelect.prop('disabled', false);
            $branchGroup.show();
            
            if ($branchSelect.hasClass('selectpicker')) {
                $branchSelect.selectpicker('refresh');
            }
        }
        
        /**
         * Load branches for selected company via AJAX
         * @param {string|number} companyId - The company ID
         */
        function loadBranchesByCompany(companyId) {
            // Validate company ID
            if (!companyId || companyId === '' || companyId === '0') {
                resetBranchDropdown();
                updateDownloadLinks();
                return;
            }
            
            // Prevent multiple simultaneous requests
            if (isLoadingBranches) {
                return;
            }
            
            isLoadingBranches = true;
            
            // Show loading state
            $branchSelect.prop('disabled', true);
            $branchSelect.html('<option value="">Loading...</option>');
            $branchGroup.show();
            
            if ($branchSelect.hasClass('selectpicker')) {
                $branchSelect.selectpicker('refresh');
            }
            
            // Make AJAX request
            var branchesUrl = '{{ url("api/branches") }}/' + encodeURIComponent(companyId);
            
            $.ajax({
                url: branchesUrl,
                method: 'GET',
                dataType: 'json',
                success: function(branches) {
                    populateBranchDropdown(branches);
                    updateDownloadLinks();
                },
                error: function(xhr, status, error) {
                    console.error('Error loading branches:', error);
                    
                    // Show error state
                    $branchSelect.html('<option value="">Error loading branches</option>');
                    $branchSelect.prop('disabled', true);
                    
                    if ($branchSelect.hasClass('selectpicker')) {
                        $branchSelect.selectpicker('refresh');
                    }
                },
                complete: function() {
                    isLoadingBranches = false;
                }
            });
        }
        
        /**
         * Handle company select change event
         */
        $companySelect.on('change', function() {
            var companyId = $(this).val();
            loadBranchesByCompany(companyId);
        });
        
        /**
         * Handle branch select change event
         */
        $branchSelect.on('change', function() {
            updateDownloadLinks();
        });
        
        /**
         * Update download links based on selected company and branch
         */
        function updateDownloadLinks() {
            var companyId = $companySelect.val();
            var branchId = $branchSelect.val();
            var baseXlsxUrl = '{{ route("user_drivers.download_example", "xlsx") }}';
            var params = [];
            
            if (companyId && companyId !== '' && companyId !== '0') {
                params.push('company_id=' + encodeURIComponent(companyId));
            }
            if (branchId && branchId !== '' && branchId !== '{{ trans("front.no_data_found") }}') {
                params.push('branch_id=' + encodeURIComponent(branchId));
            }
            
            if (params.length > 0) {
                $xlsxLink.attr('href', baseXlsxUrl + '?' + params.join('&'));
            } else {
                $xlsxLink.attr('href', baseXlsxUrl);
            }
            
            // Load vehicles count
            if (companyId && companyId !== '' && companyId !== '0') {
                var vehicleParams = { company_id: companyId };
                if (branchId && branchId !== '' && branchId !== '{{ trans("front.no_data_found") }}') {
                    vehicleParams.branch_id = branchId;
                }
                
                $.ajax({
                    url: '{{ route("user_drivers.vehicles_by_company") }}',
                    method: 'GET',
                    data: vehicleParams,
                    dataType: 'json',
                    success: function(response) {
                        if (response && response.vehicles && response.vehicles.length > 0) {
                            $vehiclesText.text('{{ trans("front.available_vehicles_count") }}: ' + response.vehicles.length);
                            $vehiclesInfo.show();
                        } else {
                            $vehiclesText.text('{{ trans("front.no_vehicles_available_for_company") }}');
                            $vehiclesInfo.show();
                        }
                    },
                    error: function() {
                        $vehiclesInfo.hide();
                    }
                });
            } else {
                $vehiclesInfo.hide();
            }
        }
        
        /**
         * Initialize on page load
         */
        $(document).ready(function() {
            var initialCompanyId = $companySelect.val();
            
            if (initialCompanyId && initialCompanyId !== '' && initialCompanyId !== '0') {
                loadBranchesByCompany(initialCompanyId);
            } else {
                resetBranchDropdown();
            }
            
            updateDownloadLinks();
        });
    })();
</script>
@stop
@endif

