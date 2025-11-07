@extends('Frontend.Reports.partials.layout')

@section('content')
    @foreach ($report->getItems() as $item)
        <div class="panel panel-default">
            @include('Frontend.Reports.partials.item_heading')

            {{-- Meta strip (safe) --}}
            @php $meta = data_get($item, 'meta', []); @endphp
            @if(!empty($meta))
                <div class="panel-heading" style="font-weight:600;">
                    @foreach ($meta as $m)
                        @php
                            $mTitle = is_array($m) ? ($m['title'] ?? ($m['key'] ?? 'Meta')) : 'Meta';
                            $mValue = is_array($m) ? ($m['value'] ?? '') : (string) $m;
                        @endphp
                        <span class="label label-default" style="margin-right:8px;">
                        {{ $mTitle }}: <strong>{{ $mValue }}</strong>
                    </span>
                    @endforeach
                </div>
            @endif

            @php $rows = data_get($item, 'table.rows', []); @endphp
            @if (!empty($rows))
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
                        </style>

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
                                <th>{{ trans('front.over_speed') }}</th>
                                <th>{{ trans('front.alerts') }}</th>
                                <th>{{ trans('front.no_of_trip') }}</th>
                                <th>{{ trans('front.playback') }}</th>
                            </tr>
                            </thead>

                            <tbody>
                            @foreach ($rows as $row)
                                @php
                                    // Numbers with safe defaults (no big @php block above; just per-row tiny casts)
                                    $runPct  = (float) data_get($row, 'running_vs_stop.running_percent', 0);
                                    $stopPct = (float) data_get($row, 'running_vs_stop.stop_percent', 0);
                                    $runPct  = max(0, min(100, $runPct));
                                    $stopPct = max(0, min(100, $stopPct));

                                    // Simple value getter that never returns arrays in {{ ... }}
                                    $s = fn($v) => is_array($v) ? '-' : ($v ?? '-');
                                @endphp
                                <tr>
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
                                        @php $avg = $row['speed_avg'] ?? null; @endphp
                                        {{ is_numeric($avg) ? number_format($avg) : $s($avg) }}
                                    </td>
                                    <td class="text-right">
                                        @php $max = $row['speed_max'] ?? null; @endphp
                                        {{ is_numeric($max) ? number_format($max) : $s($max) }}
                                    </td>

                                    <td>{{ $s($row['cost_based_on_distance'] ?? 'NA') }}</td>
                                    <td>{{ $s($row['cost_based_on_duration'] ?? 'NA') }}</td>
                                    <td class="text-center">{{ (int) ($row['over_speed'] ?? 0) }}</td>
                                    <td class="text-center">{{ (int) ($row['alerts'] ?? 0) }}</td>
                                    <td class="text-center">{{ (int) ($row['no_of_trip'] ?? 0) }}</td>
                                    <td>
                                        @php $pb = $row['playback'] ?? null; @endphp
                                        @if(is_string($pb) && strlen($pb))
                                            <a href="{{ $pb }}" target="_blank">{{ trans('front.open') }}</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>

                                {{-- Nested trips (optional) --}}
                                @php $trips = data_get($row, 'trips', []); @endphp
                                @if(!empty($trips))
                                    <tr>
                                        <td colspan="26" style="padding:0;">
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
                                                        $tStop= (float) data_get($t, 'running_vs_stop.stop_percent', 0);
                                                        $tRun = max(0, min(100, $tRun));
                                                        $tStop= max(0, min(100, $tStop));
                                                        $isLast = $i === array_key_last($trips);
                                                    @endphp
                                                    <tr>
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
                                                                    <span class="run"  style="width:{{ $tRun }}%"></span>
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
                                                            @php $sav = $t['speed_avg'] ?? null; @endphp
                                                            {{ is_numeric($sav) ? number_format($sav) : $s($sav) }}
                                                        </td>
                                                        <td class="text-right">
                                                            @php $smax = $t['speed_max'] ?? null; @endphp
                                                            {{ is_numeric($smax) ? number_format($smax) : $s($smax) }}
                                                        </td>
                                                        <td>{{ $s($t['cost_based_on_distance'] ?? 'NA') }}</td>
                                                        <td>{{ $s($t['cost_based_on_duration'] ?? 'NA') }}</td>
                                                        <td class="text-center">{{ (int) ($t['over_speed'] ?? 0) }}</td>
                                                        <td class="text-center">{{ (int) ($t['alerts'] ?? 0) }}</td>
                                                        <td>
                                                            @php $sp = $t['show_path'] ?? null; @endphp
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

                        {{-- Totals (top-level "totals" from your payload) --}}
                        @php $grandTotals = data_get($item, 'totals', []); @endphp

                        @if(!empty($grandTotals))
                            <table class="table table-bordered" style="margin-top:10px;">
                                <tbody>
                                <tr class="active">
                                    @foreach ($grandTotals as $grandTotal)
                                        @php
                                            // --- Extract title & value safely ---
                                            $rawTitle = is_array($grandTotal) ? ($grandTotal['title'] ?? '') : $grandTotal;
                                            $rawValue = is_array($grandTotal) ? ($grandTotal['value'] ?? '') : '';

                                            // --- Helper: safely convert any type to string ---
                                            $toString = function ($v) {
                                                if (is_null($v)) return '';
                                                if (is_scalar($v)) return (string) $v;
                                                if (is_array($v)) {
                                                    return collect($v)->map(function ($vv, $kk) {
                                                        if (is_scalar($vv)) {
                                                            return is_string($kk) ? "{$kk}: {$vv}" : (string) $vv;
                                                        }
                                                        return '[…]';
                                                    })->implode(', ');
                                                }
                                                return method_exists($v, '__toString') ? (string) $v : json_encode($v);
                                            };

                                            // --- If the title looks like a translation key, translate it ---
                                            if (is_string($rawTitle) && str_contains($rawTitle, 'front.')) {
                                                $rawTitle = __($rawTitle);
                                            }

                                            $tTitle = $toString($rawTitle);
                                            $tValue = $toString($rawValue);
                                        @endphp

                                        <td>
                                            <strong>{{ $tTitle }}:</strong>
                                            <span>{{ $tValue }}</span>
                                        </td>
                                    @endforeach
                                </tr>
                                </tbody>
                            </table>
                        @endif



                    </div>
                </div>
            @endif
        </div>
    @endforeach
@endsection
