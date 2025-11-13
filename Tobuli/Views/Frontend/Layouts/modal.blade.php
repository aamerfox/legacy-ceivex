@yield('head')

<div class="modal-dialog @yield('modal_class')">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true"><span>×</span></button>
            <h4 class="modal-title">@yield('title')</h4>
        </div>
        <div class="modal-body">
            @yield('body')
            @section('content')
            <div class="buttons">
                @section('buttons')
                    <button type="button" class="btn btn-action" data-submit="modal">{!!trans('global.save')!!}</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">{!!trans('global.cancel')!!}</button>
                @show
            </div>
            @show
        </div>
        <div class="modal-footer">
            @yield('footer')
        </div>
    </div>

    @yield('scripts')
</div>