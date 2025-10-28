<!DOCTYPE html>
<?php /** @var \Tobuli\Reports\Report $report */ ?>
<html lang="<?php echo e(Language::iso(), false); ?>" dir="<?php echo e(Language::dir() == 'rtl' ? 'RTL' : 'LTR', false); ?>" >
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <?php if($report->getFormat() == 'xls' || $report->getFormat() == 'xlsx'): ?>
            <title>Report</title>
        <?php else: ?>
            <title><?php echo e(Appearance::getSetting('server_name'), false); ?></title>
            <style><?php require ( base_path('public/assets/css/report.css') ); ?></style>
            <?php echo $__env->yieldContent('scripts'); ?>
            <?php echo $__env->yieldContent('styles'); ?>
        <?php endif; ?>

    </head>

    <body class="reports">
        <div class="container">
            <?php if($report->getFormat() === 'html' && $report->canUseLogo()): ?>
            <header>
                <div class="header-left">
                    <div class="report-wrap">
                        <div class="report-logo" style="background: none;">
                            <img src="<?php echo e(Appearance::getAssetFileUrl('logo'), false); ?>" class="logo" alt="Logo">
                        </div>
                    </div>
                    <div class="report-curve"></div>
                </div>
                <div class="header-right"></div>
            </header>

            <?php elseif($report->canUseLogo() && Appearance::assetFileExists('logo')): ?>
                <table class="table">
                    <tbody><tr>
                        <td><img src="<?php echo e(Appearance::getAssetFilePath('logo'), false); ?>" class="logo" alt="Logo"></td>
                    </tr></tbody>
                </table>
            <?php endif; ?>

            <?php echo $__env->yieldContent('content'); ?>

        </div>
    </body>
</html><?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/Reports/partials/layout.blade.php ENDPATH**/ ?>