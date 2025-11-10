@extends('Frontend.Layouts.modal')

@section('title', trans('global.edit') . ' - ' . $company->name)

@section('body')
    {!!Form::open(['route' => ['admin.branches.update', $company->id, $item->id], 'method' => 'PUT'])!!}
    {!!Form::hidden('id', $item->id)!!}
    {!!Form::hidden('company_id', $company->id)!!}

    <div class="row">
        <div class="col-sm-12">
            <div class="form-group">
                {!! Form::label("name", trans("validation.attributes.name") . '*:') !!}
                {!! Form::text("name", $item->name ?? null, ['class' => 'form-control']) !!}
            </div>
        </div>
        <div class="col-sm-12">
            <div class="form-group">
                {!! Form::label("address", trans("validation.attributes.address") . ':') !!}
                {!! Form::textarea("address", $item->address ?? null, ['class' => 'form-control', 'rows' => 3]) !!}
            </div>
        </div>
        <div class="col-sm-12">
            <div class="form-group">
                {!! Form::label('comment', trans('validation.attributes.comment') . ':') !!}
                {!! Form::textarea('comment', $item->comment ?? null, ['class' => 'form-control', 'rows' => 3]) !!}
            </div>
        </div>
        <div class="col-sm-12">
            <div class="form-group">
                <input type="hidden" name="device_groups" value="">
                {!! Form::label('device_groups[]', trans('front.object_groups') . ':') !!}
                {!! Form::select('device_groups[]', $deviceGroups ?? [], $selectedDeviceGroups ?? [], [
                    'class' => 'form-control',
                    'multiple' => 'multiple',
                    'data-live-search' => 'true',
                    'data-actions-box' => 'true'
                ]) !!}
            </div>
        </div>
    </div>

    {!! Form::close() !!}
@stop

@section('buttons')
    <button type="button" class="btn btn-action update">{!!trans('global.save')!!}</button>
    <button type="button" class="btn btn-default" data-dismiss="modal">{!!trans('global.cancel')!!}</button>
@stop
