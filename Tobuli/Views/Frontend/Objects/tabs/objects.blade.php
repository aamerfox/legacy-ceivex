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

                            {{-- Row 3: Search --}}
                            <div class="input-group">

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
            var $collapse = $('#objects-filters-collapse');
            var $form     = $('#objects-filters-form');

            var $company  = $('#filter_company');
            var $branch   = $('#filter_branch');
            var $group    = $('#filter_group');
            var $device   = $('#filter_device');
            var $search   = $('#filter_search');

            var $target   = $('#ajax-items');

            // The route that returns the sidebar HTML (company.blade.php)
            var SIDEBAR_URL = "{{ route('objects.sidebar') }}";

            // 1) Build current query params from inputs:
            function params() {
                return {
                    company_id:      $company.val() || '',
                    branch_id:       $branch.val() || '',
                    device_group_id: $group.val() || '',
                    device_id:       $device.val() || '',
                    search:          $search.val() || ''
                };
            }

            // 2) Fetch and replace the sidebar:
            var req = null;
            function loadSidebar(pushUrl = true) {
                var q = params();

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
                        console.error('Sidebar load failed', xhr.status);
                    });
            }

            // === CLEAR FILTER BUTTON ===
            $('#objects-filters-clear-btn').on('click', function () {
                // reset selects and search (keep Select2 in sync)
                $('#filter_company, #filter_branch, #filter_group, #filter_device')
                    .val(null)
                    .trigger('change.select2');

                $('#filter_search').val('');

                // reload sidebar with no filters
                loadSidebar(true);
            });

            // 3) Wire events:
            // When you choose a more specific filter, clear its children to avoid mismatched combinations.
            $company.on('change', function(){
                loadSidebar();
            });

            $branch.on('change', function(){
                // $group.val('').trigger('change.select2');
                // $device.val('').trigger('change.select2');
                loadSidebar();
            });

            $group.on('change', function(){
                // $device.val('').trigger('change.select2');
                loadSidebar();
            });

            $device.on('change', function(){
                loadSidebar();
            });

            // Debounce search typing:
            var t = null;
            $search.on('input', function(){
                clearTimeout(t);
                t = setTimeout(function(){ loadSidebar(); }, 300);
            });

            // 4) Initial load (once the page appears)
            loadSidebar(false);

            // 5) Back/forward support: restore UI and reload
            window.addEventListener('popstate', function(e){
                var s = e.state || {};
                $company.val(s.company_id || '').trigger('change.select2');
                $branch.val(s.branch_id || '').trigger('change.select2');
                $group.val(s.device_group_id || '').trigger('change.select2');
                $device.val(s.device_id || '').trigger('change.select2');
                $search.val(s.search || '');
                loadSidebar(false);
            });

            // Your select2 init can stay as you had; ensure dropdownParent is the collapse
            (function initSelects(){
                if (!$.fn.select2) return;
                [$company,$branch,$group,$device].forEach(function($el){
                    if (!$el.length) return;
                    try { if ($el.data('select2')) $el.select2('destroy'); } catch(e){}
                    $el.select2({
                        width: '100%',
                        dropdownParent: $collapse,
                        placeholder: $el.attr('placeholder') || '',
                        allowClear: true
                    });
                });
            })();

        });
    })(jQuery);
</script>

