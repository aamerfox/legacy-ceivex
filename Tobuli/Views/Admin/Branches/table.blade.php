<table class="table table-striped table-hover">
    <thead>
        <tr>
            <th>
                <a href="javascript:" data-sort="name" class="sorting">
                    {{ trans('validation.attributes.name') }}
                    <i class="icon sort"></i>
                </a>
            </th>
            <th>
                <a href="javascript:" data-sort="address" class="sorting">
                    {{ trans('validation.attributes.address') }}
                    <i class="icon sort"></i>
                </a>
            </th>
            <th>
                <a href="javascript:" data-sort="created_at" class="sorting">
                    {{ trans('validation.attributes.created_at') }}
                    <i class="icon sort"></i>
                </a>
            </th>
            <th class="action-column">{{ trans('global.action') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($items as $item)
            <tr>
                <td>{{ $item->name }}</td>
                <td>{{ Str::limit($item->address, 50) }}</td>
                <td>{{ Formatter::time()->convert($item->created_at) }}</td>
                <td>
                    <div class="btn-group">
                        <a href="javascript:" class="btn btn-sm btn-action" data-url="{!!route('admin.branches.edit', [$company->id, $item->id])!!}" data-modal="table_branches_edit">
                            <i class="icon edit"></i>
                        </a>
                        <a href="javascript:" class="btn btn-sm btn-action" data-url="{!!route('admin.branches.destroy', [$company->id, $item->id])!!}" data-modal="table_branches_destroy">
                            <i class="icon delete"></i>
                        </a>
                    </div>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
