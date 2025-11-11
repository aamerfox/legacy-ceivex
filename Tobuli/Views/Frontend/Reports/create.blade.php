@extends('Frontend.Layouts.modal')

@section('modal_class', 'modal-fullscreen')

@section('head')
<style>
    /* Target the outer modal container by ID - this is the Bootstrap modal wrapper */
    /* #reports_create.modal {
        padding: 0 !important;
    } */
    
    /* #reports_create.modal.fade {
        padding: 0 !important;
    } */
    
    /* Modal container - remove all padding and positioning */
    /* .modal-fullscreen {
        padding: 0 !important;
    } */
    
    /* .modal-fullscreen .modal {
        padding: 0 !important;
    } */
    
    /* Modal dialog - full screen positioning */
    /* .modal-fullscreen .modal-dialog {
        width: 100vw !important;
        height: 100vh !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        transform: none !important;
    } */
    
    /* Modal content - fill entire dialog */
    .modal-fullscreen {
    position: fixed !important;
    top: 0;
    left: 0;
    width: 100vw !important;
    height: 100vh !important;
    display: flex !important;
    justify-content: center;
    align-items: center;
    background: rgba(0, 0, 0, 0.6); /* Optional overlay */
    z-index: 1050; /* Bootstrap modal default */
}

.modal-fullscreen .modal-dialog {
    width: 100%;
    height: 100%;
    margin: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-fullscreen .modal-content {
    width: 100vw !important;
    height: 100vh !important;
    border: none !important;
    border-radius: 0 !important;
}
    
    /* Modal header - fixed height */
    /* .modal-fullscreen .modal-header {
        flex-shrink: 0;
    } */
    
    /* Modal body - flexible, scrollable */
    /* .modal-fullscreen .modal-body {
        flex: 1;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        min-height: 0;
    } */
    
    /* Modal footer - fixed height */
    /* .modal-fullscreen .modal-footer {
        flex-shrink: 0;
    } */
    
    /* Backdrop - full screen */
    /* body.modal-open .modal-backdrop,
    .modal-backdrop.modal-fullscreen {
        width: 100vw !important;
        height: 100vh !important;
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
    } */
    
    /* ========================================
       SIDEBAR LAYOUT - 20% Filters / 80% Grid
       ======================================== */
    
    /* Main layout container - flex horizontal split */
    .report-layout-container {
        display: flex;
        width: 100%;
        height: 100%;
        gap: 0;
        position: relative;
    }
    
    /* Left Sidebar - 20% width for filters */
    .report-sidebar {
        width: 70%;
        min-width: 280px;
        max-width: 700px;
        background: #f8f9fa;
        border-right: 2px solid #dee2e6;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        transition: all 0.3s ease;
    }
    
    .report-sidebar.collapsed {
        width: 50px;
        min-width: 50px;
    }
    
    .report-sidebar.collapsed .sidebar-content,
    .report-sidebar.collapsed h5 {
        display: none;
    }
    
    /* Hide buttons section when sidebar is collapsed */
    .report-sidebar.collapsed ~ .report-main-content .modal-footer,
    body:has(.report-sidebar.collapsed) .modal-footer,
    #reports_create:has(.report-sidebar.collapsed) .modal-footer,
    .report-sidebar.collapsed ~ * .report-buttons-section,
    #reports_create:has(.report-sidebar.collapsed) .report-buttons-section {
        display: none !important;
    }
    
    /* Sidebar header */
    .sidebar-header {
        padding: 15px;
        background: #fff;
        border-bottom: 2px solid #dee2e6;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-shrink: 0;
    }
    
    .report-sidebar.collapsed .sidebar-header {
        justify-content: center;
        padding: 15px 5px;
    }
    
    .sidebar-header h5 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
        color: #333;
    }

    .sidebar-toggle {
        background: none;
        border: none;
        font-size: 18px;
        cursor: pointer;
        padding: 5px 10px;
        color: #666;
        transition: all 0.2s;
        position: relative;
        z-index: 10;
        pointer-events: auto;
        user-select: none;
    }
    
    .sidebar-toggle i {
        pointer-events: none;
    }
    
    .sidebar-toggle:hover {
        color: #000;
        background: #f0f0f0;
        border-radius: 4px;
    }
    
    .sidebar-toggle:active {
        transform: scale(0.95);
    }
    
    /* Sidebar content - scrollable filters area */
    .sidebar-content {
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 15px;
        background: #fff;
    }
    
    .sidebar-content::-webkit-scrollbar {
        width: 8px;
    }
    
    .sidebar-content::-webkit-scrollbar-track {
        background: #f1f1f1;
    }
    
    .sidebar-content::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 4px;
    }
    
    .sidebar-content::-webkit-scrollbar-thumb:hover {
        background: #555;
    }
    
    /* Main content area - 80% width for AG Grid */
    .report-main-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: #fff;
    }
    
    /* Report Display Container */
    #report-display-container {
        flex: 1;
        width: 100%;
        height: 100%;
        min-height: 400px;
        overflow-y: auto;
        overflow-x: hidden;
        position: relative;
        background: #fff;
    }
    
    #report-display-container::-webkit-scrollbar {
        width: 10px;
    }
    
    #report-display-container::-webkit-scrollbar-track {
        background: #f1f1f1;
    }
    
    #report-display-container::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 5px;
    }
    
    #report-display-container::-webkit-scrollbar-thumb:hover {
        background: #555;
    }
    
    /* ========================================
       OVERLAY STATES (Loading, Empty, Error)
       ======================================== */
    #report-loading-overlay,
    #report-empty-overlay,
    #report-error-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.95);
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    
    .report-overlay-content {
        text-align: center;
        padding: 40px;
        max-width: 500px;
    }
    
    .report-overlay-content i {
        display: block;
        margin-bottom: 20px;
    }
    
    .report-overlay-content h4 {
        margin: 15px 0 10px;
        color: #333;
        font-size: 20px;
        font-weight: 600;
    }
    
    .report-overlay-content p {
        margin: 10px 0;
        color: #666;
        font-size: 14px;
    }
    
    #report-retry-btn {
        margin-top: 15px;
    }
    
    /* Report content styling */
    #report-content {
        display: none;
        padding: 20px;
        min-height: 100%;
        width: 100%;
    }
    
    #report-content.visible {
        display: block;
    }
    
    /* Ensure report tables are responsive */
    #report-content .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    #report-content table {
        width: 100%;
        max-width: 100%;
    }
    
    /* Make panels inside report content scrollable */
    #report-content .panel {
        margin-bottom: 20px;
    }
    
    /* Full width report content when sidebar is collapsed */
    .report-sidebar.collapsed ~ .report-main-content {
        flex: 1 1 auto;
        min-width: 0; /* Allow flex item to shrink below content size */
    }
    
    .report-sidebar.collapsed ~ .report-main-content #report-display-container {
        width: 100%;
        max-width: 100%;
    }
    
    .report-sidebar.collapsed ~ .report-main-content #report-content {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
    }
    
    .report-sidebar.collapsed ~ .report-main-content #report-content .table-responsive {
        width: 100%;
        max-width: 100%;
        margin-left: 0;
        margin-right: 0;
    }
    
    .report-sidebar.collapsed ~ .report-main-content #report-content .panel {
        width: 100%;
        max-width: 100%;
        margin-left: 0;
        margin-right: 0;
    }
    
    .report-sidebar.collapsed ~ .report-main-content #report-content .panel-body {
        width: 100%;
        max-width: 100%;
    }
    
    /* Override Bootstrap container max-width when sidebar collapsed */
    .report-sidebar.collapsed ~ .report-main-content #report-content .container {
        max-width: 100% !important;
        width: 100% !important;
        padding-left: 10px;
        padding-right: 10px;
    }
    
    /* Remove padding from report-content when collapsed for more space */
    .report-sidebar.collapsed ~ .report-main-content #report-content {
        padding: 10px 0 !important;
    }
    
    /* Ensure table-responsive uses full width */
    .report-sidebar.collapsed ~ .report-main-content #report-content .table-responsive {
        width: 100% !important;
        max-width: 100% !important;
    }
    
    /* Bootstrap Select dropdown fixes */
    #reports_create .bootstrap-select .dropdown-menu {
        z-index: 999999 !important;
        max-height: 50vh !important;
    }
</style>
@stop

@section('title')
    <i class="icon reports"></i> {!!trans('front.reports')!!}
@stop

@section('body')
    <!-- New Sidebar Layout Container -->
    <div class="report-layout-container">
        <!-- Left Sidebar (20% - Filters) -->
        <div class="report-sidebar">
            <div class="sidebar-header">
                <h5><i class="icon reports"></i> Report Filters</h5>
                <button type="button" class="sidebar-toggle" title="Collapse Sidebar">
                    <i class="fa fa-chevron-left"></i>
                </button>
            </div>
            <div class="sidebar-content">
                <ul class="nav nav-tabs nav-default" style="margin-bottom: 10px;" role="tablist">
            @if ( Auth::User()->perm('reports', 'edit') )
                <li class="active"><a href="#reports-form-reports" class="reports-form-reports-link" role="tab" data-toggle="tab">{!!trans('front.main')!!}</a></li>
            @endif
            <li @if ( !Auth::User()->perm('reports', 'edit') ) class="active" @endif><a href="#reports-form-generated-reports" class="reports-form-generated-reports-tab-link" role="tab" data-toggle="tab" style="width: auto; padding-left: 10px; padding-right: 10px;">{!!trans('front.generated_reports')!!}</a></li>
            <li><a href="#reports-form-report-logs" class="reports-form-report-logs-tab-link" role="tab" data-toggle="tab">{{ trans('front.report_logs') }}</a></li>
        </ul>

    <div id="reports-modal">
    {!!Form::open(['route' => 'reports.store', 'method' => 'POST', 'id' => 'report_form'])!!}
    {!!Form::hidden('id')!!}
    {!!Form::hidden('_method', 'POST')!!}

        <div class="tab-content" id="reports_form_inputs">
            @if ( Auth::User()->perm('reports', 'edit') )

            <div id="reports-form-reports" class="tab-pane active">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!!Form::label('title', trans('validation.attributes.title'))!!}
                            {!!Form::text('title', null, ['class' => 'form-control'])!!}
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            {!!Form::label('type', trans('validation.attributes.type'))!!}
                            {!!Form::select('type', $types_list, null, ['class' => 'form-control', 'id' => 'reports_type', 'data-live-search' => 'true'])!!}
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            {!!Form::label('format', trans('validation.attributes.format'))!!}
                            {!!Form::select('format', $formats, null, ['class' => 'form-control'])!!}
                        </div>
                    </div>
                </div>

                <hr class="section-line">

                <div class="row form-horizontal">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="type" class="col-sm-3 control-label">{{ trans('validation.attributes.period') }}</label>
                            <div class="col-sm-9">
                                {!! Form::select('period', $filters, 1, ['class' => 'form-control', 'data-icon' => 'icon time']) !!}
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="from" class="col-sm-3 control-label">{{ trans('validation.attributes.date_from') }}</label>
                            <div class="col-sm-9">
                                <div class="input-group">
                                    <div class="has-feedback">
                                        <i class="icon calendar form-control-feedback"></i>
                                        <input name="date_from" type="text" class="datepicker form-control" value="{{ date('Y-m-d') }}">
                                    </div>
                                    <span class="input-group-btn">
                                        {!!Form::select('from_time', getSelectTimeRange(), '00:00', ['class' => 'form-control timeselect', 'data-custom-input' => 'true'])!!}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="to" class="col-sm-3 control-label">{{ trans('validation.attributes.date_to') }}</label>
                            <div class="col-sm-9">
                                <div class="input-group">
                                    <div class="has-feedback">
                                        <i class="icon calendar form-control-feedback"></i>
                                        <input class="datepicker form-control" name="date_to" type="text" value="{{ date('Y-m-d', strtotime(date('Y-m-d').' +1 day')) }}">
                                    </div>
                                    <span class="input-group-btn">
                                        {!!Form::select('to_time', getSelectTimeRange(), '00:00', ['class' => 'form-control timeselect', 'data-custom-input' => 'true'])!!}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="to" class="col-sm-3 control-label">{!!trans('front.devices')!!}</label>
                            <div class="col-sm-9">
                                {!! Form::select('devices[]', [], null, [
                                    'class' => 'form-control',
                                    'multiple' => 'multiple',
                                    'data-icon' => 'icon devices',
                                    'data-live-search' => 'true',
                                    'data-actions-box' => 'true',
                                    'data-ajax' => route('reports.devices')
                                ]) !!}
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="to" class="col-sm-3 control-label">{!!trans('front.geofences')!!}</label>
                            <div class="col-sm-9">
                                {!!Form::select('geofences[]', $geofences->pluck('name', 'id')->all(), null, ['class' => 'form-control', 'multiple' => 'multiple', 'data-icon' => 'icon geofences', 'data-live-search' => 'true', 'data-actions-box' => 'true'])!!}
                            </div>
                        </div>
                    </div>
                </div>


                <div class="row" id="report-additional"></div>

                <hr class="section-line">

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>{{ trans('validation.attributes.send_to_email') }}</label>
                            <div class="has-feedback">
                                <i class="icon email form-control-feedback"></i>
                                <input name="send_to_email" class="form-control" type="email" />
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>{{ trans('validation.attributes.speed_limit') }}</label>
                            <input name="speed_limit" class="form-control" type="text" placeholder="60" />
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>{{ trans('validation.attributes.stops') }}</label>
                            {!! Form::select('stops', $stops, 60, ['class' => 'form-control']) !!}
                        </div>
                    </div>
                </div>

                @if (config('addon.report_send_to_ftp'))
                    <div class="row">
                        <div class="col-xs-6">
                            <div class="input-group">
                                <label>{{ trans('validation.attributes.send_to_ftp') }}</label>
                                <div class="has-feedback">
                                    <i class="fa fa-upload form-control-feedback"></i>
                                    <input id="send_to_ftp" name="send_to_ftp" class="form-control" placeholder="ftp://user:password@host:port"/>
                                </div>

                                <span class="input-group-btn" style="vertical-align: bottom;">
                                    <input id="test_ftp_btn" class="btn btn-info" type="button" onClick="test_ftp()" value="{{ trans('front.test_ftp') }}"/>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-xs-6">
                            <div id="test_ftp_upload" class="alert alert-danger" style="display: none;"></div>
                        </div>
                    </div>
                @endif

                <div class="row">
                    <div class="col-md-2">
                        <div class="form-group">
                            <div class="checkbox">
                                <input type="hidden" name="daily" value="0">
                                <input type="checkbox" name="daily" id="daily" value="1">
                                <label for="daily" title="{{ trans('validation.attributes.daily') }}">
                                    {{ trans('validation.attributes.daily') }}
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <div class="checkbox">
                                <input type="hidden" name="weekly" value="0">
                                <input type="checkbox" name="weekly" id="weekly" value="1">
                                <label for="weekly" title="{{ trans('validation.attributes.weekly') }}">
                                    {{ trans('validation.attributes.weekly') }}
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <div class="checkbox">
                                <input type="hidden" name="monthly" value="0">
                                <input type="checkbox" name="monthly" id="monthly" value="1">
                                <label for="monthly" title="{{ trans('front.monthly') }}">
                                    {{ trans('front.monthly') }}
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <div class="checkbox">
                                <input type="checkbox" name="show_addresses" id="show_addresses" value="1">
                                <label for="show_addresses">
                                    {{ trans('validation.attributes.show_addresses') }}
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <div class="checkbox">
                                <input type="checkbox" name="zones_instead" id="zones_instead" value="1">
                                <label for="zones_instead">
                                    {{ trans('validation.attributes.zones_instead') }}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-2">
                        <div class="form-group">
                            {!! Form::text('daily_time', '00:00', ['class' => 'form-control']) !!}
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            {!! Form::text('weekly_time', '00:00', ['class' => 'form-control']) !!}
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            {!! Form::text('monthly_time', '00:00', ['class' => 'form-control']) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="checkbox">
                            {!! Form::hidden('skip_blank_results', 0) !!}
                            {!! Form::checkbox('skip_blank_results', 1, 0) !!}
                            {!! Form::label('skip_blank_results', trans('validation.attributes.skip_blank_results')) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!!Form::select('metas[]', $metas, null, ['class' => 'form-control', 'multiple' => 'multiple', 'data-icon' => 'icon list'])!!}
                        </div>
                    </div>
                </div>
            </div>
            @endif
            <div id="reports-form-generated-reports" class="tab-pane @if ( !Auth::User()->perm('reports', 'edit') ) active @endif
                    ">
                <div data-table>
                    @include('Frontend.Reports.index')
                </div>
            </div>
            <div id="reports-form-report-logs" class="tab-pane">
                <div data-table>
                    @include('Frontend.Reports.logs')
                </div>
            </div>
        </div>
        {!!Form::close()!!}
        @section('buttons')
        @if ( Auth::User()->perm('reports', 'edit') )
            <div class="report-buttons-section" style="display: flex; justify-content: start; position: fixed; bottom: 0; left: 0; right: 0; padding: 10px;">
                <button type="button" class="btn btn-action generate" data-action="{!!route('reports.update')!!}">{!!trans('front.generate')!!}</button>
                <button type="button" class="btn btn-primary show-report" data-action="{!!route('reports.show_data')!!}" style="display: inline-block !important;">
                    <i class="fa fa-file-text-o"></i> Show
                </button>
                <button type="button" class="btn btn-default save" data-action="{!!route('reports.store')!!}">{!!trans('global.save')!!}</button>
                <button type="button" class="btn btn-default new">{!!trans('front.new')!!}</button>
                <button type="button" class="btn btn-default" data-dismiss="modal">{!!trans('global.cancel')!!}</button>
            </div>
            @else
            @if ( Auth::User()->perm('reports', 'view') )
                <div class="report-buttons-section" style="display: flex; justify-content: start;">
                    <button type="button" class="btn btn-primary show-report" data-action="{!!route('reports.show_data')!!}" style="display: inline-block !important;">
                        <i class="fa fa-file-text-o"></i> Show
                    </button>
                </div>
                <button type="button" class="btn btn-default" data-dismiss="modal">{!!trans('global.cancel')!!}</button>
            @endif
        @endif
        @stop
    </div>
            </div><!-- End sidebar-content -->
        </div><!-- End report-sidebar -->

        <!-- Main Content Area (80% - Report Display) -->
        <div class="report-main-content" style="height: calc(100vh - 100px);">
            <!-- Report Display Container -->
            <div id="report-display-container">
                <!-- Loading State -->
                <div id="report-loading-overlay" style="display: none;">
                    <div class="report-overlay-content">
                        <i class="fa fa-spinner fa-spin fa-3x"></i>
                        <p>Loading report data...</p>
                    </div>
                </div>
                
                <!-- Empty State -->
                <div id="report-empty-overlay">
                    <div class="report-overlay-content">
                        <i class="fa fa-file-text-o fa-3x" style="color: #ccc;"></i>
                        <h4>No Report Displayed</h4>
                        <p>Select filters and click "Show" to display report data</p>
                    </div>
                </div>
                
                <!-- Error State -->
                <div id="report-error-overlay" style="display: none;">
                    <div class="report-overlay-content">
                        <i class="fa fa-exclamation-triangle fa-3x" style="color: #d9534f;"></i>
                        <h4>Error Loading Data</h4>
                        <p id="report-error-message">An error occurred while loading the report.</p>
                        <button type="button" class="btn btn-primary btn-sm" id="report-retry-btn">
                            <i class="fa fa-refresh"></i> Retry
                        </button>
                    </div>
                </div>
                
                <!-- Report Content -->
                <div id="report-content"></div>
            </div><!-- End report-display-container -->
        </div><!-- End report-main-content -->
    </div><!-- End report-layout-container -->

    <script>
        if ( typeof _static_reports_create === "undefined") {
            var _static_reports_create = true;

            $(document).on('change', 'select[name="period"]', function() {
                momentCalendar($(this).val(), '#reports_create')
            });

            $(document).on('click', '#reports_create button.save:visible', function() {
                $('#reports_create form').attr('action', $(this).data('action'));
                $('#reports_create input[name="_method"]').val('POST');
                $('#reports_create button.update_hidden').trigger('click');
            });

            $(document).on('click', '#reports_create button.generate:visible', function() {
                $('#reports_create form').attr('action', $(this).data('action'));
                $('#reports_create input[name="_method"]').val('POST');
                $('#reports_create button.update_hidden').trigger('click');
            });

            $(document).on('click', '#reports_create button.new:visible', function() {
                var parent = $('#reports_create');

                parent.find('input[name="id"]').val('')
                parent.find('input[name="title"]').val('');
                parent.find('select[name="type"]').val(1).trigger('change').selectpicker('refresh');
                parent.find('select[name="format"]').val('html').trigger('change');
                parent.find('input[name="show_addresses"]').prop('checked', 0);
                parent.find('input[name="zones_instead"]').prop('checked', 0);
                parent.find('select[name="stops"]').val(1).trigger('change');
                parent.find('input[name="speed_limit"]').val('');
                parent.find('input[type="checkbox"][name="daily"]').prop('checked', 0).trigger('change');
                parent.find('input[type="checkbox"][name="weekly"]').prop('checked', 0).trigger('change');
                parent.find('input[type="checkbox"][name="monthly"]').prop('checked', 0).trigger('change');
                parent.find('input[name="send_to_email"]').val('');
                parent.find('#send_to_ftp').val('');
                parent.find('select.reports_geofences').val([]);
                parent.find('select.reports_devices').val([]);
                parent.find('input[name="daily_time"]').val('00:00');
                parent.find('input[name="weekly_time"]').val('00:00');
                parent.find('input[name="monthly_time"]').val('00:00');

                $('a.reports-form-reports-link').trigger('click');
            });

            $(document).on('click', '#reports_create .report_item_edit', function() {
                var item = jQuery.parseJSON($(this).closest('td').find('.report_item_json').html());

                loadReportForm(item.type, item);

                $('a.reports-form-reports-link').trigger('click');
            });

            $(document).on('change', '#reports_type', function() {
                loadReportForm($(this).val());
            });
        }

        $(document).ready(function() {
            // Initialize selectpicker for report type dropdown with search
            $('#reports_type').selectpicker();
            $('select[name="period"]:first, #reports_type').trigger('change');
        });

        tables.set_config('reports-form-report-logs', {
            url:'{{ route("reports.logs") }}',
            delete_url:'{{ route("reports.log_destroy") }}'
        });

        tables.set_config('reports-form-generated-reports', {
            url:'{{ route('reports.index') }}'
        });

        function reports_create_modal_callback(res) {
            if (res.status == 3) {
                var action = $('#report_form').attr('action');
                if(action.indexOf('?') == -1) {
                    action = action+"?generate=1";
                }else{
                    action = action+"&generate=1";
                }
                $('#report_form').attr('action', action);
                $('#report_form').submit();
                /*
                if (typeof res.url != 'undefined') {
                    var form = $('<form method="POST" action="' + res.url + '">');
                    $('body').append(form);
                    form.submit();
                }
                */
            }
            if (res.status == 2) {
                tables.get('reports-form-generated-reports');
                $('a.reports-form-generated-reports-tab-link').trigger('click');
            }
        }

        function reports_destroy_modal_callback() {
            tables.get('reports-form-generated-reports');
        }

        $('input[type="checkbox"][name="daily"]').on('change', timeCon);
        $('input[type="checkbox"][name="weekly"]').on('change', timeCon);
        $('input[type="checkbox"][name="monthly"]').on('change', timeCon);

        function loadReportForm(type, data)
        {
            $.ajax({
                //async: false,
                type: 'GET',
                dataType: 'json',
                url: '{{ route('reports.types.show') }}/'+type,
                beforeSend: function() {
                    loader.add( $('#reports-modal') );
                },
                success: function (response) {
                    buildReportForm(response);

                    if (data)
                        setReportData(data);
                },
                complete: function() {
                    loader.remove( $('#reports-modal') );
                }
            });
        }

        function buildReportForm(type)
        {
            var $form = $('#reports_create');
            var $format = $('#format', $form);
            var $additional = $('#report-additional', $form);

            $('option', $format).attr('disabled','disabled');
            $.each(type.formats, function( index, value ) {
                $("option[value='"+value+"']", $format).removeAttr('disabled');
            });
            $format.selectpicker('refresh');

            var fields = [
                'period',
                'date_from',
                'from_time',
                'date_to',
                'to_time',
                'devices',
                'geofences',
                'speed_limit',
                'stops',
                'show_addresses',
                'zones_instead',
                'metas'
            ];

            $.each(fields, function( index, value ) {
                if (value == 'geofences' || value == 'devices' || value == 'metas')
                    value += '[]';

                var $field = $("[name='"+value+"']", $form);

                $field.attr('disabled','disabled');
            });

            $.each(type.fields, function( index, value ) {
                if (value == 'geofences' || value == 'devices' || value == 'metas')
                    value += '[]';

                var $field = $("[name='"+value+"']", $form);

                $field.removeAttr('disabled');
            });

            $.each(fields, function( index, value ) {
                if (value == 'geofences' || value == 'devices' || value == 'metas')
                    value += '[]';

                var $field = $("[name='"+value+"']", $form);

                if ($field.is('select'))
                    $field.selectpicker('refresh');
            });

            buildReportAttributes(type.parameters, $additional);
        }

        function buildReportAttributes(parameters, $parametersContainer)
        {
            $parametersContainer = $( $parametersContainer );
            $parametersContainer.html('');

            if ( ! parameters)
                return;

            $.each(parameters, function( index, parameter )
            {
                var $formGroup = $('<div class="form-group"></div>');
                var value = parameter.default ? parameter.default : '';

                switch (parameter.type) {
                    case 'checkbox':
                        break;
                    default:
                        $formGroup.append('<label for="' + parameter.html_name + '">' + parameter.title + ':</label>');
                }

                switch (parameter.type) {
                    case 'integer':
                    case 'string':
                        $formGroup.append( '<input type="text" class="form-control" name="'+parameter.name+'" value="'+value+'" />' );
                        break;
                    case 'text':
                        $formGroup.append( '<textarea class="form-control" name="'+parameter.name+'">'+value+'</textarea>' );
                        break;
                    case 'checkbox':
                        var $checkboxDiv = $('<div class="checkbox"></div>');

                        $checkboxDiv.append('<input type="hidden" name="'+parameter.name+'" value="0">');
                        $checkboxDiv.append('<input type="checkbox" name="'+parameter.name+'" id="'+parameter.name+'" value="'+value+'">');
                        $checkboxDiv.append('<label for="' + parameter.html_name + '">' + parameter.title + '</label>');

                        $formGroup.append($checkboxDiv);
                        break;
                    case 'select':
                    case 'multiselect':
                    case 'multiselect-group':
                    case 'select-loader':
                    case 'multiselect-loader':
                        var attr = 'class="form-control"';

                        if (parameter.type.startsWith('multi'))
                            attr = attr + ' name="'+parameter.html_name +'" multiple="multiple" data-live-search="true" data-actions-box="true"';
                        else if (parameter.type === 'select-loader')
                            attr = attr + ' name="'+parameter.html_name +'" data-live-search="true"';
                        else
                            attr = attr + ' name="'+parameter.html_name +'"';

                        var $select = $('<select '+attr+'></select> ');

                        if ('multiselect-group' === parameter.type) {
                            $.each(parameter.options, function (group, items) {
                                var $group = $('<optgroup></optgroup>');
                                $group.attr('label', group);

                                $.each(items, function (index, option) {
                                    var _value = option.id || index,
                                        _title = option.title || option;

                                    $group.append('<option value="' + _value + '">' + _title + '</option>');
                                });
                                $select.append($group);
                            });
                        } else if (parameter.type.endsWith('loader')) {
                            $select.attr('data-ajax', parameter.url);

                            if (value) {
                                $select.attr('data-selected', value)
                            }
                        } else {
                            $.each(parameter.options, function (index, option) {
                                $select.append('<option value="' + option.id + '">' + option.title + '</option>');
                            });
                        }
                        $formGroup.append( $select );
                        $select
                                .val(value)
                                .selectpicker();
                        break;
                }

                if (parameter.description) {
                    $formGroup.append('<small>'+parameter.description+'</small>');
                }

                var $container = $('<div class="col-sm-12"></div>');

                if (parameters.length > 1 && parameter.type != 'text' ) {
                    $container = $('<div class="col-sm-6"></div>');
                }

                $container.append($formGroup);

                $parametersContainer.append($container);
            });
        }

        function setReportData(item) {
            var parent = $('#reports_create');

            parent.find('input[name="id"]').val(item.id);
            parent.find('input[name="title"]').val(item.title);
            parent.find('select[name="type"]').val(item.type).selectpicker('refresh');
            parent.find('select[name="format"]').val(item.format).trigger('change');
            parent.find('input[name="show_addresses"]').prop('checked', item.show_addresses);
            parent.find('input[name="zones_instead"]').prop('checked', item.zones_instead);
            parent.find('select[name="stops"]').val(item.stops).trigger('change');
            parent.find('input[name="speed_limit"]').val(item.speed_limit);
            parent.find('input[type="checkbox"][name="daily"]').prop('checked', item.daily).trigger('change');
            parent.find('input[type="checkbox"][name="weekly"]').prop('checked', item.weekly).trigger('change');
            parent.find('input[type="checkbox"][name="monthly"]').prop('checked', item.monthly).trigger('change');
            parent.find('input[name="send_to_email"]').val(item.email);
            parent.find('#send_to_ftp').val(item.ftp);
            parent.find('input[name="daily_time"]').val(item.daily_time);
            parent.find('input[name="weekly_time"]').val(item.weekly_time);
            parent.find('input[name="monthly_time"]').val(item.monthly_time);
            parent.find('input[name="skip_blank_results"]').prop('checked', item.skip_blank_results).trigger('change');

            var from_time = moment(item.from_formated).format('HH:mm');
            parent.find('select[name="from_time"]').val(from_time).trigger('change');

            var to_time = moment(item.to_formated).format('HH:mm');
            parent.find('select[name="to_time"]').val(to_time).trigger('change');

            var period = item.period || 1;

            parent.find('select[name="period"]')
                .val(period)
                .trigger('change');

            var geofences = [];
            $.each(item.geofences, function( index, value ) {
                geofences.push( value.id );
            });
            $('#report_form select[name="geofences[]"]').val( geofences ).trigger('change').selectpicker('refresh');
            dd( 'geofences', geofences );

            $('#report_form select[name="devices[]"]')
                .attr('data-ajax', '{{route('reports.devices')}}/' + item.id)
                .data('ajax', '{{route('reports.devices')}}/' + item.id)
                .selectpicker('destroy')
                .selectpicker();

            if (item.parameters) {
                $.each(item.parameters, function( index, value ) {
                    var $field = parent.find('#report-additional [name^="'+index+'"]');

                    $field.val(value);

                    if ($field.is('select'))
                        $field.selectpicker('refresh');
                });
            }

        }

        function timeCon() {
            var daily = $('input[type="checkbox"][name="daily"]').prop("checked");
            if (daily) {
                $('input[name="daily_time"]').removeAttr('disabled');
            }
            else {
                $('input[name="daily_time"]').attr('disabled', 'disabled');
            }

            var weekly = $('input[type="checkbox"][name="weekly"]').prop("checked");
            if (weekly) {
                $('input[name="weekly_time"]').removeAttr('disabled');
            }
            else {
                $('input[name="weekly_time"]').attr('disabled', 'disabled');
            }

            var monthly = $('input[type="checkbox"][name="monthly"]').prop("checked");
            if (monthly) {
                $('input[name="monthly_time"]').removeAttr('disabled');
            }
            else {
                $('input[name="monthly_time"]').attr('disabled', 'disabled');
            }
        }

        timeCon();

        // ============================================
        // Report Display Functionality
        // ============================================
        
        var reportDisplay = {
            isReportVisible: false,
            currentHtml: null
        };

        // Sidebar Toggle Functionality - Improved reliability
        $(document).on('click', '#reports_create .sidebar-toggle, #reports_create .sidebar-toggle i', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Get the button element (in case icon was clicked)
            var $button = $(this).closest('.sidebar-toggle');
            if ($button.length === 0) {
                $button = $(this);
            }
            
            var $sidebar = $('#reports_create .report-sidebar');
            var $icon = $button.find('i');
            var $modal = $('#reports_create');
            
            // Toggle collapsed state
            $sidebar.toggleClass('collapsed');
            
            // Update icon and buttons visibility based on current state
            if ($sidebar.hasClass('collapsed')) {
                $icon.removeClass('fa-chevron-left').addClass('fa-chevron-right');
                // Hide buttons section when collapsed
                $modal.find('.modal-footer').hide();
                $modal.find('.report-buttons-section').hide();
            } else {
                $icon.removeClass('fa-chevron-right').addClass('fa-chevron-left');
                // Show buttons section when expanded
                $modal.find('.modal-footer').show();
                $modal.find('.report-buttons-section').show();
            }
        });

        // Show Report Button Click Handler
        $(document).on('click', '#reports_create button.show-report:visible', function() {
            var $button = $(this);
            var $form = $('#report_form');
            
            // Validate required fields
            var type = $form.find('select[name="type"]').val();
            var dateFrom = $form.find('input[name="date_from"]').val();
            var dateTo = $form.find('input[name="date_to"]').val();
            
            if (!type) {
                alert('Please select a report type');
                return;
            }
            
            if (!dateFrom || !dateTo) {
                alert('Please select date range');
                return;
            }
            
            // Serialize form data
            var formData = $form.serialize();
            var actionUrl = $button.data('action');
            
            // Show loading state
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Loading...');
            showReportLoadingState();
            
            // Make AJAX call
            $.ajax({
                type: 'POST',
                url: actionUrl,
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.status === 1 && response.html) {
                        // Display the rendered HTML
                        showReportContent(response.html);
                        
                        // Automatically collapse the sidebar when report is shown
                        var $sidebar = $('#reports_create .report-sidebar');
                        var $toggleBtn = $('#reports_create .sidebar-toggle');
                        var $icon = $toggleBtn.find('i');
                        var $modal = $('#reports_create');
                        
                        // Collapse sidebar if not already collapsed
                        if (!$sidebar.hasClass('collapsed')) {
                            $sidebar.addClass('collapsed');
                            $icon.removeClass('fa-chevron-left').addClass('fa-chevron-right');
                            $modal.find('.modal-footer').hide();
                            $modal.find('.report-buttons-section').hide();
                        }
                    } else {
                        showReportErrorState(response.message || 'Failed to load report data');
                    }
                },
                error: function(xhr) {
                    var message = 'Error loading report data';
                    try {
                        var response = JSON.parse(xhr.responseText);
                        message = response.message || message;
                        
                        // If there are validation errors, show them
                        if (response.errors) {
                            var errorMessages = [];
                            $.each(response.errors, function(field, messages) {
                                if (Array.isArray(messages)) {
                                    errorMessages = errorMessages.concat(messages);
                                } else {
                                    errorMessages.push(messages);
                                }
                            });
                            if (errorMessages.length > 0) {
                                message = errorMessages.join('<br>');
                            }
                        }
                    } catch(e) {
                        console.error('Error parsing response:', e);
                    }
                    showReportErrorState(message);
                },
                complete: function() {
                    $button.prop('disabled', false).html('<i class="fa fa-file-text-o"></i> Show');
                }
            });
        });

        // Overlay state management functions
        function hideAllOverlays() {
            $('#report-loading-overlay').hide();
            $('#report-empty-overlay').hide();
            $('#report-error-overlay').hide();
        }

        function showReportLoadingState() {
            hideAllOverlays();
            $('#report-content').removeClass('visible').html('');
            $('#report-loading-overlay').show();
        }

        function showReportEmptyState(message) {
            hideAllOverlays();
            $('#report-content').removeClass('visible').html('');
            if (message) {
                $('#report-empty-overlay .report-overlay-content p').text(message);
            }
            $('#report-empty-overlay').show();
        }

        function showReportErrorState(message) {
            hideAllOverlays();
            $('#report-content').removeClass('visible').html('');
            if (message) {
                $('#report-error-message').html(message);
            }
            $('#report-error-overlay').show();
        }

        function showReportContent(html) {
            hideAllOverlays();
            $('#report-content').html(html).addClass('visible');
            reportDisplay.isReportVisible = true;
            reportDisplay.currentHtml = html;
        }

        // Retry button handler
        $(document).on('click', '#report-retry-btn', function() {
            $('#reports_create button.show-report:visible').click();
        });

        // Reset report when "New" button is clicked
        $(document).on('click', '#reports_create button.new:visible', function() {
            if (reportDisplay.isReportVisible) {
                showReportEmptyState('Select filters and click "Show" to display report data');
                reportDisplay.isReportVisible = false;
                reportDisplay.currentHtml = null;
            }
        });

        // Handle modal close
        $(document).on('hidden.bs.modal', '#reports_create', function() {
            showReportEmptyState('Select filters and click "Show" to display report data');
            reportDisplay.isReportVisible = false;
            reportDisplay.currentHtml = null;
        });

        // Ensure sidebar toggle works when modal is shown (for dynamically loaded modals)
        $(document).on('shown.bs.modal', '#reports_create', function() {
            // Re-bind sidebar toggle to ensure it works
            var $sidebar = $('#reports_create .report-sidebar');
            var $toggleBtn = $('#reports_create .sidebar-toggle');
            
            // Remove any existing handlers and add fresh one
            $toggleBtn.off('click.sidebarToggle').on('click.sidebarToggle', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                var $icon = $(this).find('i');
                var $modal = $('#reports_create');
                
                // Toggle collapsed state
                $sidebar.toggleClass('collapsed');
                
                // Update icon and buttons visibility based on current state
                if ($sidebar.hasClass('collapsed')) {
                    $icon.removeClass('fa-chevron-left').addClass('fa-chevron-right');
                    $modal.find('.modal-footer').hide();
                    $modal.find('.report-buttons-section').hide();
                } else {
                    $icon.removeClass('fa-chevron-right').addClass('fa-chevron-left');
                    $modal.find('.modal-footer').show();
                    $modal.find('.report-buttons-section').show();
                }
            });
        });

        function test_ftp() {
            let msgPanel = $('#test_ftp_upload');
            let testBtn = $('#test_ftp_btn');

            $.ajax({
                type: 'POST',
                dataType: 'json',
                data: {
                    url: $('#send_to_ftp').val(),
                },
                url: '{{ route('ftp.test') }}',
                beforeSend: function() {
                    testBtn.attr('disabled', 'disabled');
                    msgPanel.hide();
                },
                success: function(res) {
                    testBtn.removeAttr('disabled');

                    $('.input_error_send_to_ftp').remove();

                    res.status
                        ? msgPanel.show().removeClass('alert-danger').addClass('alert-success').html(res.message)
                        : msgPanel.show().removeClass('alert-success').addClass('alert-danger').html(res.message);
                },
                error: function(jqXHR) {
                    const res = JSON.parse(jqXHR.responseText);
                    const message = res ? res.message : '{{ trans('front.unexpected_error') }}';

                    testBtn.removeAttr('disabled');
                    msgPanel.show().removeClass('alert-success').addClass('alert-danger').html(message);
                }
            });
        }
    </script>
@stop

