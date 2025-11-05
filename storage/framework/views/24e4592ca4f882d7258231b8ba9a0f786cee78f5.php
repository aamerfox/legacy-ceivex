<?php $__env->startSection('content'); ?>
    <?php $__currentLoopData = $report->getItems(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="panel panel-default">
        <?php echo $__env->make('Frontend.Reports.partials.item_heading', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

        <?php if( ! empty($item['table'])): ?>
            <div class="panel-body no-padding">
                <table class="table table-hover">
                    <thead>
                    <tr>
                        <th><?php echo e(trans('validation.attributes.date'), false); ?></th>
                        <th><?php echo e(trans('front.stop_duration'), false); ?></th>
                        <th><?php echo e(trans('front.idle_duration'), false); ?></th>
                        <th><?php echo e(trans('front.engine_work'), false); ?></th>
                        <th><?php echo e(trans('front.engine_hours'), false); ?></th>
                        <th><?php echo e(trans('front.travel_time'), false); ?></th>
                        <th><?php echo e(trans('front.overspeed'), false); ?></th>
                        <th><?php echo e(trans('front.distance_travelled'), false); ?></th>
                        <th><?php echo e(trans('front.travel_start_time'), false); ?></th>
                        <th><?php echo e(trans('front.travel_end_time'), false); ?></th>
                        <?php if( ! empty($item['table']['rows'][0]['fuel_level_start_list'])): ?>
                            <?php $__currentLoopData = $item['table']['rows'][0]['fuel_level_start_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <th><?php echo e($row['title'], false); ?></th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php endif; ?>
                        <?php if( ! empty($item['table']['rows'][0]['fuel_level_end_list'])): ?>
                            <?php $__currentLoopData = $item['table']['rows'][0]['fuel_level_end_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <th><?php echo e($row['title'], false); ?></th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php endif; ?>
                        <?php if( ! empty($item['table']['rows'][0]['fuel_consumption_list'])): ?>
                            <?php $__currentLoopData = $item['table']['rows'][0]['fuel_consumption_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <th><?php echo e($row['title'], false); ?></th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php endif; ?>
                        <?php if( ! empty($item['table']['rows'][0]['fuel_avg_list'])): ?>
                            <?php $__currentLoopData = $item['table']['rows'][0]['fuel_avg_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <th><?php echo e($row['title'], false); ?></th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php endif; ?>
                    </tr>
                    </thead>

                    <tbody>
                    <?php $__currentLoopData = $item['table']['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><?php echo e($row['date'], false); ?></td>
                            <td><?php echo e($row['stop_duration'], false); ?></td>
                            <td><?php echo e($row['engine_idle'], false); ?></td>
                            <td><?php echo e($row['engine_work'], false); ?></td>
                            <td><?php echo e($row['engine_hours'], false); ?></td>
                            <td><?php echo e($row['drive_duration'], false); ?></td>
                            <td><?php echo e($row['overspeed_count'], false); ?></td>
                            <td><?php echo e($row['distance'], false); ?></td>
                            <td><?php echo e($row['first_drive_time'], false); ?></td>
                            <td><?php echo e($row['last_drive_time'], false); ?></td>
                            <?php if( ! empty($row['fuel_level_start_list'])): ?>
                                <?php $__currentLoopData = $row['fuel_level_start_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $_row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <td><?php echo e($_row['value'], false); ?></td>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php endif; ?>
                            <?php if( ! empty($row['fuel_level_end_list'])): ?>
                                <?php $__currentLoopData = $row['fuel_level_end_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $_row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <td><?php echo e($_row['value'], false); ?></td>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php endif; ?>
                            <?php if( ! empty($row['fuel_consumption_list'])): ?>
                                <?php $__currentLoopData = $row['fuel_consumption_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $_row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <td><?php echo e($_row['value'], false); ?></td>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php endif; ?>
                            <?php if( ! empty($row['fuel_avg_list'])): ?>
                                <?php $__currentLoopData = $row['fuel_avg_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $_row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <td><?php echo e($_row['value'], false); ?></td>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                    <tfoot>
                    <tr>
                        <th></th>
                        <th><?php echo e($item['table']['totals']['stop_duration'], false); ?></th>
                        <th><?php echo e($item['table']['totals']['engine_idle'], false); ?></th>
                        <th><?php echo e($item['table']['totals']['engine_work'], false); ?></th>
                        <th><?php echo e($item['table']['totals']['engine_hours'], false); ?></th>
                        <th><?php echo e($item['table']['totals']['drive_duration'], false); ?></th>
                        <th><?php echo e($item['table']['totals']['overspeed_count'], false); ?></th>
                        <th><?php echo e($item['table']['totals']['distance'], false); ?></th>
                        <th></th>
                        <th></th>
                        <?php if( ! empty($item['table']['totals']['fuel_level_start_list'])): ?>
                            <?php $__currentLoopData = $item['table']['totals']['fuel_level_start_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $_row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <th><?php echo e($_row['value'], false); ?></th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php endif; ?>
                        <?php if( ! empty($item['table']['totals']['fuel_level_end_list'])): ?>
                            <?php $__currentLoopData = $item['table']['totals']['fuel_level_end_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $_row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <th><?php echo e($_row['value'], false); ?></th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php endif; ?>
                        <?php if( ! empty($item['table']['totals']['fuel_consumption_list'])): ?>
                            <?php $__currentLoopData = $item['table']['totals']['fuel_consumption_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $_row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <th><?php echo e($_row['value'], false); ?></th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php endif; ?>
                        <?php if( ! empty($item['table']['totals']['fuel_avg_list'])): ?>
                            <?php $__currentLoopData = $item['table']['totals']['fuel_avg_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $_row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <th><?php echo e($_row['value'], false); ?></th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php endif; ?>
                    </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('Frontend.Reports.partials.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Frontend/Reports/partials/type_49.blade.php ENDPATH**/ ?>