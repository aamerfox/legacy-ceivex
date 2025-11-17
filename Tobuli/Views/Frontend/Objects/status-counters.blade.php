<div class="vehicle-status-counters">
    @foreach($statusCounts as $status)
        <div class="status-counter-box" 
             data-status="{{ $status['status'] }}"
             title="{{ $status['label'] }}: {{ $status['count'] }} {{ trans('front.vehicles') }}"
             data-toggle="tooltip"
             data-placement="top">
            <div class="status-icon-circle" style="background-color: {{ $status['color'] }};">
                <i class="fa {{ $status['icon'] ?? 'fa-circle' }}"></i>
            </div>
            <div class="status-box-label">{{ $status['label'] }}</div>
            <div class="status-box-count">{{ $status['count'] }}</div>
        </div>
    @endforeach
</div>

