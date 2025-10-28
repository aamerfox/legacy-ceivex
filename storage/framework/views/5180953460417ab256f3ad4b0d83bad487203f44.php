<div class="panel-heading">
    <div class="pull-right">
        <?php echo e($report->hasDateFrom() ? Formatter::time()->human($report->getDateFrom()) : '', false); ?>

        <?php echo e($report->hasDateFrom() || $report->hasDateTo() ? ' - ' : '', false); ?>

        <?php echo e($report->hasDateTo() ? Formatter::time()->human($report->getDateTo()) : '', false); ?>

        <?php echo e($report->hasDateFrom() || $report->hasDateTo() ? '(' . Formatter::time()->unit() . ')' : '', false); ?>

    </div>
    <div class="report-bars"></div>
    <?php echo e(trans('front.report_type'), false); ?>: <?php echo e($report->title(), false); ?>

</div><?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/Reports/partials/item_title.blade.php ENDPATH**/ ?>