<!DOCTYPE html>
<html lang="<?php echo e(Language::iso(), false); ?>">
<head>
    <?php echo $__env->make('Frontend.Layouts.partials.head', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->yieldContent('styles'); ?>
</head>
<body>

<div id="header">
    <nav class="navbar navbar-main">
        <div class="container-fluid">
            <div class="navbar-header">
                <?php if( Appearance::assetFileExists('logo') ): ?>
                    <a class="navbar-brand" href="/" title="<?php echo e(Appearance::getSetting('server_name'), false); ?>"><img src="<?php echo e(Appearance::getAssetFileUrl('logo'), false); ?>"></a>
                <?php endif; ?>
            </div>

            <ul class="nav navbar-nav navbar-right">

                <?php echo $__env->yieldContent('header-menu-items'); ?>

                <li class="dropdown">
                    <a href="javascript:" class="dropdown-toggle" role="button" id="dropMyAccount" data-toggle="dropdown" rel="tooltip" data-placement="bottom" title="<?php echo trans('front.my_account'); ?>">
                        <span class="icon account"></span>
                        <span class="text"><?php echo trans('front.my_account'); ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-right" role="menu" aria-labelledby="dropMyAccount">
                        <li>
                            <a href="javascript:" data-url="<?php echo e(route('subscriptions.index'), false); ?>" data-modal="subscriptions_edit">
                                <span class="icon membership"></span>
                                <span class="text"><?php echo trans('front.subscriptions'); ?></span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo route('logout'); ?>">
                                <span class="icon logout"></span>
                                <span class="text"><?php echo trans('global.log_out'); ?></span>
                            </a>
                        </li>
                    </ul>
                </li>
                <li class="language-selection">
                    <a href="javascript:" data-url="<?php echo e(route('languages.index'), false); ?>" data-modal="language-selection">
                        <span class="icon">
                            <img src="<?php echo e(Language::flag(), false); ?>" alt="Language" class="img-thumbnail">
                        </span>
                        <span class="text"><?php echo trans('global.language'); ?></span>
                    </a>
                </li>
            </ul>

        </div>
    </nav>
</div>

<div class="content">
    <div class="container-fluid">
        <?php echo $__env->yieldContent('content'); ?>
    </div>
</div>

<?php echo $__env->make('Frontend.Layouts.partials.trans', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<?php echo $__env->yieldContent('self-scripts'); ?>

<script src="<?php echo e(asset_resource('assets/js/core.js'), false); ?>" type="text/javascript"></script>
<script src="<?php echo e(asset_resource('assets/js/app.js'), false); ?>" type="text/javascript"></script>

<?php echo $__env->yieldContent('scripts'); ?>

</body>
</html><?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/Layouts/default.blade.php ENDPATH**/ ?>