@extends('Frontend.Reports.partials.layout')

@section('content')
    @foreach ($report->getItems() as $item)
    <div class="panel panel-default">
        @include('Frontend.Reports.partials.item_heading')

        @if ( ! empty($item['table']))
            <div class="panel-body no-padding">
                <div class="table-responsive" style="max-width: 100%; overflow-x: auto;">
                    <table class="table table-hover table-bordered" style="min-width: 100%;">
                        <thead>
                        <tr>
                            <th style="min-width: 150px;">{{ trans('front.company_name') }}</th>
                            <th style="min-width: 100px;">{{ trans('front.branch') }}</th>
                            <th style="min-width: 150px;">{{ trans('front.vehicle') }}</th>
                            <th style="min-width: 100px;">{{ trans('validation.attributes.vehicle_type') }}</th>
                            <th style="min-width: 120px;">{{ trans('validation.attributes.vehicle_brand') }}</th>
                            <th style="min-width: 120px;">{{ trans('validation.attributes.vehicle_model') }}</th>
                            <th style="min-width: 120px;">{{ trans('front.total_distance') }}</th>
                            @foreach ($item['table']['date_range'] as $dateKey => $dateInfo)
                                <th class="text-center" style="min-width: 80px;">{{ \Carbon\Carbon::parse($dateKey)->format('d/m') }}</th>
                            @endforeach
                        </tr>
                        </thead>

                        <tbody>
                        @foreach ($item['table']['rows'] as $row)
                            <tr>
                                <td>{{ $row['company_name'] }}</td>
                                <td>{{ $row['branch'] }}</td>
                                <td>{{ $row['vehicle'] }}</td>
                                <td>{{ $row['type'] }}</td>
                                <td>{{ $row['brand'] }}</td>
                                <td>{{ $row['model'] }}</td>
                                <td class="text-right">{{ Formatter::distance()->human($row['total_distance']) }}</td>
                                @foreach ($item['table']['date_range'] as $dateKey => $dateInfo)
                                    <td class="text-right">{{ Formatter::distance()->human($row['date_' . $dateKey] ?? 0) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                        </tbody>

                        @if (count($item['table']['rows']) > 1)
                        <tfoot>
                        <tr class="info">
                            <td colspan="6"><strong>{{ trans('front.totals') }}</strong></td>
                            <td class="text-right"><strong>{{ Formatter::distance()->human($item['table']['totals']['total_distance']) }}</strong></td>
                            @foreach ($item['table']['date_range'] as $dateKey => $dateInfo)
                                <td class="text-right"><strong>{{ Formatter::distance()->human($item['table']['totals']['daily_totals'][$dateKey] ?? 0) }}</strong></td>
                            @endforeach
                        </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        @endif
    </div>
    @endforeach
@endsection
