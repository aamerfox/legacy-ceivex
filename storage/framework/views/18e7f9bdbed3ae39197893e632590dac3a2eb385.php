<?php echo $__env->make('Frontend.Reports.partials.item_title', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<?php if( ! empty($item['meta'])): ?>
<div class="panel-body">
    <table class="table">
        <tbody>
        <?php $__currentLoopData = $item['meta']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $meta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr>
                <th class="col-sm-3"><?php echo e($meta['title'], false); ?>:</th>
                <td class="col-sm-3"><?php echo e($meta['value'], false); ?></td>
                <th class="col-sm-3">&nbsp;</th>
                <td class="col-sm-3">&nbsp;</td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</div>
<?php endif; ?><?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/Reports/partials/item_heading.blade.php ENDPATH**/ ?>