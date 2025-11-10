@extends('Frontend.Reports.partials.layout')

@section('content')
    {{-- Collect all rows from all items into one array --}}
    @php
        $allRows = [];
        foreach ($report->getItems() as $item) {
            $itemRows = data_get($item, 'table.rows', []);
            if (!empty($itemRows)) {
                $allRows = array_merge($allRows, $itemRows);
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
                        .device-summary-row { cursor: pointer; transition: background-color 0.2s; }
                        .device-summary-row:hover { background-color: #ffe4b3 !important; }
                        .device-summary-row.expanded { background-color: #ffa500 !important; font-weight: bold; }
                        .trips-detail-row { display: none; }
                    </style>

                    <table class="table table-hover table-bordered ts-table" id="trip-summary-table">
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
                                    
                                    // Check if this row has trips to expand
                                    $trips = data_get($row, 'trips', []);
                                    $hasTrips = !empty($trips) && is_array($trips) && count($trips) > 0;
                                    $rowId = 'device-row-' . $rowIndex;
                                    $tripsRowId = 'trips-row-' . $rowIndex;
                                @endphp

                                {{-- Device Summary Row (Normal Background - Changes to Orange when clicked) --}}
                                <tr class="device-summary-row" style="background-color: #ffffff; cursor: pointer;" data-device-row="{{ $rowId }}" data-target="{{ $tripsRowId }}">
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
                                    <td>{{ $s($row['running'] ?? null) }}</td>
                                    <td>{{ $s($row['idle'] ?? null) }}</td>
                                    <td>{{ $s($row['stop'] ?? null) }}</td>
                                    <td>{{ $s($row['inactive'] ?? null) }}</td>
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

                                {{-- Nested trips (collapsible) --}}

                                @if($hasTrips)
                                    <tr id="{{ $tripsRowId }}" class="trips-detail-row" style="display: none;">
                                        <td colspan="29" style="padding:0; background-color: #fafafa;">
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
                                                <tbody>
                                                    @foreach ($trips as $i => $t)
                                                        @php
                                                            $tRun = (float) data_get($t, 'running_vs_stop.running_percent', 0);
                                                            $tStop = (float) data_get($t, 'running_vs_stop.stop_percent', 0);
                                                            $tRun = max(0, min(100, $tRun));
                                                            $tStop = max(0, min(100, $tStop));
                                                            $isLast = $i === array_key_last($trips);
                                                            $statusColor = data_get($t, 'status_color', '#808080');
                                                            $sav = $t['speed_avg'] ?? null;
                                                            $smax = $t['speed_max'] ?? null;
                                                            $sp = $t['show_path'] ?? null;
                                                        @endphp
                                                        <tr>
                                                            <td style="background-color: {{ $statusColor }}; width:30px; border:1px solid #ddd;" title="Status"></td>
                                                            <td>{{ $s($t['start_time'] ?? null) }}</td>
                                                            <td>{!! $t['start_location'] ?? '-' !!}</td>
                                                            <td>{{ $s($t['start_odometer'] ?? null) }}</td>
                                                            <td>{{ $s($t['start_coordinate'] ?? null) }}</td>
                                                            <td>{{ $s($t['end_time'] ?? null) }}</td>
                                                            <td>{!! $t['end_location'] ?? '-' !!}</td>
                                                            <td>{{ $s($t['end_odometer'] ?? null) }}</td>
                                                            <td>{{ $s($t['end_coordinate'] ?? null) }}</td>
                                                            <td>{{ $s($t['driver'] ?? null) }}</td>
                                                            <td class="text-right">{{ $s($t['distance'] ?? null) }}</td>
                                                            <td class="text-right">
                                                                @if($isLast)
                                                                    <strong>{{ $s($t['total_distance'] ?? null) }}</strong>
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td class="text-center">
                                                                @if(is_array($t['running_vs_stop'] ?? null))
                                                                    <div class="ts-prog" title="Run {{ $tRun }}% / Stop {{ $tStop }}%">
                                                                        <span class="run" style="width:{{ $tRun }}%"></span>
                                                                        <span class="stop" style="width:{{ $tStop }}%"></span>
                                                                    </div>
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td>{{ $s($t['running'] ?? null) }}</td>
                                                            <td>{{ $s($t['idle'] ?? null) }}</td>
                                                            <td>{{ $s($t['work'] ?? null) }}</td>
                                                            <td>{{ $s($t['inactive'] ?? null) }}</td>
                                                            <td>{{ $s($t['stop'] ?? null) }}</td>
                                                            <td class="text-right">
                                                                {{ is_numeric($sav) ? number_format($sav) : $s($sav) }}
                                                            </td>
                                                            <td class="text-right">
                                                                {{ is_numeric($smax) ? number_format($smax) : $s($smax) }}
                                                            </td>
                                                            <td>{{ $s($t['cost_based_on_distance'] ?? 'NA') }}</td>
                                                            <td>{{ $s($t['cost_based_on_duration'] ?? 'NA') }}</td>
                                                            <td class="text-center">{{ (int) ($t['over_speed'] ?? 0) }}</td>
                                                            <td class="text-center">{{ (int) ($t['alerts'] ?? 0) }}</td>
                                                            <td>
                                                                @if(is_string($sp) && strlen($sp))
                                                                    <a href="{{ $sp }}" target="_blank" title="{{ trans('front.show_path') }}"><i class="fa fa-link" style="color:green;"></i></a>
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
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

    {{-- JavaScript for expand/collapse functionality --}}
    <script>
        (function() {
            function initExpandCollapse() {
                // Use event delegation for better performance
                var table = document.getElementById('trip-summary-table');
                if (!table) {
                    console.error('Trip summary table not found');
                    return;
                }
                
                // Add click event listener using event delegation
                table.addEventListener('click', function(e) {
                    // Find the device row (click anywhere on the row)
                    var deviceRow = e.target.closest('tr.device-summary-row');
                    
                    if (!deviceRow) return;
                    
                    // Don't trigger if clicking on links
                    if (e.target.tagName === 'A') return;
                    
                    e.preventDefault();
                    e.stopPropagation();
                    
                    var targetId = deviceRow.getAttribute('data-target');
                    if (!targetId) {
                        console.error('No target ID found for row:', deviceRow);
                        return;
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
                    
                    // Check if row is expanded
                    var isExpanded = deviceRow.classList.contains('expanded');
                    
                    if (!isExpanded) {
                        // Expand - show trip details and change color to orange
                        tripsRow.style.display = 'table-row';
                        deviceRow.classList.add('expanded');
                        deviceRow.style.backgroundColor = '#ffa500';
                        deviceRow.style.fontWeight = 'bold';
                        icon.className = 'icon chevron-down expand-icon';
                        icon.style.transform = 'rotate(90deg)';
                    } else {
                        // Collapse - hide trip details and change color back to normal
                        tripsRow.style.display = 'none';
                        deviceRow.classList.remove('expanded');
                        deviceRow.style.backgroundColor = '#ffffff';
                        deviceRow.style.fontWeight = 'normal';
                        icon.className = 'icon chevron-right expand-icon';
                        icon.style.transform = 'rotate(0deg)';
                    }
                });
            }
            
            // Initialize when DOM is ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initExpandCollapse);
            } else {
                // Wait a bit to ensure table is rendered
                setTimeout(initExpandCollapse, 300);
            }
        })();
    </script>
@endsection
