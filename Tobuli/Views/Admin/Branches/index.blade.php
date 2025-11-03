@extends('Frontend.Layouts.modal')

@section('title')
    {{ trans('admin.branches') }} - {{ $company->name }}
@stop

@section('body')
    <div class="action-block">
        <div class="panel-form">
            <div class="form-group search">
                {!! Form::text('search_phrase', null, [
                    'class' => 'form-control',
                    'placeholder' => trans('front.search'),
                    'data-filter' => 'true',
                    'role' => 'presentation',
                    'autocomplete' => 'off'
                ]) !!}
            </div>
        </div>
        <a href="javascript:" class="btn btn-action" data-url="{!!route('admin.branches.create', $company->id)!!}" data-modal="table_branches_create" type="button">
            <i class="icon add"></i> {{ trans('front.add_new') }}
        </a>
    </div>
    <div id="setup-form-object-branches">
        <div data-table>
            @include('Admin.Branches.table')
        </div>
    </div>

    <script>
        tables.set_config('setup-form-object-branches', {
            url:'{{ route('admin.branches.index', $company->id) }}',
            liveSort: true
        });
        function table_branches_create_modal_callback() {
            tables.get('setup-form-object-branches');
        }
        function table_branches_edit_modal_callback() {
            tables.get('setup-form-object-branches');
        }
        function table_branches_destroy_modal_callback() {
            tables.get('setup-form-object-branches');
        }
    </script>
@stop
