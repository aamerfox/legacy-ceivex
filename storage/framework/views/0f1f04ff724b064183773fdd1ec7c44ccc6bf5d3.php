<div class="widget widget-camera" id="widget-camera">
<?php if(!empty($images) || !empty($deviceImage)): ?>
    <div class="widget-heading">
        <div class="widget-title">
            <i class="icon camera"></i> <?php echo e(trans('front.cameras'), false); ?>

        </div>
    </div>
    <div class="widget-body">
        <?php if(!empty($deviceImage)): ?>
            <a class="camera-image" href="<?php echo e(route('device_media.display_image', [$device->id, $deviceImage->name]), false); ?>" target="_blank">
                <img class="image" src="<?php echo e(route('device_media.display_image', [$device->id, $deviceImage->name]), false); ?>">
            </a>
        <?php endif; ?>

        <?php $__currentLoopData = $images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $camera_id => $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a class="camera-image" href="<?php echo e(route('device_media.display_camera_image', [$camera_id, $image['image']->name]), false); ?>" target="_blank">
                <span class="name"><?php echo e($image['camera_name'], false); ?></span>
                <img class="image" src="<?php echo e(route('device_media.display_camera_image', [$camera_id, $image['image']->name]), false); ?>">
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>
</div>
<?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/Widgets/camera.blade.php ENDPATH**/ ?>