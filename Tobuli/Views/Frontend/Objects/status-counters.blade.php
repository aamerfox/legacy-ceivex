<div class="vehicle-status-counters">
    @foreach($statusCounts as $status)
        <div class="status-counter-box" 
             data-status="{{ $status['status'] }}"
             title="{{ $status['label'] }}"
             data-toggle="tooltip"
             data-placement="top">
            <div class="status-box-color" style="background-color: {{ $status['color'] }};"></div>
            <div class="status-box-count">{{ $status['count'] }}</div>
            <div class="status-box-label">{{ $status['label'] }}</div>
        </div>
    @endforeach
</div>

