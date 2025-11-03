<div class="panel panel-default" style="margin:10px 0;">
    <div class="panel-heading clearfix">
        <div class="pull-left">{{ trans('admin.branches') }} — {{ $company->name }}</div>
        <div class="pull-right">
            <a href="javascript:" class="btn btn-action btn-sm" data-modal="table_branches_create" data-url="{{ route('admin.branches.create', $company->id) }}">
                <i class="icon add"></i> {{ trans('front.add_new') }}
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-list table-condensed">
            <thead>
            <tr>
                <th>{{ trans('validation.attributes.name') }}</th>
                <th>{{ trans('validation.attributes.address') }}</th>
                <th>{{ trans('validation.attributes.created_at') }}</th>
                <th class="action-column">{{ trans('global.action') }}</th>
            </tr>
            </thead>
            <tbody>
            @forelse($items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ Str::limit($item->address, 80) }}</td>
                    <td>{{ Formatter::time()->convert($item->created_at) }}</td>
                    <td>
                        <div class="btn-group">
                            <a href="javascript:" class="btn btn-sm btn-action" data-modal="table_branches_edit" data-url="{{ route('admin.branches.edit', [$company->id, $item->id]) }}">
                                <i class="icon edit"></i>
                            </a>
                            <a href="{{ route('admin.branches.destroy', [$company->id, $item->id]) }}" class="btn btn-sm btn-action js-confirm-link" data-method="DELETE" data-confirm="{{ trans('admin.do_delete') }}?">
                                <i class="icon delete"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">{{ trans('admin.no_data') }}</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

