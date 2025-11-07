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

        <div class="alert alert-info small">
            <strong>{{ trans('front.mandatory_fields', [], 'en') ?: 'Mandatory fields' }}:</strong> {{ trans('validation.attributes.name') }}
            <br>
            <a href="{{ asset('examples/import_drivers.xlsx') }}">{{ trans('front.download_example', [], 'en') ?: 'Download example' }} (.xlsx)</a>
            <br>
            <a href="{{ asset('examples/import_drivers.csv') }}">{{ trans('front.download_example', [], 'en') ?: 'Download example' }} (.csv)</a>
        </div>
    {!! Form::close() !!}
@stop

@section('buttons')
    <button type="button" class="btn btn-action update_with_files">{{ trans('front.import') }}</button>
    <button type="button" class="btn btn-default" data-dismiss="modal">{{ trans('global.cancel') }}</button>
@stop

