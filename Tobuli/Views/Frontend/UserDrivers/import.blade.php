@extends('Frontend.Layouts.modal')

@section('title')
    {{ trans('front.import') }} {{ trans('front.drivers') }}
@stop

@section('body')
    {!! Form::open(['route' => 'user_drivers.import_set', 'method' => 'POST', 'files' => true]) !!}
        <div class="form-group">
            {!! Form::label('file', trans('validation.attributes.file').'*:') !!}
            {!! Form::file('file', [
                'class' => 'form-control',
                'accept' => '.xlsx, .xls, .csv'
            ]) !!}
        </div>

        <div class="alert alert-info">
            <strong>{{ trans('front.mandatory_fields') }}:</strong>
            <ul class="mb-0" style="margin-top: 5px;">
                <li>{{ trans('validation.attributes.name') }} <span class="text-danger">*</span></li>
            </ul>
            <hr style="margin: 10px 0;">
            <div>
                <strong>{{ trans('front.available_fields') }}:</strong>
                <ul class="mb-0" style="margin-top: 5px;">
                    <li>{{ trans('validation.attributes.name') }} <span class="text-danger">*</span> - {{ trans('front.mandatory') }}</li>
                    <li>{{ trans('validation.attributes.company_id') }}</li>
                    <li>{{ trans('validation.attributes.branch_id') }}</li>
                    <li>{{ trans('validation.attributes.employee_number') }}</li>
                    <li>{{ trans('validation.attributes.rfid') }}</li>
                    <li>{{ trans('validation.attributes.phone') }}</li>
                    <li>{{ trans('validation.attributes.email') }}</li>
                    <li>{{ trans('validation.attributes.description') }}</li>
                    <li>{{ trans('validation.attributes.start_shift') }}</li>
                    <li>{{ trans('validation.attributes.end_shift') }}</li>
                </ul>
            </div>
            <hr style="margin: 10px 0;">
            <div>
                <a href="{{ route('user_drivers.download_example', 'xlsx') }}" class="btn btn-sm btn-default" download>
                    <i class="icon download"></i> {{ trans('front.download_example') }} (.xlsx)
                </a>
                <a href="{{ route('user_drivers.download_example', 'csv') }}" class="btn btn-sm btn-default" download>
                    <i class="icon download"></i> {{ trans('front.download_example') }} (.csv)
                </a>
            </div>
        </div>
    {!! Form::close() !!}
@stop

@section('buttons')
    <button type="button" class="btn btn-action update_with_files">{{ trans('front.import') }}</button>
    <button type="button" class="btn btn-default" data-dismiss="modal">{{ trans('global.cancel') }}</button>
@stop

