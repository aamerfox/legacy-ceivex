<div class="table_error"></div>
<div class="table-responsive">
    <table class="table table-list" data-toggle="multiCheckbox">
        <thead>
        <tr>
            <?php echo tableHeaderCheckall(['delete_url' => trans('admin.delete_selected')]); ?>

            <th style="width:30px"></th>
            <?php echo tableHeaderSort($items->sorting, 'name'); ?>

            <?php echo tableHeaderSort($items->sorting, 'registration_code'); ?>

            <?php echo tableHeaderSort($items->sorting, 'vat_number'); ?>

            <?php echo tableHeader('admin.actions', 'style="text-align: right;"'); ?>

        </tr>
        </thead>
        <tbody>
        <?php
            $yes = trans('global.yes');
            $no = trans('global.no');
        ?>
        <?php $__empty_1 = true; $__currentLoopData = $items->getCollection(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr data-company-row="<?php echo e($item->id, false); ?>">
                <td>
                    <div class="checkbox">
                        <input type="checkbox" value="<?php echo $item->id; ?>">
                        <label></label>
                    </div>
                </td>
                <td class="expand-branches" data-url="<?php echo e(route('admin.branches.table', $item->id), false); ?>" style="cursor:pointer;vertical-align: middle;">
                    <i class="icon chevron-right"></i>
                </td>
                <td><?php echo e($item->name ?? null, false); ?></td>
                <td><?php echo e($item->registration_code ?? null, false); ?></td>
                <td><?php echo e($item->vat_number ?? null, false); ?></td>
                <td class="actions">
                    <div class="btn-group dropdown droparrow" data-position="fixed">
                        <i class="btn icon edit" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true"></i>
                        <ul class="dropdown-menu">
                            <li><a href="javascript:" data-modal="companies_edit" data-url="<?php echo e(route('admin.companies.edit', $item->id), false); ?>">
                                <?php echo e(trans('global.edit'), false); ?>

                            </a></li>
                        </ul>
                    </div>
                </td>
            </tr>
            <tr class="branches-row" data-company-branches="<?php echo e($item->id, false); ?>" style="display:none;">
                <td></td>
                <td colspan="5">
                    <div class="branches-container"></div>
                </td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr class="">
                <td class="no-data" colspan="6">
                    <?php echo trans('admin.no_data'); ?>

                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php echo $__env->make("Admin.Layouts.partials.pagination", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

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
                    icon.className = 'icon chevron-down';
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
                    icon.className = 'icon chevron-right';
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
<?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Admin/Companies/table.blade.php ENDPATH**/ ?>