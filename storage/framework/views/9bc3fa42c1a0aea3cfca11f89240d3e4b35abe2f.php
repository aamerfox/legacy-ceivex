

<?php $__env->startSection('content'); ?>
<?php if($report->getFormat() === 'html'): ?>
<style>
.speed-report-table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid #ddd;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    background: white;
    font-family: Arial, sans-serif;
}

.speed-report-table th {
    background-color: #f8f8f8;
    color: #333;
    font-weight: bold;
    padding: 12px 8px;
    text-align: left;
    border: 1px solid #ddd;
    font-size: 14px;
}

.speed-report-table th.center {
    text-align: center;
}

.speed-report-table th.no-col {
    text-align: center;
    width: 50px;
}

.speed-report-table th.speed-col {
    text-align: center;
    width: 80px;
}

.speed-report-table td {
    padding: 10px 8px;
    border: 1px solid #e0e0e0;
    font-size: 13px;
    color: #333;
}

.speed-report-table td.no-col {
    text-align: center;
    font-weight: 500;
}

.speed-report-table td.speed-col {
    text-align: center;
    font-weight: 500;
}

.speed-report-table tbody tr:hover {
    background-color: #f9f9f9;
}

.report-title {
    text-align: center;
    font-size: 18px;
    font-weight: bold;
    color: #333;
    margin-bottom: 20px;
    padding: 15px;
}

.table-container {
    background: white;
    border-radius: 4px;
    overflow: hidden;
}
</style>
<?php endif; ?>

<div class="table-container">
    <div class="report-title" style="text-align: center; font-size: 18px; font-weight: bold; color: #333; margin-bottom: 20px; padding: 15px;">Speed Report Results: <?php echo e($report->title(), false); ?></div>
    
    <table class="speed-report-table" style="width: 100%; border-collapse: collapse; border: 1px solid #ddd; background: white; font-family: Arial, sans-serif;">
        <thead>
            <tr>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: center; border: 1px solid #ddd; font-size: 14px;">No.</th>
                <th colspan="4" style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: center; border: 1px solid #ddd; font-size: 14px;">Vehicle</th>
                <th colspan="2" style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: center; border: 1px solid #ddd; font-size: 14px;">Date</th>
                <th colspan="2" style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: center; border: 1px solid #ddd; font-size: 14px;">Speed (Km/h)</th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;">Drivers</th>
            </tr>
            <tr>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; border: 1px solid #ddd; font-size: 14px;"></th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;"><?php echo e(trans('front.company_name'), false); ?></th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;"><?php echo e(trans('front.branch'), false); ?></th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;"><?php echo e(trans('front.group'), false); ?></th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;"><?php echo e(trans('validation.attributes.plate_number'), false); ?></th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;"><?php echo e(trans('validation.attributes.date_from'), false); ?></th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;"><?php echo e(trans('validation.attributes.date_to'), false); ?></th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: center; border: 1px solid #ddd; font-size: 14px;"><?php echo e(trans('front.average_speed'), false); ?></th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: center; border: 1px solid #ddd; font-size: 14px;"><?php echo e(trans('front.top_speed'), false); ?></th>
                <th style="background-color: #f8f8f8; color: #333; font-weight: bold; padding: 12px 8px; text-align: left; border: 1px solid #ddd; font-size: 14px;"><?php echo e(trans('front.drivers'), false); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php $rowCounter = 1; ?>
            <?php $__currentLoopData = $report->getItems(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(isset($item['error'])): ?>
                    <tr>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333; text-align: center; font-weight: 500;"><?php echo e($rowCounter++, false); ?></td>
                        <td colspan="9" style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;"><?php echo e($item['error'], false); ?></td>
                    </tr>
                <?php else: ?>
                    <?php $__currentLoopData = $item['table']['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333; text-align: center; font-weight: 500;"><?php echo e($rowCounter++, false); ?></td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;"><?php echo e($row['company'], false); ?></td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;"><?php echo e($row['branch'], false); ?></td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;"><?php echo e($row['group'], false); ?></td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;"><?php echo e($row['plate_number'], false); ?></td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;"><?php echo e(\Carbon\Carbon::parse($row['start_at'])->format('d.m.Y H:i'), false); ?></td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;"><?php echo e(\Carbon\Carbon::parse($row['end_at'])->format('d.m.Y H:i'), false); ?></td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333; text-align: center; font-weight: 500;"><?php echo e(number_format($row['speed_avg'], 0), false); ?></td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333; text-align: center; font-weight: 500;"><?php echo e(number_format($row['speed_max'], 0), false); ?></td>
                        <td style="padding: 10px 8px; border: 1px solid #e0e0e0; font-size: 13px; color: #333;">
                            <?php if($row['driver'] && $row['driver'] !== '-'): ?>
                                <?php echo e($row['driver'], false); ?>

                                <?php if($row['phone'] && $row['phone'] !== '-'): ?>
                                    <br><small><?php echo e($row['phone'], false); ?></small>
                                <?php endif; ?>
                                <?php if($row['description'] && $row['description'] !== '-'): ?>
                                    <br><small><em><?php echo e($row['description'], false); ?></em></small>
                                <?php endif; ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('Frontend.Reports.partials.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Frontend/Reports/partials/type_45.blade.php ENDPATH**/ ?>