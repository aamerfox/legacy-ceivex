@extends('Frontend.Reports.partials.layout')

@section('content')
    {{-- Collect all rows from all items into one array --}}
    @php
        $allRows = [];
        $totalDistance = 0;
        foreach ($report->getItems() as $item) {
            $itemRows = data_get($item, 'table.rows', []);
            if (!empty($itemRows)) {
                $allRows = array_merge($allRows, $itemRows);
                // Calculate total distance
                foreach ($itemRows as $row) {
                    $distanceStr = data_get($row, 'distance', '0');
                    // Extract numeric value from distance string (e.g., "5672.13 Km" -> 5672.13)
                    if (preg_match('/([\d.]+)/', $distanceStr, $matches)) {
                        $totalDistance += (float) $matches[1];
                    }
                }
            }
        }
    @endphp

    @if (!empty($allRows))
        <div class="panel panel-default">
            <div class="panel-body no-padding">
                <div class="table-responsive" style="max-width:100%; overflow-x:auto;">
                    <style>
                        .ts-table { min-width: 1400px; }
                        .ts-prog {
                            display:flex; width:140px; height:10px; border-radius:6px;
                            overflow:hidden; background:#eee; border:1px solid #ddd;
                            align-items:stretch;
                        }
                        .ts-prog > span { display:block; height:100%; }
                        .ts-prog .run  { background:#00FF00; }  /* green - matches Running status */
                        .ts-prog .stop { background:#FF0000; }  /* red - matches Stop status */
                        .ts-meta { font-size:12px; color:#666; }
                        .ts-subtable { background:#fafafa; }
                        
                        /* Expand/Collapse Icon Styling */
                        .expand-trips {
                            text-align: center;
                            vertical-align: middle;
                            cursor: pointer;
                            width: 30px;
                            padding: 8px 4px !important;
                        }
                        
                        .expand-icon {
                            display: inline-block;
                            font-size: 14px;
                            color: #333;
                            transition: transform 0.3s ease;
                            cursor: pointer;
                        }
                        
                        .expand-icon.expanded {
                            transform: rotate(90deg);
                        }
                        
                        .expand-icon.disabled {
                            color: #ccc;
                            cursor: not-allowed;
                            opacity: 0.5;
                        }
                        
                        /* Completely disable all hover effects - override Bootstrap table-hover */
                        #trip-summary-table.table-hover tbody tr:hover,
                        #trip-summary-table tbody tr:hover {
                            background-color: transparent !important;
                        }
                        
                        /* Device row styling */
                        .device-summary-row { 
                            cursor: pointer; 
                            transition: all 0.2s ease;
                            color: #333;
                        }
                        
                        /* Expanded state - darker orange */
                        .device-summary-row.expanded { 
                            background-color: #ffa500 !important; 
                            font-weight: bold;
                        }
                        
                        .device-summary-row.expanded td {
                            color: #000 !important;
                        }
                        
                        /* Colored cells - ensure text is always black and bold for better contrast */
                        .device-summary-row td[style*="background-color: #00FF00"],
                        .device-summary-row td[style*="background-color: #FFFF00"],
                        .device-summary-row td[style*="background-color: #FF0000"],
                        .device-summary-row td[style*="background-color: #0000FF"] {
                            color: #000 !important;
                            font-weight: 600;
                        }
                        
                        /* Blue background needs white text for better contrast */
                        .device-summary-row td[style*="background-color: #0000FF"] {
                            color: #fff !important;
                            font-weight: 600;
                        }
                        
                        /* Red background - ensure good contrast */
                        .device-summary-row td[style*="background-color: #FF0000"] {
                            color: #fff !important;
                            font-weight: 600;
                        }
                        
                        /* Links should remain visible */
                        .device-summary-row a {
                            color: #007bff;
                            text-decoration: underline;
                        }
                        
                        
                        .trips-detail-row { display: none; }
                        
                        /* Disable all hover effects on main table rows */
                        #trip-summary-table tbody tr:hover {
                            background-color: inherit !important;
                        }
                        
                        /* Disable hover on cells, but preserve inline background colors */
                        #trip-summary-table tbody tr:hover td:not([style*="background-color"]) {
                            background-color: inherit !important;
                        }
                        
                        /* Trip detail rows styling - no hover effects */
                        .ts-subtable tbody tr {
                            transition: none;
                        }
                        
                        /* Disable hover effects on nested trip detail rows */
                        .ts-subtable tbody tr:hover {
                            background-color: inherit !important;
                        }
                        
                        /* Disable hover on cells in nested table, but preserve inline background colors */
                        .ts-subtable tbody tr:hover td:not([style*="background-color"]) {
                            background-color: inherit !important;
                        }
                        
                        /* Ensure colored cells in trip rows have good contrast */
                        .ts-subtable tbody tr td[style*="background-color: #00FF00"],
                        .ts-subtable tbody tr td[style*="background-color: #FFFF00"] {
                            color: #000 !important;
                            font-weight: 600;
                        }
                        
                        .ts-subtable tbody tr td[style*="background-color: #FF0000"],
                        .ts-subtable tbody tr td[style*="background-color: #0000FF"] {
                            color: #fff !important;
                            font-weight: 600;
                        }
                        
                        /* Links in trip rows */
                        .ts-subtable tbody tr a {
                            color: #000;
                        }
                        
                        
                        .total-summary-row { background-color: #e8f4f8 !important; font-weight: bold; }
                        .loading-spinner { display: inline-block; width: 14px; height: 14px; border: 2px solid #f3f3f3; border-top: 2px solid #3498db; border-radius: 50%; animation: spin 1s linear infinite; }
                        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                        
                        /* Empty State Styling */
                        .trip-report-empty-state {
                            text-align: center;
                            padding: 60px 20px;
                            background-color: #f9f9f9;
                            border: 1px solid #ddd;
                            border-radius: 4px;
                            margin: 20px 0;
                        }
                        
                        .trip-report-empty-state i {
                            font-size: 64px;
                            color: #ccc;
                            margin-bottom: 20px;
                            display: block;
                        }
                        
                        .trip-report-empty-state h4 {
                            color: #666;
                            margin-bottom: 10px;
                            font-weight: 500;
                        }
                        
                        .trip-report-empty-state p {
                            color: #999;
                            font-size: 14px;
                        }
                    </style>

                    <table class="table table-bordered ts-table" id="trip-summary-table">
                            <thead>
                            <tr class="info">
                                <th style="width:30px;"></th>
                                <th>{{ trans('front.company') }}</th>
                                <th>{{ trans('front.branch') }}</th>
                                <th>{{ trans('front.group') }}</th>
                                <th>{{ trans('front.object') }}</th>
                                <th>{{ trans('validation.attributes.vehicle_brand') }}</th>
                                <th>{{ trans('validation.attributes.vehicle_model') }}</th>
                                <th>{{ trans('front.driver') }}</th>
                                <th>IMEI</th>
                                <th>{{ trans('front.distance') }}</th>
                                <th>{{ trans('front.running') }}</th>
                                <th>{{ trans('front.idle') }}</th>
                                <th>{{ trans('front.stop') }}</th>
                                <th>{{ trans('front.inactive') }}</th>
                                <th>{{ trans('front.work') }}</th>
                                <th>{{ trans('front.working_days') }}</th>
                                <th class="text-center">{{ trans('front.running_vs_stop') }}</th>
                                <th>{{ trans('front.first_ignition_on_time') }}</th>
                                <th>{{ trans('front.first_ignition_on_location') }}</th>
                                <th>{{ trans('front.last_ignition_off_time') }}</th>
                                <th>{{ trans('front.last_ignition_off_location') }}</th>
                                <th>{{ trans('front.speed') }} AVG</th>
                                <th>{{ trans('front.speed') }} MAX</th>
                                <th>{{ trans('front.over_speed') }}</th>
                                <th>{{ trans('front.alerts') }}</th>
                                <th>{{ trans('front.no_of_trip') }}</th>
                                <th>{{ trans('front.playback') }}</th>
                            </tr>
                            </thead>

                            <tbody>
                            {{-- Total Summary Row: Shows Distance and Time totals --}}
                            <tr class="total-summary-row">
                                <td style="text-align: center;">-</td>
                                <td colspan="8" style="text-align: right; font-weight: bold;">{{ trans('front.total') }}:</td>
                                <td class="text-right" style="font-weight: bold;">
                                    @php
                                        // Format total distance
                                        $formattedDistance = number_format($totalDistance, 2) . ' Km';
                                    @endphp
                                    {{ $formattedDistance }}
                                </td>
                                @php
                                    // Get time totals from report
                                    $timeTotals = $report->getTimeTotals();
                                @endphp
                                <td class="text-right" style="font-weight: bold;">{{ $timeTotals['running'] ?? '0' . trans('front.second_short') }}</td>
                                <td class="text-right" style="font-weight: bold;">{{ $timeTotals['idle'] ?? '0' . trans('front.second_short') }}</td>
                                <td class="text-right" style="font-weight: bold;">{{ $timeTotals['stop'] ?? '0' . trans('front.second_short') }}</td>
                                <td class="text-right" style="font-weight: bold;">{{ $timeTotals['inactive'] ?? '0' . trans('front.second_short') }}</td>
                                <td class="text-right" style="font-weight: bold;">{{ $timeTotals['work'] ?? '0' . trans('front.second_short') }}</td>
                                <td class="text-right" style="font-weight: bold;">{{ $timeTotals['working_days'] ?? '0' }}</td>
                                <td colspan="11"></td>
                            </tr>

                            {{-- Device Summary Rows: One row per device showing summary of all trips --}}
                            @foreach ($allRows as $rowIndex => $row)
                                @php
                                    // Numbers with safe defaults
                                    $runPct  = (float) data_get($row, 'running_vs_stop.running_percent', 0);
                                    $stopPct = (float) data_get($row, 'running_vs_stop.stop_percent', 0);
                                    $runPct  = max(0, min(100, $runPct));
                                    $stopPct = max(0, min(100, $stopPct));

                                    // Simple value getter that never returns arrays
                                    $s = function($v) {
                                        if (is_array($v)) return '-';
                                        if (empty($v) || trim($v) === '') return '';
                                        return $v ?? '-';
                                    };
                                    
                                    // Check if this row has trips to expand (based on no_of_trip count)
                                    $noOfTrips = (int) ($row['no_of_trip'] ?? 0);
                                    $hasTrips = $noOfTrips > 0;
                                    $rowId = 'device-row-' . $rowIndex;
                                    $tripsRowId = 'trips-row-' . $rowIndex;
                                    $deviceId = (int) ($row['device_id'] ?? 0);
                                @endphp

                                {{-- Device Summary Row (Normal Background - Changes to Orange when clicked) --}}
                                <tr class="device-summary-row {{ !$hasTrips ? 'no-trips' : '' }}" 
                                    style="background-color: #ffffff; {{ $hasTrips ? 'cursor: pointer;' : 'cursor: default;' }}" 
                                    data-device-row="{{ $rowId }}" 
                                    data-target="{{ $tripsRowId }}"
                                    data-device-id="{{ $deviceId }}"
                                    data-no-of-trips="{{ $noOfTrips }}">
                                    <td class="expand-trips">
                                        <i class="fa fa-chevron-right expand-icon {{ !$hasTrips ? 'disabled' : '' }}" aria-hidden="true"></i>
                                    </td>
                                    <td>{{ $s($row['company'] ?? null) }}</td>
                                    <td>{{ $s($row['branch'] ?? null) }}</td>
                                    <td>{{ $s($row['department'] ?? null) }}</td>
                                    <td>{{ $s($row['object'] ?? null) }}</td>
                                    <td>{{ $s($row['vehicle_brand'] ?? null) }}</td>
                                    <td>{{ $s($row['vehicle_model'] ?? null) }}</td>
                                    <td>{{ $s($row['driver'] ?? null) }}</td>
                                    <td>{{ $s($row['imei_no'] ?? null) }}</td>
                                    <td class="text-right">{{ $s($row['distance'] ?? null) }}</td>
                                    @php
                                        // Get status values
                                        $runningValue = $s($row['running'] ?? null);
                                        $idleValue = $s($row['idle'] ?? null);
                                        $stopValue = $s($row['stop'] ?? null);
                                        $inactiveValue = $s($row['inactive'] ?? null);
                                        
                                        // Always show colors regardless of value
                                        $runningColor = '#00FF00'; // Green for Moving
                                        $idleColor = '#FFFF00'; // Yellow for Idle
                                        $stopColor = '#FF0000'; // Red for Stop
                                        $inactiveColor = '#0000FF'; // Blue for Inactive (or Gray if device inactive)
                                    @endphp
                                    <td style="background-color: {{ $runningColor }};">{{ $runningValue }}</td>
                                    <td style="background-color: {{ $idleColor }};">{{ $idleValue }}</td>
                                    <td style="background-color: {{ $stopColor }};">{{ $stopValue }}</td>
                                    <td style="background-color: {{ $inactiveColor }};">{{ $inactiveValue }}</td>
                                    <td>{{ $s($row['work'] ?? null) }}</td>
                                    <td class="text-center">{{ $s($row['working_days'] ?? null) }}</td>

                                    <td class="text-center" style="vertical-align:middle;">
                                        @if(is_array($row['running_vs_stop'] ?? null))
                                            <div class="ts-prog" title="Run {{ $runPct }}% / Stop {{ $stopPct }}%">
                                                <span class="run"  style="width: {{ $runPct }}%"></span>
                                                <span class="stop" style="width: {{ $stopPct }}%"></span>
                                            </div>
                                            <div class="ts-meta">
                                                {{ number_format($runPct,1) }}% / {{ number_format($stopPct,1) }}%
                                            </div>
                                        @else
                                            -
                                        @endif
                                    </td>

                                    <td>{{ $s($row['first_ignition_on_time'] ?? null) }}</td>
                                    <td>{!! $row['first_ignition_on_location'] ?? '-' !!}</td>
                                    <td>{{ $s($row['last_ignition_off_time'] ?? null) }}</td>
                                    <td>{!! $row['last_ignition_off_location'] ?? '-' !!}</td>

                                    <td class="text-right">
                                        @php
                                            $avg = $row['speed_avg'] ?? null;
                                        @endphp
                                        {{ is_numeric($avg) ? number_format($avg) : $s($avg) }}
                                    </td>
                                    <td class="text-right">
                                        @php
                                            $max = $row['speed_max'] ?? null;
                                        @endphp
                                        {{ is_numeric($max) ? number_format($max) : $s($max) }}
                                    </td>

                                    <td class="text-center">{{ (int) ($row['over_speed'] ?? 0) }}</td>
                                    <td class="text-center">{{ (int) ($row['alerts'] ?? 0) }}</td>
                                    <td class="text-center">{{ (int) ($row['no_of_trip'] ?? 0) }}</td>
                                    <td>
                                        @php
                                            $pb = $row['playback'] ?? null;
                                        @endphp
                                        @if(is_string($pb) && strlen($pb))
                                            <a href="{{ $pb }}" target="_blank">{{ trans('front.open') }}</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>

                                {{-- Nested trips (collapsible) - Empty container, will be filled via AJAX --}}
                                @if($hasTrips)
                                    <tr id="{{ $tripsRowId }}" class="trips-detail-row" style="display: none;">
                                        <td colspan="26" style="padding:0; background-color: #fafafa;">
                                            <div class="trips-loading" style="text-align: center; padding: 20px;">
                                                <div class="loading-spinner"></div>
                                                <span style="margin-left: 10px;">{{ trans('front.loading') }}...</span>
                                            </div>
                                            <div class="trips-content" style="display: none;">
                                                <table class="table table-bordered table-striped ts-subtable" style="margin:0;">
                                                    <thead>
                                                        <tr class="warning">
                                                            <th>{{ trans('front.start_time') }}</th>
                                                            <th>{{ trans('front.start_location') }}</th>
                                                            <th>{{ trans('front.start_odometer') }}</th>
                                                            <th>{{ trans('front.start_coordinate') }}</th>
                                                            <th>{{ trans('front.end_time') }}</th>
                                                            <th>{{ trans('front.end_location') }}</th>
                                                            <th>{{ trans('front.end_odometer') }}</th>
                                                            <th>{{ trans('front.end_coordinate') }}</th>
                                                            <th>{{ trans('front.driver') }}</th>
                                                            <th class="text-right">{{ trans('front.distance') }}</th>
                                                            <th class="text-right">{{ trans('front.total_distance') }}</th>
                                                            <th class="text-center">{{ trans('front.running_vs_stop') }}</th>
                                                            <th>{{ trans('front.running') }}</th>
                                                            <th>{{ trans('front.idle') }}</th>
                                                            <th>{{ trans('front.stop') }}</th>
                                                            <th>{{ trans('front.inactive') }}</th>
                                                            <th>{{ trans('front.work') }}</th>
                                                            <th>{{ trans('front.speed') }} AVG</th>
                                                            <th>{{ trans('front.speed') }} MAX</th>
                                                            <th>{{ trans('front.over_speed') }}</th>
                                                            <th>{{ trans('front.alerts') }}</th>
                                                            <th>{{ trans('front.show_path') }}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="trips-tbody">
                                                        {{-- Trips will be inserted here via AJAX --}}
                                                    </tbody>
                                                </table>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- Empty State --}}
        <div class="panel panel-default">
            <div class="panel-body">
                <div class="trip-report-empty-state">
                    <i class="fa fa-table" aria-hidden="true"></i>
                    <h4>{{ trans('front.no_data_found') }}</h4>
                    <p>{{ trans('front.no_trip_data_available') ?: 'No trip data available for the selected period.' }}</p>
                </div>
            </div>
        </div>
    @endif

    {{-- JavaScript for expand/collapse functionality with AJAX --}}
    <script>
        (function() {
            // Store report date range for AJAX requests
            var reportDateFrom = '{{ $report->hasDateFrom() ? $report->getDateFrom() : "" }}';
            var reportDateTo = '{{ $report->hasDateTo() ? $report->getDateTo() : "" }}';
            var ajaxUrl = '{{ route("reports.device_trips") }}';
            var csrfToken = '{{ csrf_token() }}';

            function initExpandCollapse() {
                var table = document.getElementById('trip-summary-table');
                if (!table) {
                    console.error('Trip summary table not found');
                    return;
                }
                
                // Add click event listener using event delegation
                table.addEventListener('click', function(e) {
                    var deviceRow = e.target.closest('tr.device-summary-row');
                    
                    if (!deviceRow) return;
                    
                    // Don't trigger if clicking on links
                    if (e.target.tagName === 'A') return;
                    
                    e.preventDefault();
                    e.stopPropagation();
                    
                    var targetId = deviceRow.getAttribute('data-target');
                    var deviceId = deviceRow.getAttribute('data-device-id');
                    var noOfTrips = parseInt(deviceRow.getAttribute('data-no-of-trips') || 0);
                    
                    var icon = deviceRow.querySelector('i.expand-icon');
                    if (!icon) {
                        console.error('Expand icon not found');
                        return;
                    }
                    
                    // Check if icon is disabled (no trips) or if there are no trips
                    if (icon.classList.contains('disabled') || noOfTrips === 0) {
                        return; // Don't do anything if there are no trips
                    }
                    
                    if (!targetId) {
                        console.error('No target ID found for row:', deviceRow);
                        return;
                    }
                    
                    var tripsRow = document.getElementById(targetId);
                    if (!tripsRow) {
                        console.error('Trips row not found:', targetId);
                        return;
                    }
                    
                    var isExpanded = deviceRow.classList.contains('expanded');
                    
                    if (!isExpanded) {
                        // Expand - load trips via AJAX
                        expandRow(deviceRow, tripsRow, icon, deviceId);
                    } else {
                        // Collapse - hide trips
                        collapseRow(deviceRow, tripsRow, icon);
                    }
                });
            }

            function expandRow(deviceRow, tripsRow, icon, deviceId) {
                // Show loading state
                var loadingDiv = tripsRow.querySelector('.trips-loading');
                var contentDiv = tripsRow.querySelector('.trips-content');
                var tbody = tripsRow.querySelector('.trips-tbody');
                
                if (loadingDiv) loadingDiv.style.display = 'block';
                if (contentDiv) contentDiv.style.display = 'none';
                
                // Change row appearance
                tripsRow.style.display = 'table-row';
                deviceRow.classList.add('expanded');
                deviceRow.style.backgroundColor = '#ffa500';
                deviceRow.style.fontWeight = 'bold';
                icon.classList.add('expanded');
                
                // Check if trips are already loaded
                if (deviceRow.getAttribute('data-trips-loaded') === 'true') {
                    // Already loaded, just show
                    if (loadingDiv) loadingDiv.style.display = 'none';
                    if (contentDiv) contentDiv.style.display = 'block';
                    return;
                }
                
                // Make AJAX request
                var xhr = new XMLHttpRequest();
                xhr.open('POST', ajaxUrl, true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
                
                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            var response = JSON.parse(xhr.responseText);
                            
                            // Debug logging
                            console.log('Trip details API response:', response);
                            console.log('Response status:', response.status);
                            console.log('Response trips:', response.trips);
                            console.log('Is trips array?', Array.isArray(response.trips));
                            
                            if (response.status === 1 && response.trips && Array.isArray(response.trips)) {
                                // Render trips (handles empty array internally)
                                renderTrips(tbody, response.trips, deviceId);
                                
                                // Always hide loading and show content after rendering
                                if (loadingDiv) loadingDiv.style.display = 'none';
                                if (contentDiv) {
                                    contentDiv.style.display = 'block';
                                    console.log('Content div shown, trips count:', response.trips.length);
                                }
                                
                                // Mark as loaded
                                deviceRow.setAttribute('data-trips-loaded', 'true');
                            } else {
                                // No trips found or invalid response format
                                console.warn('Invalid response format or no trips:', {
                                    status: response.status,
                                    hasTrips: !!response.trips,
                                    tripsIsArray: Array.isArray(response.trips),
                                    message: response.message || 'Unknown error'
                                });
                                 if (tbody) {
                                     var message = response.message || '{{ trans("front.no_data_found") }}';
                                     tbody.innerHTML = '<tr><td colspan="22" style="text-align: center; padding: 20px;">' + message + '</td></tr>';
                                }
                                // Always hide loading and show content
                                if (loadingDiv) loadingDiv.style.display = 'none';
                                if (contentDiv) {
                                    contentDiv.style.display = 'block';
                                    console.log('Content div shown (no trips)');
                                }
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                            console.error('Response text:', xhr.responseText);
                             if (tbody) {
                                 tbody.innerHTML = '<tr><td colspan="22" style="text-align: center; padding: 20px; color: red;">{{ trans("front.error_loading_data") }}</td></tr>';
                            }
                            if (loadingDiv) loadingDiv.style.display = 'none';
                            if (contentDiv) contentDiv.style.display = 'block';
                        }
                    } else {
                        console.error('AJAX request failed:', xhr.status);
                        console.error('Response text:', xhr.responseText);
                         if (tbody) {
                             tbody.innerHTML = '<tr><td colspan="22" style="text-align: center; padding: 20px; color: red;">{{ trans("front.error_loading_data") }}</td></tr>';
                        }
                        if (loadingDiv) loadingDiv.style.display = 'none';
                        if (contentDiv) contentDiv.style.display = 'block';
                    }
                };
                
                xhr.onerror = function() {
                    console.error('AJAX request error');
                     if (tbody) {
                         tbody.innerHTML = '<tr><td colspan="22" style="text-align: center; padding: 20px; color: red;">{{ trans("front.error_loading_data") }}</td></tr>';
                    }
                    if (loadingDiv) loadingDiv.style.display = 'none';
                    if (contentDiv) contentDiv.style.display = 'block';
                };
                
                // Prepare request data
                var params = 'device_id=' + encodeURIComponent(deviceId);
                if (reportDateFrom) {
                    params += '&date_from=' + encodeURIComponent(reportDateFrom);
                }
                if (reportDateTo) {
                    params += '&date_to=' + encodeURIComponent(reportDateTo);
                }
                
                xhr.send(params);
            }

            function collapseRow(deviceRow, tripsRow, icon) {
                // Hide trips
                tripsRow.style.display = 'none';
                deviceRow.classList.remove('expanded');
                deviceRow.style.backgroundColor = '#ffffff';
                deviceRow.style.fontWeight = 'normal';
                icon.classList.remove('expanded');
            }

            function renderTrips(tbody, trips, deviceId) {
                if (!tbody) {
                    console.error('renderTrips: tbody is null');
                    return;
                }
                
                // Handle empty trips array
                if (!trips || !Array.isArray(trips) || trips.length === 0) {
                    console.warn('renderTrips: Empty or invalid trips array');
                    tbody.innerHTML = '<tr><td colspan="22" style="text-align: center; padding: 20px;">{{ trans("front.no_data_found") }}</td></tr>';
                    return;
                }
                
                var html = '';
                
                for (var i = 0; i < trips.length; i++) {
                    var t = trips[i];
                    var isLast = (i === trips.length - 1);
                    
                    // Calculate running vs stop percentages
                    var tRun = 0;
                    var tStop = 0;
                    if (t.running_vs_stop && typeof t.running_vs_stop === 'object') {
                        tRun = Math.max(0, Math.min(100, parseFloat(t.running_vs_stop.running_percent || 0)));
                        tStop = Math.max(0, Math.min(100, parseFloat(t.running_vs_stop.stop_percent || 0)));
                    }
                    
                    var sav = t.speed_avg || 0;
                    var smax = t.speed_max || 0;
                    var sp = t.show_path || '';
                    
                    // Helper function to safely get value
                    var s = function(v) {
                        if (v === null || v === undefined || v === '') return '-';
                        if (typeof v === 'object') return '-';
                        return v;
                    };
                    
                    html += '<tr>';
                    html += '<td>' + s(t.start_time) + '</td>';
                    html += '<td>' + (t.start_location || '-') + '</td>';
                    html += '<td>' + s(t.start_odometer) + '</td>';
                    html += '<td>' + s(t.start_coordinate) + '</td>';
                    html += '<td>' + s(t.end_time) + '</td>';
                    html += '<td>' + (t.end_location || '-') + '</td>';
                    html += '<td>' + s(t.end_odometer) + '</td>';
                    html += '<td>' + s(t.end_coordinate) + '</td>';
                    html += '<td>' + s(t.driver) + '</td>';
                    html += '<td class="text-right">' + s(t.distance) + '</td>';
                    html += '<td class="text-right">';
                    // Show cumulative distance for every row (total_distance is already cumulative from backend)
                    if (t.total_distance) {
                        html += '<strong>' + s(t.total_distance) + '</strong>';
                    } else {
                        html += '-';
                    }
                    html += '</td>';
                    html += '<td class="text-center">';
                    if (t.running_vs_stop && typeof t.running_vs_stop === 'object') {
                        html += '<div class="ts-prog" title="Run ' + tRun.toFixed(1) + '% / Stop ' + tStop.toFixed(1) + '%">';
                        html += '<span class="run" style="width:' + tRun + '%"></span>';
                        html += '<span class="stop" style="width:' + tStop + '%"></span>';
                        html += '</div>';
                    } else {
                        html += '-';
                    }
                    html += '</td>';
                    
                    // Get status colors for trip columns - always show colors regardless of value
                    var runningColor = (t.running_color && t.running_color !== 'transparent' && t.running_color !== '') ? t.running_color : '#00FF00'; // Green for Moving
                    var idleColor = (t.idle_color && t.idle_color !== 'transparent' && t.idle_color !== '') ? t.idle_color : '#FFFF00'; // Yellow for Idle
                    var stopColor = (t.stop_color && t.stop_color !== 'transparent' && t.stop_color !== '') ? t.stop_color : '#FF0000'; // Red for Stop
                    var inactiveColor = (t.inactive_color && t.inactive_color !== 'transparent' && t.inactive_color !== '') ? t.inactive_color : '#0000FF'; // Blue for Inactive
                    
                    // Column order: Running, Idle, Stop, Inactive, Work (matching summary table)
                    html += '<td style="background-color: ' + runningColor + ';">' + s(t.running) + '</td>';
                    html += '<td style="background-color: ' + idleColor + ';">' + s(t.idle) + '</td>';
                    html += '<td style="background-color: ' + stopColor + ';">' + s(t.stop) + '</td>';
                    html += '<td style="background-color: ' + inactiveColor + ';">' + s(t.inactive) + '</td>';
                    html += '<td>' + s(t.work) + '</td>';
                    html += '<td class="text-right">' + (typeof sav === 'number' ? sav.toLocaleString() : s(sav)) + '</td>';
                    html += '<td class="text-right">' + (typeof smax === 'number' ? smax.toLocaleString() : s(smax)) + '</td>';
                    html += '<td class="text-center">' + (parseInt(t.over_speed || 0)) + '</td>';
                    html += '<td class="text-center">' + (parseInt(t.alerts || 0)) + '</td>';
                    html += '<td class="text-center">';
                    // Check if we have show_path URL (trip history URL)
                    if (sp && typeof sp === 'string' && sp.length > 0) {
                        html += '<a href="' + sp + '" target="_blank" ' +
                            'title="{{ trans("front.show_path") }}" ' +
                            'style="color: #337ab7; font-size: 16px; text-decoration: none; cursor: pointer;" ' +
                            'onmouseover="this.style.color=\'#23527c\'" ' +
                            'onmouseout="this.style.color=\'#337ab7\'">' +
                            '<i class="fa fa-map-marker"></i>' +
                            '</a>';
                    } else {
                        html += '-';
                    }
                    html += '</td>';
                    html += '</tr>';
                }
                
                tbody.innerHTML = html;
            }
            
            // Trip History Modal Functions
            var tripHistoryMap = null;
            var tripHistoryMarkers = [];
            var tripHistoryPolyline = null;

            function openTripHistoryModal(linkElement) {
                var deviceId = linkElement.getAttribute('data-device-id');
                var startTime = linkElement.getAttribute('data-start-time');
                var endTime = linkElement.getAttribute('data-end-time');
                var tripDataStr = linkElement.getAttribute('data-trip-data');
                
                if (!deviceId || !startTime || !endTime) {
                    alert('{{ trans("front.error_loading_data") }}');
                    return false;
                }
                
                var tripData = {};
                try {
                    tripData = JSON.parse(tripDataStr.replace(/&#39;/g, "'"));
                } catch (e) {
                    console.error('Error parsing trip data:', e);
                }
                
                // Show modal on the same page (no navigation) - opens as overlay on current page
                $('#trip-history-modal').modal({
                    backdrop: true,
                    keyboard: true,
                    show: true
                });
                
                // Update modal title and summary
                $('#trip-history-title').text('{{ trans("front.trip_history") }}');
                updateTripSummary(tripData);
                
                // Show loading state
                $('#trip-history-map-container').html('<div style="text-align: center; padding: 50px;"><div class="loading-spinner"></div><p>{{ trans("front.loading") }}...</p></div>');
                
                // Fetch trip history data
                fetchTripHistoryData(deviceId, startTime, endTime);
                
                return false;
            }

            function updateTripSummary(tripData) {
                var summaryHtml = '<div class="row">';
                summaryHtml += '<div class="col-md-6"><strong>{{ trans("front.start_time") }}:</strong> ' + (tripData.start_time || '-') + '</div>';
                summaryHtml += '<div class="col-md-6"><strong>{{ trans("front.end_time") }}:</strong> ' + (tripData.end_time || '-') + '</div>';
                summaryHtml += '</div><div class="row" style="margin-top: 10px;">';
                summaryHtml += '<div class="col-md-6"><strong>{{ trans("front.start_location") }}:</strong> ' + (tripData.start_location || '-') + '</div>';
                summaryHtml += '<div class="col-md-6"><strong>{{ trans("front.end_location") }}:</strong> ' + (tripData.end_location || '-') + '</div>';
                summaryHtml += '</div><div class="row" style="margin-top: 10px;">';
                summaryHtml += '<div class="col-md-3"><strong>{{ trans("front.distance") }}:</strong> ' + (tripData.distance || '-') + '</div>';
                summaryHtml += '<div class="col-md-3"><strong>{{ trans("front.running") }}:</strong> ' + (tripData.duration || '-') + '</div>';
                summaryHtml += '<div class="col-md-3"><strong>{{ trans("front.speed") }} AVG:</strong> ' + (tripData.speed_avg || '-') + '</div>';
                summaryHtml += '<div class="col-md-3"><strong>{{ trans("front.speed") }} MAX:</strong> ' + (tripData.speed_max || '-') + '</div>';
                summaryHtml += '</div>';
                
                $('#trip-history-summary').html(summaryHtml);
            }

            function fetchTripHistoryData(deviceId, startTime, endTime) {
                var xhr = new XMLHttpRequest();
                xhr.open('POST', '{{ route("reports.trip_history") }}', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
                
                xhr.onload = function() {
                    if (xhr.status === 200) {
                        try {
                            var response = JSON.parse(xhr.responseText);
                            
                            if (response.status === 1 && response.positions && Array.isArray(response.positions)) {
                                // Update summary with metadata if available
                                if (response.trip_metadata) {
                                    updateTripSummary(response.trip_metadata);
                                }
                                
                                // Initialize map and render route
                                initTripHistoryMap(response.positions, response.trip_metadata);
                            } else {
                                $('#trip-history-map-container').html('<div style="text-align: center; padding: 50px; color: red;">{{ trans("front.no_data_found") }}</div>');
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                            $('#trip-history-map-container').html('<div style="text-align: center; padding: 50px; color: red;">{{ trans("front.error_loading_data") }}</div>');
                        }
                    } else {
                        $('#trip-history-map-container').html('<div style="text-align: center; padding: 50px; color: red;">{{ trans("front.error_loading_data") }}</div>');
                    }
                };
                
                xhr.onerror = function() {
                    $('#trip-history-map-container').html('<div style="text-align: center; padding: 50px; color: red;">{{ trans("front.error_loading_data") }}</div>');
                };
                
                var params = 'device_id=' + encodeURIComponent(deviceId) +
                    '&start_time=' + encodeURIComponent(startTime) +
                    '&end_time=' + encodeURIComponent(endTime);
                
                xhr.send(params);
            }

            function initTripHistoryMap(positions, tripMetadata) {
                // Clear existing map if any
                if (tripHistoryMap) {
                    tripHistoryMap.remove();
                    tripHistoryMap = null;
                }
                
                // Clear markers and polyline
                tripHistoryMarkers = [];
                tripHistoryPolyline = null;
                
                if (!positions || positions.length === 0) {
                    $('#trip-history-map-container').html('<div style="text-align: center; padding: 50px;">{{ trans("front.no_data_found") }}</div>');
                    return;
                }
                
                // Create map container
                var mapContainerId = 'trip-history-map-' + Date.now();
                $('#trip-history-map-container').html('<div id="' + mapContainerId + '" style="width: 100%; height: 500px;"></div>');
                
                // Initialize Leaflet map
                tripHistoryMap = L.map(mapContainerId, {
                    zoomControl: true,
                    attributionControl: true
                });
                
                // Use MapTiles system to add current map provider
                if (typeof app !== 'undefined' && app.maps) {
                    app.maps.init(tripHistoryMap);
                } else {
                    // Fallback to OpenStreetMap if app.maps is not available
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 18,
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                    }).addTo(tripHistoryMap);
                }
                
                // Create polyline from positions
                var latlngs = [];
                for (var i = 0; i < positions.length; i++) {
                    if (positions[i].lat && positions[i].lng) {
                        latlngs.push([positions[i].lat, positions[i].lng]);
                    }
                }
                
                if (latlngs.length > 0) {
                    // Create polyline
                    tripHistoryPolyline = L.polyline(latlngs, {
                        color: '#3388ff',
                        weight: 4,
                        opacity: 0.8
                    }).addTo(tripHistoryMap);
                    
                    // Add start marker (green)
                    var startLatLng = null;
                    if (tripMetadata && tripMetadata.start_lat && tripMetadata.start_lng) {
                        startLatLng = [tripMetadata.start_lat, tripMetadata.start_lng];
                    } else if (latlngs.length > 0) {
                        startLatLng = latlngs[0];
                    }
                    
                    if (startLatLng) {
                        var startMarker = L.marker(startLatLng, {
                            icon: L.divIcon({
                                className: 'trip-start-marker',
                                html: '<div style="background-color: #00FF00; width: 20px; height: 20px; border-radius: 50%; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.3);"></div>',
                                iconSize: [20, 20],
                                iconAnchor: [10, 10]
                            })
                        }).addTo(tripHistoryMap);
                        
                        var startPopup = '<strong>{{ trans("front.start_location") }}</strong>';
                        if (tripMetadata && tripMetadata.start_location) {
                            startPopup += '<br>' + tripMetadata.start_location;
                        }
                        if (tripMetadata && tripMetadata.start_time) {
                            startPopup += '<br><small>' + tripMetadata.start_time + '</small>';
                        }
                        startMarker.bindPopup(startPopup);
                        tripHistoryMarkers.push(startMarker);
                    }
                    
                    // Add end marker (red)
                    var endLatLng = null;
                    if (tripMetadata && tripMetadata.end_lat && tripMetadata.end_lng) {
                        endLatLng = [tripMetadata.end_lat, tripMetadata.end_lng];
                    } else if (latlngs.length > 0) {
                        endLatLng = latlngs[latlngs.length - 1];
                    }
                    
                    if (endLatLng) {
                        var endMarker = L.marker(endLatLng, {
                            icon: L.divIcon({
                                className: 'trip-end-marker',
                                html: '<div style="background-color: #FF0000; width: 20px; height: 20px; border-radius: 50%; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.3);"></div>',
                                iconSize: [20, 20],
                                iconAnchor: [10, 10]
                            })
                        }).addTo(tripHistoryMap);
                        
                        var endPopup = '<strong>{{ trans("front.end_location") }}</strong>';
                        if (tripMetadata && tripMetadata.end_location) {
                            endPopup += '<br>' + tripMetadata.end_location;
                        }
                        if (tripMetadata && tripMetadata.end_time) {
                            endPopup += '<br><small>' + tripMetadata.end_time + '</small>';
                        }
                        endMarker.bindPopup(endPopup);
                        tripHistoryMarkers.push(endMarker);
                    }
                    
                    // Fit map to show entire route
                    tripHistoryMap.fitBounds(tripHistoryPolyline.getBounds(), {
                        padding: [50, 50]
                    });
                } else {
                    $('#trip-history-map-container').html('<div style="text-align: center; padding: 50px;">{{ trans("front.no_data_found") }}</div>');
                }
            }
            
            // Clean up map when modal is closed
            $('#trip-history-modal').on('hidden.bs.modal', function() {
                if (tripHistoryMap) {
                    tripHistoryMap.remove();
                    tripHistoryMap = null;
                }
                tripHistoryMarkers = [];
                tripHistoryPolyline = null;
            });
            
            // Initialize when DOM is ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initExpandCollapse);
            } else {
                setTimeout(initExpandCollapse, 300);
            }
        })();
    </script>

    {{-- Trip History Modal --}}
    <div class="modal fade" id="trip-history-modal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="trip-history-title">{{ trans('front.trip_history') }}</h4>
                </div>
                <div class="modal-body">
                    <div id="trip-history-summary" style="margin-bottom: 15px; padding: 15px; background-color: #f5f5f5; border-radius: 4px;">
                        {{-- Trip summary will be populated here --}}
                    </div>
                    <div id="trip-history-map-container" style="width: 100%; height: 500px;">
                        {{-- Map will be rendered here --}}
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ trans('global.close') }}</button>
                </div>
            </div>
        </div>
    </div>
@endsection
