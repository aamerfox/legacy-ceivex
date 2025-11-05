

<?php $__env->startSection('content'); ?>
    <?php $__currentLoopData = $report->getItems(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="panel panel-default">
        <?php echo $__env->make('Frontend.Reports.partials.item_heading', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

        <?php if( ! empty($item['table'])): ?>
            <div class="panel-body no-padding">
                <div class="table-responsive" style="max-width: 100%; overflow-x: auto;">
                    <table class="table table-hover table-bordered" style="min-width: 100%;">
                        <thead>
                        <tr>
                            <th style="min-width: 150px;"><?php echo e(trans('front.company_name'), false); ?></th>
                            <th style="min-width: 100px;"><?php echo e(trans('front.branch'), false); ?></th>
                            <th style="min-width: 150px;"><?php echo e(trans('front.vehicle'), false); ?></th>
                            <th style="min-width: 100px;"><?php echo e(trans('validation.attributes.vehicle_type'), false); ?></th>
                            <th style="min-width: 120px;"><?php echo e(trans('validation.attributes.vehicle_brand'), false); ?></th>
                            <th style="min-width: 120px;"><?php echo e(trans('validation.attributes.vehicle_model'), false); ?></th>
                            <th style="min-width: 120px;"><?php echo e(trans('front.total_distance'), false); ?></th>
                            <?php for($day = 1; $day <= $item['table']['days_in_month']; $day++): ?>
                                <th class="text-center" style="min-width: 80px;"><?php echo e(trans('front.day'), false); ?> <?php echo e($day, false); ?></th>
                            <?php endfor; ?>
                        </tr>
                        </thead>

                        <tbody>
                        <?php $__currentLoopData = $item['table']['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e($row['company_name'], false); ?></td>
                                <td><?php echo e($row['branch'], false); ?></td>
                                <td><?php echo e($row['vehicle'], false); ?></td>
                                <td><?php echo e($row['type'], false); ?></td>
                                <td><?php echo e($row['brand'], false); ?></td>
                                <td><?php echo e($row['model'], false); ?></td>
                                <td class="text-right"><?php echo e(Formatter::distance()->human($row['total_distance']), false); ?></td>
                                <?php for($day = 1; $day <= $item['table']['days_in_month']; $day++): ?>
                                    <td class="text-right"><?php echo e(Formatter::distance()->human($row['day_' . $day] ?? 0), false); ?></td>
                                <?php endfor; ?>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>

                        <?php if(count($item['table']['rows']) > 1): ?>
                        <tfoot>
                        <tr class="info">
                            <td colspan="6"><strong><?php echo e(trans('front.totals'), false); ?></strong></td>
                            <td class="text-right"><strong><?php echo e(Formatter::distance()->human($item['table']['totals']['total_distance']), false); ?></strong></td>
                            <?php for($day = 1; $day <= $item['table']['days_in_month']; $day++): ?>
                                <td class="text-right"><strong><?php echo e(Formatter::distance()->human($item['table']['totals']['daily_totals'][$day] ?? 0), false); ?></strong></td>
                            <?php endfor; ?>
                        </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('Frontend.Reports.partials.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Frontend/Reports/partials/type_100.blade.php ENDPATH**/ ?>