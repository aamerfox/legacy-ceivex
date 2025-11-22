<div class="table_error"></div>
<div class="table-responsive">
    <table class="table table-list" data-toggle="multiCheckbox">
        <thead>
        <tr>
            {!! tableHeaderCheckall(['delete_url' => trans('admin.delete_selected')]) !!}
            <th style="width:30px"></th>
            {!! tableHeaderSort($items->sorting, 'name') !!}
            {!! tableHeaderSort($items->sorting, 'registration_code') !!}
            {!! tableHeaderSort($items->sorting, 'vat_number') !!}
            {!! tableHeader('admin.actions', 'style="text-align: right;"') !!}
        </tr>
        </thead>
        <tbody>
        @php
            $yes = trans('global.yes');
            $no = trans('global.no');
        @endphp
        @forelse ($items->getCollection() as $item)
            <tr data-company-row="{{ $item->id }}">
                <td>
                    <div class="checkbox">
                        <input type="checkbox" value="{!! $item->id !!}">
                        <label></label>
                    </div>
                </td>
                <td class="expand-branches" data-url="{{ route('admin.branches.table', $item->id) }}">
                    <i class="fa fa-chevron-right"></i>
                </td>
                <td>{{ $item->name ?? null }}</td>
                <td>{{ $item->registration_code ?? null }}</td>
                <td>{{ $item->vat_number ?? null }}</td>
                <td class="actions">
                    <div class="btn-group dropdown droparrow" data-position="fixed">
                        <i class="btn icon edit" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true"></i>
                        <ul class="dropdown-menu">
                            <li><a href="javascript:" data-modal="companies_edit" data-url="{{ route('admin.companies.edit', $item->id) }}">
                                {{ trans('global.edit') }}
                            </a></li>
                        </ul>
                    </div>
                </td>
            </tr>
            <tr class="branches-row" data-company-branches="{{ $item->id }}" style="display:none;">
                <td></td>
                <td colspan="5">
                    <div class="branches-container"></div>
                </td>
            </tr>
        @empty
            <tr class="">
                <td class="no-data" colspan="6">
                    {!! trans('admin.no_data') !!}
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

@include("Admin.Layouts.partials.pagination")

<style>
    td.expand-branches {
        cursor: pointer;
        vertical-align: middle;
        text-align: center;
        width: 30px;
        padding: 8px 4px !important;
    }
    
    td.expand-branches:hover {
        background-color: #f5f5f5;
    }
    
    td.expand-branches i.fa {
        font-size: 14px;
        color: #666;
        transition: all 0.2s ease;
        display: inline-block;
    }
    
    td.expand-branches:hover i.fa {
        color: #333;
        transform: scale(1.2);
    }
</style>

<script>
    (function(){
        var toggles = document.querySelectorAll('td.expand-branches');
        Array.prototype.forEach.call(toggles, function(td){
            td.addEventListener('click', function(){
                var tr = td.parentNode;
                var companyId = tr.getAttribute('data-company-row');
                var details = document.querySelector('tr[data-company-branches="' + companyId + '"]');
                var icon = td.querySelector('i');
                if (details.style.display === 'none') {
                    // Expand
                    details.style.display = '';
                    icon.className = 'fa fa-chevron-down';
                    var container = details.querySelector('.branches-container');
                    if (!container.getAttribute('data-loaded')) {
                        var url = td.getAttribute('data-url');
                        $.get(url, function(html){
                            container.innerHTML = html;
                            container.setAttribute('data-loaded', '1');
                        });
                    }
                } else {
                    // Collapse
                    details.style.display = 'none';
                    icon.className = 'fa fa-chevron-right';
                }
            });
        });
    })();
    function table_branches_create_modal_callback(){
        $('[data-company-branches]').each(function(){
            var container = $(this).find('.branches-container');
            if (container.attr('data-loaded')) {
                var td = $('tr[data-company-row="' + $(this).data('company-branches') + '"]').find('td.expand-branches');
                $.get(td.data('url'), function(html){
                    container.html(html);
                });
            }
        });
    }
    function table_branches_edit_modal_callback(){ table_branches_create_modal_callback(); }
    function table_branches_destroy_modal_callback(){ table_branches_create_modal_callback(); }
</script>
