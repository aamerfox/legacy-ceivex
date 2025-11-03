<?php if(Auth::check()): ?>
    <?php $__currentLoopData = Auth::user()->filteredUnreadNotifications(['!data.position' => 'top']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $notification): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="modal-popup fade <?php echo $notification->data['position']; ?>" id="popup<?php echo e($notification->id, false); ?>" tabindex="-1" role="dialog" data-modaloverflow="true" data-backdrop="false">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <?php if( ! empty($notification->data['title']) ): ?>
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <div class="modal-title"><?php echo $notification->data['title']; ?></div>
                    </div>
                    <?php else: ?>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    <?php endif; ?>

                    <div class="modal-body">
                        <?php echo $notification->data['content']; ?>

                    </div>
                </div>
            </div>
        </div>

        <script>
            $(window).on("load", function() {
                setTimeout(function(){
                    $('#popup<?php echo e($notification->id, false); ?>').modal('show');
                }, 5000);
            });
        </script>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>
<?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Popups/index.blade.php ENDPATH**/ ?>