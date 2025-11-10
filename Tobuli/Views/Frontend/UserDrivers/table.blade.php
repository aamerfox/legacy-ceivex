<div class="table-responsive">
    <input type="hidden" name="sorting[sort_by]" data-filter="true" value="{{ $drivers->sorting['sort_by'] }}">
    <input type="hidden" name="sorting[sort]" data-filter="true" value="{{ $drivers->sorting['sort'] }}">
    <table class="table table-list" data-toggle="multiCheckbox">
        <thead>
        {!! tableHeaderSort($drivers->sorting, 'name') !!}
        {!! tableHeaderSort($drivers->sorting, 'device_id', 'front.current_device') !!}
        {!! tableHeaderSort($drivers->sorting, 'rfid') !!}
        {!! tableHeaderSort($drivers->sorting, 'phone') !!}
        {!! tableHeaderSort($drivers->sorting, 'email') !!}
        {!! tableHeaderSort($drivers->sorting, 'employee_number', 'validation.attributes.employee_number') !!}
        {!! tableHeaderSort($drivers->sorting, 'start_shift', 'validation.attributes.start_shift') !!}
        {!! tableHeaderSort($drivers->sorting, 'end_shift', 'validation.attributes.end_shift') !!}
        {!! tableHeaderSort($drivers->sorting, 'company_id', 'validation.attributes.company_id') !!}
        {!! tableHeaderSort($drivers->sorting, 'branch_id', 'validation.attributes.branch_id') !!}
        {!! tableHeader('validation.attributes.group') !!}
        {!! tableHeader('validation.attributes.description') !!}
        {!! tableHeader('validation.attributes.devices') !!}
        <th></th>
        </thead>
        <tbody>
        @if (count($drivers))
            @foreach ($drivers as $driver)
                @php
                    // Get device groups for this driver
                    $groupTitles = [];
                    if ($driver->devices && $driver->devices->count() > 0) {
                        $deviceIds = $driver->devices->pluck('id')->toArray();
                        $pivots = \Illuminate\Support\Facades\DB::table('user_device_pivot')
                            ->where('user_id', $driver->user_id)
                            ->whereIn('device_id', $deviceIds)
                            ->whereNotNull('group_id')
                            ->where('group_id', '!=', 0)
                            ->distinct()
                            ->pluck('group_id')
                            ->toArray();
                        
                        if (!empty($pivots)) {
                            $groups = \Tobuli\Entities\DeviceGroup::whereIn('id', $pivots)->get();
                            $groupTitles = $groups->pluck('title')->unique()->values()->toArray();
                        }
                    }
                @endphp
                <tr>
                    <td>{{$driver->name}}</td>
                    <td>{{empty($driver->device) ? '' : $driver->device->name}}</td>
                    <td data-editable-field="rfid" data-submit-url="{!! route('user_drivers.do_update',$driver->id) !!}">{{$driver->rfid}}</td>
                    <td>{{$driver->phone}}</td>
                    <td>{{$driver->email}}</td>
                    <td>{{$driver->employee_number ?: trans('front.none')}}</td>
                    <td>{{$driver->start_shift ? date('H:i', strtotime($driver->start_shift)) : trans('front.none')}}</td>
                    <td>{{$driver->end_shift ? date('H:i', strtotime($driver->end_shift)) : trans('front.none')}}</td>
                    <td>{{$driver->company ? $driver->company->name : trans('front.none')}}</td>
                    <td>{{$driver->branch ? $driver->branch->name : trans('front.none')}}</td>
                    <td class="user-list">{{!empty($groupTitles) ? implode(', ', $groupTitles) : trans('front.none')}}</td>
                    <td>{{$driver->description}}</td>
                    <td class="user-list">{{$driver->devices->implode('name', ', ')}}</td>
                    <td class="actions">
                        <div class="btn-group dropdown droparrow" data-position="fixed">
                            <i class="btn icon edit" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true"></i>
                            <ul class="dropdown-menu">
                                <li><a href="javascript:" data-url="{!!route('user_drivers.activity_log', $driver->id)!!}" data-modal="user_drivers_activity_log">{!! trans('front.activity_log') !!}</a></li>
                                @if (Auth::User()->perm('drivers', 'edit'))
                                <li><a href="javascript:" data-url="{!!route('user_drivers.edit', $driver->id)!!}" data-modal="user_drivers_edit">{!! trans('global.edit') !!}</a></li>
                                @endif
                                @if (Auth::User()->perm('drivers', 'remove'))
                                <li><a href="javascript:" data-url="{!!route('user_drivers.do_destroy', $driver->id)!!}" data-modal="user_drivers_destroy">{!! trans('global.delete') !!}</a></li>
                                @endif
                            </ul>
                        </div>
                    </td>
                </tr>
            @endforeach
        @else
            <tr>
                <td class="no-data" colspan="14">{!!trans('front.no_drivers')!!}</td>
            </tr>
        @endif
        </tbody>
    </table>
</div>

<div class="nav-pagination">
    {!! $drivers->render() !!}
</div>