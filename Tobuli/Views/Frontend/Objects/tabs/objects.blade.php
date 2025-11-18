{{-- Objects Tab Filter - Only visible in objects_tab --}}
<div id="objects-tab-filter-container" class="objects-tab-only">
<div class="panel-group" id="objects-filters-accordion" role="tablist" aria-multiselectable="true">
    <div class="panel panel-default">

        {{-- Header --}}

        <div class="panel-heading" role="tab" id="objects-filters-heading"
             style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;">

            <h4 class="panel-title" style="margin:0;">
                <a role="button"
                   data-toggle="collapse"
                   data-parent="#objects-filters-accordion"
                   href="#objects-filters-collapse"
                   aria-expanded="false"
                   aria-controls="objects-filters-collapse"
                   id="objects-filters-toggle">
                    <i class="fa fa-filter"></i> {{ trans('front.filters') }}
                </a>
            </h4>

            <div style="display:flex;align-items:center;gap:.5rem;">
                <!-- 🔹 Clear Filters Button -->
                <!-- existing collapse toggle button -->
                <button class="btn btn-default btn-sm"
                        type="button"
                        id="objects-filters-toggle-btn"
                        data-toggle="collapse"
                        data-target="#objects-filters-collapse"
                        aria-expanded="false"
                        aria-controls="objects-filters-collapse">
                    <i class="fa fa-chevron-down"></i>
                </button>

                <button class="btn btn-default btn-sm"
                        type="button"
                        id="objects-filters-clear-btn"
                        title="{{ trans('front.clear_filters') }}">
                    <i class="fa fa-times"></i>
                </button>
            </div>
        </div>

        {{-- Accordion body --}}
        <div id="objects-filters-collapse" class="panel-collapse collapse" role="tabpanel" aria-labelledby="objects-filters-heading">
            <div class="panel-body">

                <div class="tab-pane-header">
                    <div class="form filters-grid">

                        <form id="objects-filters-form" onsubmit="return false;">
                            {{-- Row 1 --}}
                            <div class="input-group two-col">
                                <div class="form-group same">
                                    <label for="filter_company">{{ trans('front.company') }}</label>
                                    {!! Form::select('company_id', $companies ?? [], null, [
                                        'class' => 'form-control select2able',
                                        'id' => 'filter_company',
                                        'placeholder' => trans('front.select_company'),
                                    ]) !!}
                                </div>

                                <div class="form-group same">
                                    <label for="filter_branch">{{ trans('front.branch') }}</label>
                                    {!! Form::select('branch_id', $branches ?? [], null, [
                                        'class' => 'form-control select2able',
                                        'id' => 'filter_branch',
                                        'placeholder' => trans('front.select_branch'),
                                    ]) !!}
                                </div>
                            </div>

                            {{-- Row 2 --}}
                            <div class="input-group two-col">
                                <div class="form-group same">
                                    <label for="filter_group">{{ trans('front.group') }}</label>
                                    {!! Form::select('device_group_id', $deviceGroups ?? [], null, [
                                        'class' => 'form-control select2able',
                                        'id' => 'filter_group',
                                        'placeholder' => trans('front.select_group'),
                                    ]) !!}
                                </div>

                                <div class="form-group same">
                                    <label for="filter_device">{{ trans('front.device') }}</label>
                                    {!! Form::select('device_id', $devicesOptions ?? [], null, [
                                        'class' => 'form-control select2able',
                                        'id' => 'filter_device',
                                        'placeholder' => trans('front.select_device'),
                                    ]) !!}
                                </div>
                            </div>

                            {{-- Row 2.5: Status Filter --}}
                            <div class="input-group" style="z-index: 9999">
                                <div class="form-group same">
                                    <label for="filter_status">
                                        <i class="fa fa-filter"></i> {{ trans('validation.attributes.status') }}
                                    </label>
                                    {!! Form::select('status[]', $statuses ?? [], null, [
                                        'class' => 'form-control select2able status-filter-select',
                                        'id' => 'filter_status',
                                        'multiple' => 'multiple',
                                        'data-placeholder' => (trans('front.select_status') !== 'front.select_status' ? trans('front.select_status') : 'Select Status'),
                                    ]) !!}
                                </div>
                            </div>

                            {{-- Row 3: Search --}}
                            <div class="input-group" style="margin-top: 1rem;">

                                <div class="form-group search">
                                    {!! Form::text('search', null, [
                                        'class' => 'form-control',
                                        'id' => 'filter_search',
                                        'placeholder' => trans('front.search'),
                                        'autocomplete' => 'off'
                                    ]) !!}
                                </div>
                                <span class="input-group-btn">
                {{--
                <button class="btn btn-default" type="button">
                    <i class="icon filter"></i>
                </button>
                --}}
                                    <?php /*
                <button class="btn btn-primary" type="button"  data-url="{!! \Tobuli\Lookups\Tables\DevicesLookupTable::route('index') !!}" data-modal="devices_lookup">
                    <i class="icon lookup"></i>
                </button>
                */ ?>


                                    @if ( config('addon.object_filter') )
                                        <a class="btn btn-default" href="javascript:" data-url="{{ route('objects.sidebar.filters') }}" data-modal="device_sidebar_filter">
                    <i class="icon filter"></i>
                </a>
                                    @endif

                                    @if ( settings('plugins.object_listview.status') && Auth::User()->perm('devices', 'view') )
                                        <a href="{{ route('objects.listview') }}" class="btn btn-primary" target="_blank">
                        <i class="icon list"></i>
                    </a>
                                    @endif

                                    @if (Auth::User()->perm('custom_device_add', 'view'))
                                        <a class="btn btn-primary" href="{!!route('register.step.create', 'device')!!}">
                        <i class="icon add"></i>
                    </a>
                                    @else
                                        @php
                                            $actions = [];
                                            if (Auth::User()->perm('devices', 'edit')) {
                                                $actions[] = [
                                                   'url' => route('devices.create'),
                                                   'modal' => 'devices_create',
                                                   'title' => trans('front.devices'),
                                                ];
                                            }
                                            if (settings('plugins.beacons.status') && Auth::User()->perm('beacons', 'edit')) {
                                                $actions[] = [
                                                   'url' => route('beacons.create'),
                                                   'modal' => 'beacons_create',
                                                   'title' => trans('front.beacons'),
                                                ];
                                            }
                                        @endphp

                                        <div class="btn-group" id="device_add_btn">
                    @if (count($actions) > 1)
                                                <button class="btn btn-primary dropdown-toggle" data-toggle="dropdown">
                                <i class="icon add"></i>
                            </button>
                                                <ul class="dropdown-menu pull-left">
                                @foreach($actions as $action)
                                                        <li>
                                    <a href="javascript:" data-url="{{ $action['url'] }}" data-modal="{{ $action['modal'] }}">
                                        {{ $action['title'] }}
                                    </a>
                                </li>
                                                    @endforeach
                            </ul>

                                            @elseif(count($actions) > 0)
                                                <button class="btn btn-primary"
                                                        type="button"
                                                        data-url="{{ $actions[0]['url'] }}"
                                                        data-modal="{{ $actions[0]['modal'] }}">
                            <i class="icon add"></i>
                        </button>
                                            @endif
                    </div>
                                    @endif
            </span>

                            </div>

                            <button type="submit" style="display:none"></button>
                        </form>


                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
</div>
{{-- End Objects Tab Filter Container --}}

{{-- Vehicle Status Counters Section --}}
<div id="vehicle-status-counters" class="vehicle-status-counters-container objects-tab-only">
    @include('front::Objects.status-counters', ['statusCounts' => []])
</div>

{{-- Body --}}
<div class="tab-pane-body">
    <div id="ajax-items"></div>
</div>

{{-- === Styling for equal selects & layout === --}}
<style>
    .filters-grid { width: 100%; }
    .two-col {
        display: grid !important;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        width: 100% !important;
    }
    .form-group.same { width: 100%; }
    .form-group.same .form-control { width: 100%; }
    #objects-filters-collapse { position: relative; }
    #objects-filters-collapse .panel-body { overflow: visible; }
    .tab-pane-header, .tab-pane-body, .panel.panel-default { overflow: visible; }

    #objects-filters-clear-btn {
        font-weight: 600;
    }

    /* Status Filter Enhancements */
    .status-filter-select + .select2-container {
        width: 100% !important;
    }

    .bootstrap-select {
        z-index: 9999 !important;
    }

    .bootstrap-select .dropdown-menu {
        z-index: 99999 !important;
    }

    .bootstrap-select.open {
        z-index: 99999 !important;
        background-color: #ffffff !important;
    }

    .bootstrap-select .dropdown-menu.inner {
        z-index: 999999 !important;
        max-height: 100px;
        overflow-y: auto;
    }

    .status-filter-select + .select2-container .select2-selection {
        min-height: 38px;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 2px;
    }

    /* Search box styling */
    .status-filter-select + .select2-container .select2-search--inline {
        width: 100%;
        margin: 2px;
    }

    .status-filter-select + .select2-container .select2-search__field {
        width: 100% !important;
        padding: 5px 8px;
        border: none;
        outline: none;
        font-size: 14px;
    }

    .status-filter-select + .select2-container .select2-search__field::placeholder {
        color: #999;
        opacity: 1;
    }

    /* Dropdown search box styling */
    .status-filter-select + .select2-container .select2-dropdown .select2-search--dropdown {
        padding: 8px;
        border-bottom: 1px solid #ddd;
        background-color: #f9f9f9;
    }

    .status-filter-select + .select2-container .select2-dropdown .select2-search__field {
        width: 100%;
        padding: 8px 12px 8px 35px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
        background-color: #fff;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23999' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='8'%3E%3C/circle%3E%3Cpath d='m21 21-4.35-4.35'%3E%3C/path%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: 12px center;
        background-size: 16px 16px;
    }

    .status-filter-select + .select2-container .select2-dropdown .select2-search__field:focus {
        border-color: #337ab7;
        outline: none;
        box-shadow: 0 0 0 2px rgba(51, 122, 183, 0.25);
    }

    .status-filter-select + .select2-container .select2-dropdown .select2-search__field::placeholder {
        color: #999;
        opacity: 1;
    }

    .status-filter-select + .select2-container .select2-selection__choice {
        background-color: #f0f0f0;
        border: 1px solid #ddd;
        border-radius: 3px;
        padding: 4px 8px;
        margin: 2px;
        display: inline-flex;
        align-items: center;
        font-size: 13px;
        line-height: 1.4;
    }

    .status-filter-select + .select2-container .select2-selection__choice .status-badge {
        margin-right: 5px;
        flex-shrink: 0;
    }

    .status-filter-select + .select2-container .select2-selection__choice__remove {
        color: #999;
        margin-right: 5px;
        font-weight: bold;
    }

    .status-filter-select + .select2-container .select2-selection__choice__remove:hover {
        color: #d9534f;
    }

    .status-filter-select + .select2-container .select2-selection__choice:hover {
        background-color: #e8e8e8;
        border-color: #bbb;
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }

    /* Status badge in dropdown - Statuses: Moving (Green), Idle (Yellow), Stop (Red), Inactive (Blue), Never Connected (Gray) */
    .status-badge {
        display: inline-block;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        margin-right: 8px;
        vertical-align: middle;
        border: 1px solid rgba(0,0,0,0.1);
    }

    .status-badge.move { background-color: #5cb85c; }              /* Moving - Green */
    .status-badge.idle { background-color: #f0ad4e; }                /* Idle - Yellow */
    .status-badge.stop { background-color: #d9534f; }                /* Stop - Red */
    .status-badge.inactive { background-color: #5bc0de; }           /* Inactive - Blue */
    .status-badge.never-connected { background-color: #999; }       /* Never Connected - Gray */

    /* Dropdown option styling */
    .select2-results__option[data-status] {
        padding: 8px 12px;
        display: flex;
        align-items: center;
    }

    /* Limit dropdown height and enable scrolling */
    .select2-dropdown,
    .select2-results__options {
        max-height: 260px !important;
        overflow-y: auto !important;
    }

    .select2-results__option[data-status]:hover {
        background-color: #f5f5f5;
    }

    .select2-results__option[data-status].select2-results__option--highlighted {
        background-color: #337ab7;
        color: white;
    }

    .select2-results__option[data-status].select2-results__option--highlighted .status-badge {
        border-color: rgba(255,255,255,0.5);
    }

    /* Vehicle Status Counters Styling */
    .vehicle-status-counters-container {
        padding: 0;
        background-color: transparent;
        border: none;
        margin-bottom: 0.5rem;
    }

    .vehicle-status-counters {
        display: flex;
        flex-wrap: nowrap;
        gap: 0.5rem;
        align-items: center;
        justify-content: flex-start;
        overflow-x: hidden;
        padding: 0.5rem 0;
    }

    .status-counter-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        min-width: 50px;
        width: 50px;
        padding: 0.4rem 0.15rem;
        background-color: transparent;
        border: none;
        border-radius: 0;
        cursor: pointer;
        transition: all 0.3s ease;
        position: relative;
        box-shadow: none;
        flex-shrink: 0;
    }

    .status-counter-box:hover {
        transform: translateY(-2px);
    }

    .status-counter-box.active .status-icon-circle {
        box-shadow: 0 0 0 2px rgba(51, 122, 183, 0.3);
    }

    .status-counter-box .status-icon-circle {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.35rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
    }

    .status-counter-box:hover .status-icon-circle {
        transform: scale(1.05);
        box-shadow: 0 3px 6px rgba(0,0,0,0.15);
    }

    .status-counter-box .status-icon-circle i {
        color: #fff;
        font-size: 14px;
        text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }

    .status-counter-box .status-box-label {
        display: flex;
        align-items: center;
        justify-content: center;
        color: #333;
        font-weight: 500;
        font-size: 9px;
        line-height: 1.1;
        text-align: center;
        margin-bottom: 0.2rem;
        min-height: 18px;
        word-break: break-word;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .status-counter-box .status-box-count {
        display: flex;
        align-items: center;
        justify-content: center;
        color: #337ab7;
        font-weight: 700;
        font-size: 13px;
        line-height: 1;
        padding: 0;
        min-height: 16px;
    }

    /* Tooltip styling */
    .status-counter-box[data-toggle="tooltip"] {
        position: relative;
    }

    /* Bootstrap tooltip override if needed */
    .tooltip-inner {
        background-color: #333;
        color: #fff;
        padding: 6px 10px;
        border-radius: 4px;
        font-size: 12px;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .vehicle-status-counters {
            gap: 0.4rem;
        }

        .status-counter-box {
            min-width: 45px;
            width: 45px;
            padding: 0.35rem 0.1rem;
        }

        .status-counter-box .status-icon-circle {
            width: 28px;
            height: 28px;
            margin-bottom: 0.3rem;
        }

        .status-counter-box .status-icon-circle i {
            font-size: 12px;
        }

        .status-counter-box .status-box-count {
            font-size: 12px;
        }

        .status-counter-box .status-box-label {
            font-size: 8px;
            min-height: 16px;
        }
    }

    /* Hide objects tab filter in Events and History tabs */
    #events_tab .objects-tab-only,
    #history_tab .objects-tab-only {
        display: none !important;
    }

    /* Show objects tab filter only in objects_tab */
    #objects_tab .objects-tab-only {
        display: block;
    }

    /* Accordion container must not hide dropdown */
    #objects-filters-collapse {
        overflow: visible !important;
        /* Optimize collapse animation performance */
        will-change: height;
        transform: translateZ(0);
        backface-visibility: hidden;
    }
    
    /* Optimize panel body during transitions */
    #objects-filters-collapse.collapsing .panel-body {
        will-change: height;
        transform: translateZ(0);
    }
    
    /* Close Select2 dropdowns during collapse to prevent lag */
    #objects-filters-collapse.collapsing .select2-container--open {
        display: none !important;
    }
    
    /* Optimize collapse transition speed */
    #objects-filters-collapse.collapsing {
        transition: height 0.25s ease;
    }
    
    /* Optimize Select2 dropdown positioning */
    .select2-dropdown-optimized {
        will-change: transform;
        transform: translateZ(0);
    }


    /* Ensure dropdown isn't clipped */
    .panel-body,
    .tab-pane-header,
    .tab-pane-body,
    .filters-grid {
        overflow: visible !important;
    }

    /* Make sidebar full height of the page */
    #sidebar.sidebar.left {
        height: 100vh !important;
        max-height: 100vh !important;
        top: 0 !important;
        bottom: 0 !important;
        z-index: 10000 !important;
        position: relative !important;
    }

    #sidebar .sidebar-content {
        height: 100% !important;
        max-height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        overflow: hidden !important;
    }

    #sidebar .sidebar-content .nav-tabs {
        flex-shrink: 0 !important;
    }

    #sidebar .sidebar-content .tab-content {
        flex: 1 !important;
        display: flex !important;
        flex-direction: column !important;
        min-height: 0 !important;
        overflow: hidden !important;
    }

    #sidebar .sidebar-content #objects_tab.tab-pane {
        flex: 1 !important;
        display: flex !important;
        flex-direction: column !important;
        min-height: 0 !important;
        overflow: hidden !important;
    }

    #sidebar .sidebar-content #objects_tab .tab-pane-body {
        flex: 1 !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        min-height: 0 !important;
    }
 </style>

{{-- === Script === --}}
{{--@push('scripts')--}}
{{--    <script>--}}
{{--        (function ($) {--}}
{{--            $(function () {--}}
{{--                var $collapse = $('#objects-filters-collapse');--}}
{{--                var $btn = $('#objects-filters-toggle-btn');--}}
{{--                var $title = $('#objects-filters-toggle');--}}

{{--                function isOpen() {--}}
{{--                    return $collapse.hasClass('in') || $collapse.hasClass('show');--}}
{{--                }--}}

{{--                function syncIcon() {--}}
{{--                    var open = isOpen();--}}
{{--                    $btn.attr('aria-expanded', open ? 'true' : 'false');--}}
{{--                    $btn.find('i')--}}
{{--                        .removeClass('fa-chevron-down fa-chevron-up')--}}
{{--                        .addClass(open ? 'fa-chevron-up' : 'fa-chevron-down');--}}
{{--                    if ($title.length) $title.attr('aria-expanded', open ? 'true' : 'false');--}}
{{--                }--}}

{{--                // Sync chevron when collapsed/expanded--}}
{{--                $collapse.on('shown.bs.collapse hidden.bs.collapse', function () {--}}
{{--                    syncIcon();--}}
{{--                    initSelects();--}}
{{--                });--}}

{{--                // Toggle button fallback--}}
{{--                $btn.on('click', function () {--}}
{{--                    if (!$collapse.is(':animated')) $collapse.collapse('toggle');--}}
{{--                });--}}

{{--                // --- Select2 init (searchable) -----}}
{{--                function initSelects() {--}}
{{--                    if (!$.fn.select2) return;--}}

{{--                    var $parent = $collapse;--}}
{{--                    ['#filter_company', '#filter_branch', '#filter_group', '#filter_device'].forEach(function (sel) {--}}
{{--                        var $el = $(sel);--}}
{{--                        if (!$el.length) return;--}}

{{--                        try { if ($el.data('select2')) $el.select2('destroy'); } catch (e) {}--}}

{{--                        $el.select2({--}}
{{--                            width: '100%',--}}
{{--                            dropdownParent: $parent,--}}
{{--                            placeholder: $el.attr('placeholder') || '',--}}
{{--                            allowClear: true--}}
{{--                        });--}}
{{--                    });--}}
{{--                }--}}

{{--                // Initialize once--}}
{{--                syncIcon();--}}
{{--                initSelects();--}}
{{--            });--}}
{{--        })(jQuery);--}}
{{--    </script>--}}
{{--@endpush--}}


<script src="{{ asset_resource('assets/js/jquery.min.js') }}" type="text/javascript"></script>

<script>
    (function($){

        $(function (){

        });
        $(function(){
            // Hide objects tab filter when switching to Events or History tabs
            function toggleObjectsFilter() {
                // Get the active tab pane ID - check within sidebar first
                var $activeTab = $('#sidebar .tab-pane.active, .tab-content .tab-pane.active').first();
                var activeTabId = $activeTab.length ? $activeTab.attr('id') : '';
                var $filterContainer = $('#objects-tab-filter-container, #vehicle-status-counters');
                
                if (activeTabId === 'objects_tab') {
                    $filterContainer.show();
                    $('.indent-lvl1').show();
                } else if (activeTabId === 'events_tab' || activeTabId === 'history_tab') {
                    $filterContainer.hide();
                    $('.indent-lvl1').hide();
                }
            }
            
            // Hook into app.openTab if it exists (for programmatic tab switching)
            // Wait for app to be available in case it's loaded after this script
            function hookIntoOpenTab() {
                if (typeof app !== 'undefined' && typeof app.openTab === 'function') {
                    // Only hook once
                    if (!app.openTab._hooked) {
                        var originalOpenTab = app.openTab;
                        app.openTab = function(tab_id) {
                            var result = originalOpenTab.call(this, tab_id);
                            // Check after a short delay to ensure tab is fully switched
                            setTimeout(toggleObjectsFilter, 50);
                            return result;
                        };
                        app.openTab._hooked = true;
                    }
                }
            }
            
            // Try immediately
            hookIntoOpenTab();
            
            // Also try after delays in case app loads later
            setTimeout(hookIntoOpenTab, 100);
            setTimeout(hookIntoOpenTab, 500);
            
            // Listen to Bootstrap tab events - multiple approaches for reliability
            // Method 1: Listen on document (event bubbling)
            $(document).on('shown.bs.tab', function(e) {
                toggleObjectsFilter();
            });
            
            // Method 2: Listen specifically to tab links
            $(document).on('shown.bs.tab', 'a[data-toggle="tab"]', function(e) {
                toggleObjectsFilter();
            });
            
            // Method 3: Listen on sidebar container
            $('#sidebar').on('shown.bs.tab', 'a[data-toggle="tab"]', function(e) {
                toggleObjectsFilter();
            });
            
            // Method 4: Use MutationObserver as a reliable fallback to watch for class changes
            if (typeof MutationObserver !== 'undefined') {
                var observer = new MutationObserver(function(mutations) {
                    var shouldCheck = false;
                    mutations.forEach(function(mutation) {
                        if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                            var $target = $(mutation.target);
                            if ($target.hasClass('tab-pane')) {
                                shouldCheck = true;
                            }
                        }
                    });
                    if (shouldCheck) {
                        setTimeout(toggleObjectsFilter, 10);
                    }
                });
                
                // Observe all tab-pane elements when they exist
                function observeTabs() {
                    $('.tab-pane').each(function() {
                        // Check if already observed
                        if (!$(this).data('observed')) {
                            observer.observe(this, {
                                attributes: true,
                                attributeFilter: ['class']
                            });
                            $(this).data('observed', true);
                        }
                    });
                }
                
                // Try to observe immediately
                observeTabs();
                
                // Also try after delays in case tabs are added dynamically
                setTimeout(observeTabs, 100);
                setTimeout(observeTabs, 500);
                setTimeout(observeTabs, 1000);
            }
            
            // Initial check on page load
            setTimeout(toggleObjectsFilter, 100);
            
        });
        $(function(){
            var $collapse = $('#objects-filters-collapse');
            var $form     = $('#objects-filters-form');
            var $btn      = $('#objects-filters-toggle-btn');
            var $title    = $('#objects-filters-toggle');
            
            // Helper function to check if collapse is open
            function isOpen() {
                return $collapse.hasClass('in') || $collapse.hasClass('show');
            }
            
            // Sync chevron icon with collapse state
            function syncIcon() {
                var open = isOpen();
                $btn.attr('aria-expanded', open ? 'true' : 'false');
                $btn.find('i')
                    .removeClass('fa-chevron-down fa-chevron-up')
                    .addClass(open ? 'fa-chevron-up' : 'fa-chevron-down');
                if ($title.length) {
                    $title.attr('aria-expanded', open ? 'true' : 'false');
                }
            }
            
            // Close all Select2 dropdowns before collapse starts to prevent lag
            function closeSelect2Dropdowns() {
                // Close all Select2 dropdowns inside the collapse
                $collapse.find('.select2-container--open').each(function() {
                    var $select2 = $(this);
                    var $select = $select2.prev('select');
                    if ($select.length && $select.data('select2')) {
                        $select.select2('close');
                    }
                });
            }
            
            // Track collapse state to prevent Select2 recalculations
            var isCollapsing = false;
            
            // Handle collapse events
            $collapse.on('show.bs.collapse', function() {
                // Close Select2 dropdowns before expanding to prevent lag
                isCollapsing = true;
                closeSelect2Dropdowns();
            });
            
            $collapse.on('hide.bs.collapse', function() {
                // Close Select2 dropdowns before collapsing to prevent lag
                isCollapsing = true;
                closeSelect2Dropdowns();
            });
            
            $collapse.on('shown.bs.collapse hidden.bs.collapse', function() {
                // Sync icon after animation completes
                isCollapsing = false;
                syncIcon();
            });
            
            // Initial icon sync
            syncIcon();

            var $company  = $('#filter_company');
            var $branch   = $('#filter_branch');
            var $group    = $('#filter_group');
            var $device   = $('#filter_device');
            var $status   = $('#filter_status');
            var $search   = $('#filter_search');

            var $target   = $('#ajax-items');

            // The route that returns the sidebar HTML (company.blade.php)
            var SIDEBAR_URL = "{{ route('objects.sidebar') }}";
            // The route that returns the status counts HTML
            var STATUS_COUNTS_URL = "{{ route('objects.sidebar.status_counts') }}";

            // Helper function to get value from select (works with both Select2 and Bootstrap Select)
            function getSelectValue($el) {
                if (!$el.length) return '';
                
                // For Bootstrap Select, the underlying select element's val() should work
                // But we need to get it from the actual select element, not the wrapper
                var val = $el.val();
                
                // Handle multi-select (returns array)
                if ($el.attr('multiple')) {
                    return val && val.length > 0 ? val : [];
                }
                
                // Return single value or empty string
                return val || '';
            }

            // 1) Build current query params from inputs:
            function params() {
                var statusValues = getSelectValue($status);
                
                // Ensure statusValues is an array for multi-select
                if (!Array.isArray(statusValues)) {
                    statusValues = statusValues ? [statusValues] : [];
                }
                
                // Filter out empty values and 'all' option
                // If 'all' is selected, don't apply status filter (show all objects)
                statusValues = statusValues.filter(function(v) { 
                    return v && v !== '' && v !== null && v !== 'all'; 
                });
                
                var filters = {};
                
                if (statusValues.length > 0) {
                    filters.status = statusValues;
                }

                var result = {
                    company_id:      getSelectValue($company) || '',
                    branch_id:       getSelectValue($branch) || '',
                    device_group_id: getSelectValue($group) || '',
                    device_id:       getSelectValue($device) || '',
                    search:          ($search.val() || '').trim()
                };

                // Only add filters if there are actual filter values
                if (Object.keys(filters).length > 0) {
                    result.filters = filters;
                }

                return result;
            }

            // 2) Fetch and replace the sidebar:
            var req = null;
            function loadSidebar(pushUrl = true) {
                var q = params();
                
                // Debug logging (remove in production)
                console.log('Loading sidebar with params:', q);

                if (req && req.abort) { try { req.abort(); } catch(e) {} }
                req = $.get(SIDEBAR_URL, q)
                    .done(function(html){
                        $target.html(html);

                        // Keep URL in sync (optional but useful)
                        if (pushUrl && history && history.pushState) {
                            var qs = $.param(q);
                            history.pushState(q, '', location.pathname + (qs ? ('?' + qs) : ''));
                        }
                    })
                    .fail(function(xhr){
                        console.error('Sidebar load failed', xhr.status, xhr.responseText);
                    });
            }

            // Update active state of status boxes when status filter changes
            function updateStatusBoxesActiveState() {
                var selectedStatuses = getSelectValue($status);
                if (!Array.isArray(selectedStatuses)) {
                    selectedStatuses = selectedStatuses ? [selectedStatuses] : [];
                }
                
                $('.status-counter-box').each(function() {
                    var $box = $(this);
                    var statusValue = $box.data('status');
                    
                    // Remove active class
                    $box.removeClass('active');
                    
                    // If no status selected or "all" is selected, highlight "all" box
                    if (selectedStatuses.length === 0 || selectedStatuses.indexOf('all') > -1) {
                        if (statusValue === 'all') {
                            $box.addClass('active');
                        }
                    } else if (selectedStatuses.indexOf(statusValue) > -1) {
                        // Highlight boxes that match selected statuses
                        $box.addClass('active');
                    }
                });
            }

            // Load status counters
            var statusCountsReq = null;
            function loadStatusCounters() {
                var q = params();

                if (statusCountsReq && statusCountsReq.abort) { try { statusCountsReq.abort(); } catch(e) {} }
                statusCountsReq = $.get(STATUS_COUNTS_URL, q)
                    .done(function(html){
                        $('#vehicle-status-counters').html(html);
                        // Initialize tooltips after loading
                        if ($.fn.tooltip) {
                            $('#vehicle-status-counters [data-toggle="tooltip"]').tooltip();
                        }
                        // Update active state after loading
                        setTimeout(updateStatusBoxesActiveState, 100);
                    })
                    .fail(function(xhr){
                        console.error('Status counts load failed', xhr.status);
                    });
            }

            // === CLEAR FILTER BUTTON ===
            $('#objects-filters-clear-btn').on('click', function () {
                // reset selects and search (works with both Select2 and Bootstrap Select)
                $('#filter_company, #filter_branch, #filter_group, #filter_device, #filter_status').each(function() {
                    var $el = $(this);
                    $el.val(null);
                    
                    // Trigger appropriate event based on what's initialized
                    if ($el.data('selectpicker')) {
                        $el.selectpicker('refresh');
                        $el.trigger('changed.bs.select');
                    } else if ($el.data('select2')) {
                        $el.trigger('change.select2');
                    } else {
                        $el.trigger('change');
                    }
                });

                $('#filter_search').val('');

                // reload sidebar with no filters
                loadSidebar(true);
                loadStatusCounters();
            });

            // Helper function to clear select value (works with both Select2 and Bootstrap Select)
            function clearSelectValue($el) {
                if (!$el.length) return;
                
                $el.val(null);
                
                // Trigger appropriate refresh based on what's initialized
                if ($el.data('selectpicker')) {
                    $el.selectpicker('refresh');
                } else if ($el.data('select2')) {
                    $el.trigger('change.select2');
                } else {
                    $el.trigger('change');
                }
            }

            // Helper function to reset dependent filters based on selected filter
            function resetDependentFilters(selectedFilter) {
                switch(selectedFilter) {
                    case 'company':
                        // When company is selected, reset branch, group, and device
                        clearSelectValue($branch);
                        clearSelectValue($group);
                        clearSelectValue($device);
                        break;
                    case 'branch':
                        // When branch is selected, reset group and device
                        clearSelectValue($group);
                        clearSelectValue($device);
                        break;
                    case 'group':
                        // When group is selected, reset device
                        clearSelectValue($device);
                        break;
                    case 'device':
                        // When device is selected, don't reset anything
                        // The backend will show the full path
                        break;
                }
            }

            // Helper function to attach change event (works with both Select2 and Bootstrap Select)
            function attachFilterChange($el, callback, filterName) {
                if (!$el.length) return;
                
                // Wrap callback with logging and cascading reset
                var wrappedCallback = function(e) {
                    var value = getSelectValue($el);
                    console.log('Filter changed:', filterName, 'Value:', value);
                    
                    // Only reset if a value is actually selected (not cleared)
                    if (value && value !== '' && value !== null) {
                        resetDependentFilters(filterName);
                    }
                    
                    callback.call(this, e);
                };
                
                // Attach Bootstrap Select event
                $el.on('changed.bs.select', wrappedCallback);
                
                // Attach Select2 event
                $el.on('change.select2', wrappedCallback);
                
                // Attach standard change event as fallback
                $el.on('change', wrappedCallback);
            }

            // 3) Wire events:
            // When you choose a more specific filter, clear its children to avoid mismatched combinations.
            attachFilterChange($company, function(){
                loadSidebar();
                loadStatusCounters();
            }, 'company');

            attachFilterChange($branch, function(){
                loadSidebar();
                loadStatusCounters();
            }, 'branch');

            attachFilterChange($group, function(){
                loadSidebar();
                loadStatusCounters();
            }, 'group');

            attachFilterChange($device, function(){
                loadSidebar();
                loadStatusCounters();
            }, 'device');

            attachFilterChange($status, function(){
                loadSidebar();
                loadStatusCounters();
            }, 'status');

            // Debounce search typing:
            var t = null;
            $search.on('input', function(){
                clearTimeout(t);
                t = setTimeout(function(){ 
                    loadSidebar(); 
                    loadStatusCounters();
                }, 300);
            });

            // 4) Initial load (once the page appears)
            loadSidebar(false);
            loadStatusCounters();
            
            // Initialize tooltips for initial status counters (if already loaded)
            setTimeout(function() {
                if ($.fn.tooltip) {
                    $('#vehicle-status-counters [data-toggle="tooltip"]').tooltip();
                }
            }, 100);

            // Handle status counter box clicks
            $(document).on('click', '.status-counter-box', function() {
                var $box = $(this);
                var statusValue = $box.data('status');
                
                // Remove active class from all boxes
                $('.status-counter-box').removeClass('active');
                
                // If "all" is clicked, clear status filter
                if (statusValue === 'all') {
                    $status.val(null);
                    if ($status.data('select2')) {
                        $status.trigger('change.select2');
                    } else if ($status.data('selectpicker')) {
                        $status.selectpicker('refresh');
                        $status.trigger('changed.bs.select');
                    } else {
                        $status.trigger('change');
                    }
                } else {
                    // Set the status filter to the clicked status
                    var currentValues = $status.val() || [];
                    if (!Array.isArray(currentValues)) {
                        currentValues = [currentValues];
                    }
                    
                    // Toggle: if already selected, remove it; otherwise add it
                    var index = currentValues.indexOf(statusValue);
                    if (index > -1) {
                        currentValues.splice(index, 1);
                    } else {
                        currentValues.push(statusValue);
                    }
                    
                    // Remove 'all' if present
                    currentValues = currentValues.filter(function(v) { return v !== 'all'; });
                    
                    $status.val(currentValues.length > 0 ? currentValues : null);
                    
                    if ($status.data('select2')) {
                        $status.trigger('change.select2');
                    } else if ($status.data('selectpicker')) {
                        $status.selectpicker('refresh');
                        $status.trigger('changed.bs.select');
                    } else {
                        $status.trigger('change');
                    }
                }
            });

            // Update active state when status filter changes
            $status.on('change select2:select select2:unselect select2:clear changed.bs.select', function() {
                setTimeout(updateStatusBoxesActiveState, 50);
            });

            // Initial update of active state
            setTimeout(updateStatusBoxesActiveState, 200);

            // Helper function to set select value (works with both Select2 and Bootstrap Select)
            function setSelectValue($el, value) {
                if (!$el.length) return;
                
                $el.val(value);
                
                // Trigger appropriate refresh based on what's initialized
                if ($el.data('selectpicker')) {
                    $el.selectpicker('refresh');
                    $el.trigger('changed.bs.select');
                } else if ($el.data('select2')) {
                    $el.trigger('change.select2');
                } else {
                    $el.trigger('change');
                }
            }

            // 5) Back/forward support: restore UI and reload
            window.addEventListener('popstate', function(e){
                var s = e.state || {};
                setSelectValue($company, s.company_id || '');
                setSelectValue($branch, s.branch_id || '');
                setSelectValue($group, s.device_group_id || '');
                setSelectValue($device, s.device_id || '');
                if (s.filters && s.filters.status) {
                    setSelectValue($status, s.filters.status);
                } else {
                    setSelectValue($status, null);
                }
                $search.val(s.search || '');
                loadSidebar(false);
                loadStatusCounters();
            });

            // Status color mapping - Statuses: Moving (Green), Idle (Yellow), Stop (Red), Inactive (Blue), Never Connected (Gray)
            var statusColors = {
                'move': '#5cb85c',              // Moving - Green
                'idle': '#f0ad4e',              // Idle - Yellow
                'stop': '#d9534f',              // Stop - Red
                'inactive': '#5bc0de',          // Inactive - Blue
                'never_connected': '#999'       // Never Connected - Gray
            };

            // Get status color class
            function getStatusColorClass(status) {
                return status ? status.toLowerCase().replace('_', '-') : '';
            }

            // Your select2 init can stay as you had; ensure dropdownParent is the collapse
            (function initSelects(){
                if (!$.fn.select2) return;
                
                // Initialize regular selects
                [$company,$branch,$group,$device].forEach(function($el){
                    if (!$el.length) return;
                    try { if ($el.data('select2')) $el.select2('destroy'); } catch(e){}
                    $el.select2({
                        width: '100%',
                        dropdownParent: $collapse,
                        placeholder: $el.attr('placeholder') || '',
                        allowClear: true
                    });
                    
                    // Close dropdown if collapse starts
                    $el.on('select2:open', function() {
                        if (isCollapsing) {
                            $el.select2('close');
                        }
                    });
                });

                // Enhanced initialization for status filter
                if ($status.length) {
                    try { if ($status.data('select2')) $status.select2('destroy'); } catch(e){}
                    
                    $status.select2({
                        width: '100%',
                        dropdownParent: $collapse,
                        placeholder: $status.data('placeholder') || $status.attr('placeholder') || 'Select Status',
                        allowClear: true,
                        closeOnSelect: false,
                        minimumResultsForSearch: 0, // Always show search box
                        // Optimize dropdown positioning
                        dropdownCssClass: 'select2-dropdown-optimized',
                        matcher: function(params, data) {
                            // If there is no search term, return all data
                            if ($.trim(params.term) === '') {
                                return data;
                            }
                            
                            // Check if the search term matches the text (case-insensitive)
                            if (data.text && data.text.toLowerCase().indexOf(params.term.toLowerCase()) !== -1) {
                                return data;
                            }
                            
                            // Check if the search term matches the ID (status value)
                            if (data.id && data.id.toLowerCase().indexOf(params.term.toLowerCase()) !== -1) {
                                return data;
                            }
                            
                            // Return null if no match
                            return null;
                        },
                        language: {
                            noResults: function() {
                                return 'No statuses found';
                            },
                            searching: function() {
                                return 'Searching...';
                            },
                            inputTooShort: function() {
                                return 'Type to search statuses';
                            }
                        },
                        templateResult: function(data) {
                            if (!data.id) {
                                return data.text;
                            }
                            var statusValue = data.id;
                            var statusClass = getStatusColorClass(statusValue);
                            var $result = $('<span style="display: flex; align-items: center;"><span class="status-badge ' + statusClass + '"></span><span style="margin-left: 8px;">' + data.text + '</span></span>');
                            return $result;
                        },
                        templateSelection: function(data) {
                            // For multi-select, this is used for placeholder only
                            if (!data.id) {
                                return data.text;
                            }
                            return data.text;
                        },
                        escapeMarkup: function(markup) {
                            return markup;
                        }
                    });
                    
                    // Close dropdown if collapse starts
                    $status.on('select2:open', function() {
                        if (isCollapsing) {
                            $status.select2('close');
                        }
                    });

                    // Enhance selected items display with badges
                    function updateStatusChoices() {
                        var $container = $status.next('.select2-container');
                        var selectedCount = $status.val() ? $status.val().length : 0;
                        
                        // Update count indicator
                        if (selectedCount > 0) {
                            $container.find('.select2-selection__rendered').attr('data-count', selectedCount + ' selected');
                        } else {
                            $container.find('.select2-selection__rendered').removeAttr('data-count');
                        }
                        
                        // Add badges to choices
                        $container.find('.select2-selection__choice').each(function() {
                            var $choice = $(this);
                            if ($choice.find('.status-badge').length === 0) {
                                var choiceText = $choice.find('.select2-selection__choice__display').text() || $choice.text();
                                var option = $status.find('option').filter(function() {
                                    return $(this).text() === choiceText;
                                });
                                if (option.length) {
                                    var statusValue = option.val();
                                    var statusClass = getStatusColorClass(statusValue);
                                    var $badge = $('<span class="status-badge ' + statusClass + '"></span>');
                                    $choice.find('.select2-selection__choice__display').prepend($badge);
                                }
                            }
                        });
                    }

                    // Update choices when selection changes
                    $status.on('select2:select select2:unselect select2:clear', function() {
                        setTimeout(updateStatusChoices, 10);
                    });

                    // Initial update
                    setTimeout(updateStatusChoices, 100);
                }
            })();

        });
    })(jQuery);
</script>

