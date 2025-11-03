<?php if(Auth::check()): ?>
    <?php $__currentLoopData = Auth::user()->topBars(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $topBar): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="banner" id="banner-<?php echo e($topBar->id, false); ?>">
            <?php echo $topBar->content; ?>

        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <?php $__currentLoopData = Auth::user()->filteredUnreadNotifications(['data.position' => 'top']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $notification): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="banner" id="banner-<?php echo e($notification->data['id'], false); ?>">
            <?php echo $notification->data['title']; ?>

        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>
<?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Popups/index_banners_top.blade.php ENDPATH**/ ?>