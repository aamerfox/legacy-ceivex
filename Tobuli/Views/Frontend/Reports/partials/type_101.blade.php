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
                        .ts-prog .run  { background:#3cba54; }  /* green */
                        .ts-prog .stop { background:#db3236; }  /* red   */
                        .ts-meta { font-size:12px; color:#666; }
                        .ts-subtable { background:#fafafa; }
                        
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
                    </style>

                    <table class="table table-bordered ts-table" id="trip-summary-table">
                            <thead>
                            <tr class="info">
                                <th style="width:30px;"></th>
                                <th>{{ trans('front.company') }}</th>
                                <th>{{ trans('front.branch') }}</th>
                                <th>{{ trans('front.department') }}</th>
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
                                <th>{{ trans('front.cost_based_on') }} ({{ trans('front.distance') }})</th>
                                <th>{{ trans('front.cost_based_on') }} ({{ trans('front.duration') }})</th>
                                <th>{{ trans('front.over_speed') }}</th>
                                <th>{{ trans('front.alerts') }}</th>
                                <th>{{ trans('front.no_of_trip') }}</th>
                                <th>{{ trans('front.playback') }}</th>
                            </tr>
                            </thead>

                            <tbody>
                            {{-- Total Summary Row: Shows only Distance summation --}}
                            <tr class="total-summary-row">
                                <td colspan="9" style="text-align: right; font-weight: bold;">{{ trans('front.total') }}:</td>
                                <td class="text-right" style="font-weight: bold;">
                                    @php
                                        // Format total distance
                                        $formattedDistance = number_format($totalDistance, 2) . ' Km';
                                    @endphp
                                    {{ $formattedDistance }}
                                </td>
                                <td colspan="20"></td>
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
                                <tr class="device-summary-row" 
                                    style="background-color: #ffffff; cursor: pointer;" 
                                    data-device-row="{{ $rowId }}" 
                                    data-target="{{ $tripsRowId }}"
                                    data-device-id="{{ $deviceId }}"
                                    data-no-of-trips="{{ $noOfTrips }}">
                                    <td class="expand-trips" style="cursor: pointer; text-align: center; vertical-align: middle;">
                                        @if($hasTrips)
                                            <i class="icon chevron-right expand-icon" style="font-size: 16px; color: #000;"></i>
                                        @else
                                            <span style="color: #666;">-</span>
                                        @endif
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
                                        // Get status colors for columns
                                        // Convert time strings to seconds for comparison
                                        if (!function_exists('timeToSeconds')) {
                                            function timeToSeconds($timeStr) {
                                                if (empty($timeStr) || $timeStr === '-' || $timeStr === '00:00:00') {
                                                    return 0;
                                                }
                                                // Parse formats like "98h 50s", "70h 9min 30s", "320h 19min 38s", "00:00:00"
                                                $seconds = 0;
                                                if (preg_match('/(\d+)h/', $timeStr, $matches)) {
                                                    $seconds += (int)$matches[1] * 3600;
                                                }
                                                if (preg_match('/(\d+)min/', $timeStr, $matches)) {
                                                    $seconds += (int)$matches[1] * 60;
                                                }
                                                if (preg_match('/(\d+)s/', $timeStr, $matches)) {
                                                    $seconds += (int)$matches[1];
                                                }
                                                // Also handle HH:MM:SS format
                                                if (preg_match('/(\d+):(\d+):(\d+)/', $timeStr, $matches)) {
                                                    $seconds = (int)$matches[1] * 3600 + (int)$matches[2] * 60 + (int)$matches[3];
                                                }
                                                return $seconds;
                                            }
                                        }
                                        
                                        $runningValue = $s($row['running'] ?? null);
                                        $idleValue = $s($row['idle'] ?? null);
                                        $stopValue = $s($row['stop'] ?? null);
                                        $inactiveValue = $s($row['inactive'] ?? null);
                                        
                                        // Determine colors based on actual time values (not just existence)
                                        $runningSeconds = timeToSeconds($runningValue);
                                        $idleSeconds = timeToSeconds($idleValue);
                                        $stopSeconds = timeToSeconds($stopValue);
                                        $inactiveSeconds = timeToSeconds($inactiveValue);
                                        
                                        // Apply colors only if time > 0
                                        $runningColor = ($runningSeconds > 0) ? '#00FF00' : 'transparent'; // Green for Moving
                                        $idleColor = ($idleSeconds > 0) ? '#FFFF00' : 'transparent'; // Yellow for Idle
                                        $stopColor = ($stopSeconds > 0) ? '#FF0000' : 'transparent'; // Red for Stop
                                        $inactiveColor = ($inactiveSeconds > 0) ? '#0000FF' : 'transparent'; // Blue for Inactive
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

                                    <td>{{ $s($row['cost_based_on_distance'] ?? 'NA') }}</td>
                                    <td>{{ $s($row['cost_based_on_duration'] ?? 'NA') }}</td>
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
                                        <td colspan="29" style="padding:0; background-color: #fafafa;">
                                            <div class="trips-loading" style="text-align: center; padding: 20px;">
                                                <div class="loading-spinner"></div>
                                                <span style="margin-left: 10px;">{{ trans('front.loading') }}...</span>
                                            </div>
                                            <div class="trips-content" style="display: none;">
                                                <table class="table table-bordered table-striped ts-subtable" style="margin:0;">
                                                    <thead>
                                                        <tr class="warning">
                                                            <th style="width:30px;"></th>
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
                                                            <th>{{ trans('front.work') }}</th>
                                                            <th>{{ trans('front.inactive') }}</th>
                                                            <th>{{ trans('front.stop') }}</th>
                                                            <th>{{ trans('front.speed') }} AVG</th>
                                                            <th>{{ trans('front.speed') }} MAX</th>
                                                            <th>{{ trans('front.cost_based_on') }} ({{ trans('front.distance') }})</th>
                                                            <th>{{ trans('front.cost_based_on') }} ({{ trans('front.duration') }})</th>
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
                    
                    if (!targetId) {
                        console.error('No target ID found for row:', deviceRow);
                        return;
                    }
                    
                    if (noOfTrips === 0) {
                        return; // No trips to show
                    }
                    
                    var tripsRow = document.getElementById(targetId);
                    if (!tripsRow) {
                        console.error('Trips row not found:', targetId);
                        return;
                    }
                    
                    var icon = deviceRow.querySelector('i.expand-icon');
                    if (!icon) {
                        console.error('Expand icon not found');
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
                icon.className = 'icon chevron-down expand-icon';
                icon.style.transform = 'rotate(90deg)';
                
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
                            
                            if (response.status === 1 && response.trips && Array.isArray(response.trips)) {
                                // Render trips
                                renderTrips(tbody, response.trips);
                                
                                // Hide loading, show content
                                if (loadingDiv) loadingDiv.style.display = 'none';
                                if (contentDiv) contentDiv.style.display = 'block';
                                
                                // Mark as loaded
                                deviceRow.setAttribute('data-trips-loaded', 'true');
                            } else {
                                // No trips found
                                if (tbody) {
                                    tbody.innerHTML = '<tr><td colspan="25" style="text-align: center; padding: 20px;">{{ trans("front.no_data_found") }}</td></tr>';
                                }
                                if (loadingDiv) loadingDiv.style.display = 'none';
                                if (contentDiv) contentDiv.style.display = 'block';
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                            if (tbody) {
                                tbody.innerHTML = '<tr><td colspan="25" style="text-align: center; padding: 20px; color: red;">{{ trans("front.error_loading_data") }}</td></tr>';
                            }
                            if (loadingDiv) loadingDiv.style.display = 'none';
                            if (contentDiv) contentDiv.style.display = 'block';
                        }
                    } else {
                        console.error('AJAX request failed:', xhr.status);
                        if (tbody) {
                            tbody.innerHTML = '<tr><td colspan="25" style="text-align: center; padding: 20px; color: red;">{{ trans("front.error_loading_data") }}</td></tr>';
                        }
                        if (loadingDiv) loadingDiv.style.display = 'none';
                        if (contentDiv) contentDiv.style.display = 'block';
                    }
                };
                
                xhr.onerror = function() {
                    console.error('AJAX request error');
                    if (tbody) {
                        tbody.innerHTML = '<tr><td colspan="25" style="text-align: center; padding: 20px; color: red;">{{ trans("front.error_loading_data") }}</td></tr>';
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
                icon.className = 'icon chevron-right expand-icon';
                icon.style.transform = 'rotate(0deg)';
            }

            function renderTrips(tbody, trips) {
                if (!tbody) return;
                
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
                    
                    var statusColor = t.status_color || '#808080';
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
                    html += '<td style="background-color: ' + statusColor + '; width:30px; border:1px solid #ddd;" title="Status"></td>';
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
                    if (isLast) {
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
                    
                    // Get status colors for trip columns
                    // Use colors from backend if available, otherwise calculate them
                    var runningColor = (t.running_color && t.running_color !== 'transparent' && t.running_color !== '') ? t.running_color : 'transparent';
                    var idleColor = (t.idle_color && t.idle_color !== 'transparent' && t.idle_color !== '') ? t.idle_color : 'transparent';
                    var stopColor = (t.stop_color && t.stop_color !== 'transparent' && t.stop_color !== '') ? t.stop_color : 'transparent';
                    var inactiveColor = (t.inactive_color && t.inactive_color !== 'transparent' && t.inactive_color !== '') ? t.inactive_color : 'transparent';
                    
                    // Helper function to convert time string to seconds (used if colors not provided)
                    function timeToSeconds(timeStr) {
                        if (!timeStr || timeStr === '-' || timeStr === '00:00:00') {
                            return 0;
                        }
                        var seconds = 0;
                        // Parse formats like "98h 50s", "70h 9min 30s", "320h 19min 38s"
                        var hourMatch = timeStr.match(/(\d+)h/);
                        if (hourMatch) {
                            seconds += parseInt(hourMatch[1]) * 3600;
                        }
                        var minMatch = timeStr.match(/(\d+)min/);
                        if (minMatch) {
                            seconds += parseInt(minMatch[1]) * 60;
                        }
                        var secMatch = timeStr.match(/(\d+)s/);
                        if (secMatch) {
                            seconds += parseInt(secMatch[1]);
                        }
                        // Also handle HH:MM:SS format
                        var timeMatch = timeStr.match(/(\d+):(\d+):(\d+)/);
                        if (timeMatch) {
                            seconds = parseInt(timeMatch[1]) * 3600 + parseInt(timeMatch[2]) * 60 + parseInt(timeMatch[3]);
                        }
                        return seconds;
                    }
                    
                    // If colors are not provided from backend, calculate them from values
                    if (!runningColor || runningColor === 'transparent') {
                        var runningValue = t.running || '00:00:00';
                        var runningSeconds = timeToSeconds(runningValue);
                        runningColor = (runningSeconds > 0) ? '#00FF00' : 'transparent'; // Green for Moving
                    }
                    
                    if (!idleColor || idleColor === 'transparent') {
                        var idleValue = t.idle || '00:00:00';
                        var idleSeconds = timeToSeconds(idleValue);
                        idleColor = (idleSeconds > 0) ? '#FFFF00' : 'transparent'; // Yellow for Idle
                    }
                    
                    if (!stopColor || stopColor === 'transparent') {
                        var stopValue = t.stop || '00:00:00';
                        var stopSeconds = timeToSeconds(stopValue);
                        stopColor = (stopSeconds > 0) ? '#FF0000' : 'transparent'; // Red for Stop
                    }
                    
                    if (!inactiveColor || inactiveColor === 'transparent') {
                        var inactiveValue = t.inactive || '00:00:00';
                        var inactiveSeconds = timeToSeconds(inactiveValue);
                        inactiveColor = (inactiveSeconds > 0) ? '#0000FF' : 'transparent'; // Blue for Inactive
                    }
                    
                    html += '<td style="background-color: ' + runningColor + ';">' + s(t.running) + '</td>';
                    html += '<td style="background-color: ' + idleColor + ';">' + s(t.idle) + '</td>';
                    html += '<td>' + s(t.work) + '</td>';
                    html += '<td style="background-color: ' + inactiveColor + ';">' + s(t.inactive) + '</td>';
                    html += '<td style="background-color: ' + stopColor + ';">' + s(t.stop) + '</td>';
                    html += '<td class="text-right">' + (typeof sav === 'number' ? sav.toLocaleString() : s(sav)) + '</td>';
                    html += '<td class="text-right">' + (typeof smax === 'number' ? smax.toLocaleString() : s(smax)) + '</td>';
                    html += '<td>' + s(t.cost_based_on_distance) + '</td>';
                    html += '<td>' + s(t.cost_based_on_duration) + '</td>';
                    html += '<td class="text-center">' + (parseInt(t.over_speed || 0)) + '</td>';
                    html += '<td class="text-center">' + (parseInt(t.alerts || 0)) + '</td>';
                    html += '<td>';
                    if (sp && typeof sp === 'string' && sp.length > 0) {
                        html += '<a href="' + sp + '" target="_blank" title="{{ trans("front.show_path") }}"><i class="fa fa-link" style="color:green;"></i></a>';
                    } else {
                        html += '-';
                    }
                    html += '</td>';
                    html += '</tr>';
                }
                
                tbody.innerHTML = html;
            }
            
            // Initialize when DOM is ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initExpandCollapse);
            } else {
                setTimeout(initExpandCollapse, 300);
            }
        })();
    </script>
@endsection
