@extends('Frontend.Reports.partials.layout')

@section('content')
@if($report->getFormat() === 'html')
<style>
.distance-report-table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid #ddd;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    background: white;
    font-family: Arial, sans-serif;
}

.distance-report-table th {
    background-color: #f8f8f8;
    color: #333;
    font-weight: bold;
    padding: 12px 8px;
    text-align: left;
    border: 1px solid #ddd;
    font-size: 14px;
}

.distance-report-table th.center {
    text-align: center;
}

.distance-report-table th.no-col {
    text-align: center;
    width: 50px;
}

.distance-report-table th.distance-col {
    text-align: center;
    width: 120px;
}

.distance-report-table td {
    padding: 10px 8px;
    border: 1px solid #e0e0e0;
    font-size: 13px;
    color: #333;
}

.distance-report-table td.no-col {
    text-align: center;
    font-weight: 500;
}

.distance-report-table td.distance-col {
    text-align: right;
    font-weight: 500;
}

.distance-report-table tbody tr:hover {
    background-color: #f9f9f9;
}

.report-title {
    text-align: center;
    font-size: 18px;
    font-weight: bold;
    color: #333;
    margin-bottom: 20px;
    padding: 15px;
}

.table-container {
    background: white;
    border-radius: 4px;
    overflow: hidden;
}
</style>
@endif

<div class="table-container">
    <div class="report-title" style="text-align: center; font-size: 18px; font-weight: bold; color: #333; margin-bottom: 20px; padding: 15px;">Distance Report Results: {{ $report->title() }}</div>
    
    <table class="distance-report-table" style="width: 100%; border-collapse: collapse; border: 1px solid #ddd; background: white; font-family: Arial, sans-serif;">
        <thead>
            <tr>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: center; border: 1px solid #ddd; font-size: 14px;">No.</th>
                <th colspan="4" style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: center; border: 1px solid #ddd; font-size: 14px;">Vehicle</th>
                <th colspan="2" style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: center; border: 1px solid #ddd; font-size: 14px;">Date</th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: center; border: 1px solid #ddd; font-size: 14px;">Distance</th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;">Drivers</th>
            </tr>
            <tr>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; border: 1px solid #ddd; font-size: 14px;"></th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;">{{ trans('front.company_name') }}</th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;">{{ trans('front.branch') }}</th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;">{{ trans('front.group') }}</th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;">{{ trans('validation.attributes.plate_number') }}</th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;">{{ trans('validation.attributes.date_from') }}</th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;">{{ trans('validation.attributes.date_to') }}</th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: center; border: 1px solid #ddd; font-size: 14px;">{{ trans('front.distance') }} (m)</th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;">{{ trans('front.drivers') }}</th>
            </tr>
        </thead>
        <tbody>
            @php $rowCounter = 1; @endphp
            @foreach ($report->getItems() as $item)
                @if (isset($item['error']))
                    <tr>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333; text-align: center; font-weight: 500;">{{ $rowCounter++ }}</td>
                        <td colspan="8" style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;">{{ $item['error'] }}</td>
                    </tr>
                @else
                    @foreach($item['table']['rows'] as $row)
                    <tr>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333; text-align: center; font-weight: 500;">{{ $rowCounter++ }}</td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;">{{ $row['company'] }}</td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;">{{ $row['branch'] }}</td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;">{{ $row['group'] }}</td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;">{{ $row['plate_number'] }}</td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;">{{ \Carbon\Carbon::parse($row['start_at'])->format('d.m.Y H:i') }}</td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;">{{ \Carbon\Carbon::parse($row['end_at'])->format('d.m.Y H:i') }}</td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333; text-align: right; font-weight: 500;">{{ number_format($row['distance'], 0) }}</td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;">
                            @if($row['driver'] && $row['driver'] !== '-')
                                {{ $row['driver'] }}
                                @if($row['phone'] && $row['phone'] !== '-')
                                    <br><small>{{ $row['phone'] }}</small>
                                @endif
                                @if($row['description'] && $row['description'] !== '-')
                                    <br><small><em>{{ $row['description'] }}</em></small>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                    @endforeach
                @endif
            @endforeach
        </tbody>
    </table>
</div>
@stop



