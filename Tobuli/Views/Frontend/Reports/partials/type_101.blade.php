@extends('Frontend.Reports.partials.layout')

@section('content')
    @foreach ($report->getItems() as $item)

        <div class="panel panel-default">
            @include('Frontend.Reports.partials.item_heading')

            @php
                $rows   = data_get($item, 'table.rows', []);
                $row    = $rows[0] ?? [];
                $meta   = data_get($item, 'meta', []);
                $totals = data_get($item, 'totals', []);

                $runPct  = (float) data_get($row, 'running_vs_stop.running_percent', 0);
                $stopPct = (float) data_get($row, 'running_vs_stop.stop_percent', 0);
                // Clamp (just in case)
                $runPct  = max(0, min(100, $runPct));
                $stopPct = max(0, min(100, $stopPct));
            @endphp

            {{-- Meta strip (e.g., Device name) --}}
            @if(!empty($meta))
                <div class="panel-heading" style="font-weight:600;">
                    @foreach ($meta as $m)
                        <span class="label label-default" style="margin-right:8px;">
                        {{ $m['title'] ?? $m['key'] ?? 'Meta' }}:
                        <strong>{{ $m['value'] ?? '' }}</strong>
                    </span>
                    @endforeach
                </div>
            @endif

            <div class="panel-body no-padding">
                <div class="table-responsive" style="max-width:100%; overflow-x:auto;">
                    <style>
                        .ts-table { min-width: 1400px; } /* horizontal scroll on small screens */
                        .ts-prog {
                            display:flex; width:140px; height:10px; border-radius:6px;
                            overflow:hidden; background:#eee; border:1px solid #ddd;
                            align-items:stretch;
                        }
                        .ts-prog > span { display:block; height:100%; }
                        .ts-prog .run  { width: {{ $runPct }}%; }
                        .ts-prog .stop { width: {{ $stopPct }}%; }
                        /* Colors left to default bootstrap palette-like tones */
                        .ts-prog .run  { background:#3cba54; }   /* green */
                        .ts-prog .stop { background:#db3236; }   /* red   */

                        .ts-subtable { background:#fafafa; }
                        .ts-meta { font-size:12px; color:#666; }
                    </style>

                    {{-- MAIN SUMMARY TABLE --}}
                    <table class="table table-hover table-bordered ts-table">
                        <thead>
                        <tr class="info">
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
                            <th>{{ trans('global.immobility') }}</th>
                            <th>{{ trans('front.over_speed') }}</th>
                            <th>{{ trans('front.alerts') }}</th>
                            <th>{{ trans('front.approxi_toll_cost') }}</th>
                            <th>{{ trans('front.no_of_trip') }}</th>
                            <th>{{ trans('front.playback') }}</th>
                        </tr>
                        </thead>

                        <tbody>
                        @if($row)
                            <tr>
                                <td>{{ $row['department'] ?? '-' }}</td>
                                <td>{{ $row['object'] ?? '-' }}</td>
                                <td>{{ $row['vehicle_brand'] ?? '-' }}</td>
                                <td>{{ $row['vehicle_model'] ?? '-' }}</td>
                                <td>{{ $row['driver'] ?? '-' }}</td>
                                <td>{{ $row['imei_no'] ?? '-' }}</td>
                                <td class="text-right">{{ $row['distance'] ?? '-' }}</td>
                                <td>{{ $row['running'] ?? '-' }}</td>
                                <td>{{ $row['idle'] ?? '-' }}</td>
                                <td>{{ $row['stop'] ?? '-' }}</td>
                                <td>{{ $row['inactive'] ?? '-' }}</td>
                                <td>{{ $row['work'] ?? '-' }}</td>
                                <td class="text-center">{{ $row['working_days'] ?? '-' }}</td>
                                <td class="text-center" style="vertical-align:middle;">
                                    <div class="ts-prog" title="Run {{ $runPct }}% / Stop {{ $stopPct }}%">
                                        <span class="run"></span>
                                        <span class="stop"></span>
                                    </div>
                                    <div class="ts-meta">
                                        {{ number_format($runPct,1) }}% / {{ number_format($stopPct,1) }}%
                                    </div>
                                </td>
                                <td>{{ $row['first_ignition_on_time'] ?? '-' }}</td>
                                <td>{!! $row['first_ignition_on_location'] ?? '-' !!}</td>
                                <td>{{ $row['last_ignition_off_time'] ?? '-' }}</td>
                                <td>{!! $row['last_ignition_off_location'] ?? '-' !!}</td>
                                <td class="text-right">{{ isset($row['speed_avg']) ? (is_numeric($row['speed_avg']) ? number_format($row['speed_avg']) : $row['speed_avg']) : '-' }}</td>
                                <td class="text-right">{{ isset($row['speed_max']) ? (is_numeric($row['speed_max']) ? number_format($row['speed_max']) : $row['speed_max']) : '-' }}</td>
                                <td>{{ $row['cost_based_on_distance'] ?? 'NA' }}</td>
                                <td>{{ $row['cost_based_on_duration'] ?? 'NA' }}</td>
                                <td class="text-center">{{ $row['immobility'] ?? 0 }}</td>
                                <td class="text-center">{{ $row['over_speed'] ?? 0 }}</td>
                                <td class="text-center">{{ $row['alerts'] ?? 0 }}</td>
                                <td class="text-right">{{ $row['approx_toll_cost'] ?? '0.00' }}</td>
                                <td class="text-center">{{ $row['no_of_trip'] ?? 0 }}</td>
                                <td>
                                    @if(!empty($row['playback']))
                                        <a href="{{ $row['playback'] }}" target="_blank">{{ trans('front.open') }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @else
                            <tr><td colspan="28" class="text-center text-muted">{{ trans('front.no_data') }}</td></tr>
                        @endif
                        </tbody>
                    </table>

                    {{-- OPTIONAL: Totals summary line (from $item["totals"]) --}}
                    @if(!empty($totals))
                        <table class="table table-bordered" style="margin-top:10px;">
                            <tbody>
                            <tr class="active">
                                @foreach ($totals as $t)
                                    <td>
                                        <strong>{{ $t['title'] ?? '' }}:</strong>
                                        <span>{{ $t['value'] ?? '' }}</span>
                                    </td>
                                @endforeach
                            </tr>
                            </tbody>
                        </table>
                    @endif

                    {{-- NESTED TRIPS (if provided) --}}
                    @if(!empty($row['trips']))
                        <table class="table table-bordered table-striped ts-subtable" style="margin-top:15px;">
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
                                <th class="text-center">{{ trans('front.running_vs_stop') }}</th>
                                <th>{{ trans('front.running') }}</th>
                                <th>{{ trans('front.idle') }}</th>
                                <th>{{ trans('front.work') }}</th>
                                <th>{{ trans('front.inactive') }}</th>
                                <th>{{ trans('front.stop') }}</th>
                                <th>{{ trans('front.speed') }} AVG</th>
                                <th>{{ trans('front.speed') }} MAX</th>
                                <th>{{ trans('front.over_speed') }}</th>
                                <th>{{ trans('front.alerts') }}</th>
                                <th>{{ trans('front.approxi_toll_cost') }}</th>
                                <th>{{ trans('front.show_path') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($row['trips'] as $t)
                                @php
                                    $tRunPct  = (float) data_get($t, 'running_vs_stop.running_percent', 0);
                                    $tStopPct = (float) data_get($t, 'running_vs_stop.stop_percent', 0);
                                    $tRunPct  = max(0, min(100, $tRunPct));
                                    $tStopPct = max(0, min(100, $tStopPct));
                                @endphp
                                <tr>
                                    <td>{{ $t['start_time'] ?? '-' }}</td>
                                    <td>{{ $t['start_location'] ?? '-' }}</td>
                                    <td>{{ $t['start_odometer'] ?? '-' }}</td>
                                    <td>{{ $t['start_coordinate'] ?? '-' }}</td>

                                    <td>{{ $t['end_time'] ?? '-' }}</td>
                                    <td>{{ $t['end_location'] ?? '-' }}</td>
                                    <td>{{ $t['end_odometer'] ?? '-' }}</td>
                                    <td>{{ $t['end_coordinate'] ?? '-' }}</td>

                                    <td>{{ $t['driver'] ?? '-' }}</td>
                                    <td class="text-right">{{ $t['distance'] ?? '-' }}</td>
                                    <td class="text-center">
                                        <div class="ts-prog" title="Run {{ $tRunPct }}% / Stop {{ $tStopPct }}%">
                                            <span class="run"  style="width:{{ $tRunPct }}%"></span>
                                            <span class="stop" style="width:{{ $tStopPct }}%"></span>
                                        </div>
                                    </td>
                                    <td>{{ $t['running'] ?? '-' }}</td>
                                    <td>{{ $t['idle'] ?? '-' }}</td>
                                    <td>{{ $t['work'] ?? '-' }}</td>
                                    <td>{{ $t['inactive'] ?? '-' }}</td>
                                    <td>{{ $t['stop'] ?? '-' }}</td>
                                    <td>{{ $t['speed_avg'] ?? '-' }}</td>
                                    <td>{{ $t['speed_max'] ?? '-' }}</td>
                                    <td>{{ $t['over_speed'] ?? 0 }}</td>
                                    <td>{{ $t['alerts'] ?? 0 }}</td>
                                    <td>{{ $t['approx_toll_cost'] ?? '0.00' }}</td>
                                    <td>
                                        @if(!empty($t['show_path_url']))
                                            <a href="{{ $t['show_path_url'] }}" target="_blank">{{ trans('front.view') }}</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @endif

                </div>
            </div>
        </div>
    @endforeach
@endsection
