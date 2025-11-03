<?php
$widgets = getActingUser()->getSettings('widgets');

if (empty($widgets) || $widgets['default']) {
    $widgets = settings('widgets');
}
?>

<?php if( ! empty($widgets['status']) && ! empty($widgets['list']) ): ?>
    <div id="widgets" style="display: none;">
        <a class="btn-collapse" onclick="app.changeSetting('toggleWidgets');"><i></i></a>

        <div class="widgets-content">
            <?php $__currentLoopData = $widgets['list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $widget): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(!config("lists.widgets.$widget")): ?>
                    <?php continue; ?>
                <?php endif; ?>

                <?php echo $__env->make('Frontend.Widgets.'.$widget, \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Widgets/index.blade.php ENDPATH**/ ?>