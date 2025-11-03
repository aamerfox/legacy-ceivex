<?php if(empty($action['actions'])): ?>
<li>
    <?php if(empty($action['modal'])): ?>
        <a href="<?php echo e($action['url'], false); ?>" <?php if( ! empty($action['onClick'])): ?> onclick="<?php echo e($action['onClick'], false); ?>" <?php endif; ?>>
            <?php if (! (empty($action['icon']))): ?>
                <i class="icon <?php echo e($action['icon'], false); ?>"></i>
            <?php endif; ?>
            <?php echo e($action['title'], false); ?>

        </a>
    <?php else: ?>
        <a href="javascript:" data-modal="<?php echo e($action['modal'], false); ?>"
           data-url="<?php echo e($action['url'], false); ?>">
            <?php if (! (empty($action['icon']))): ?>
                <i class="icon <?php echo e($action['icon'], false); ?>"></i>
            <?php endif; ?>
            <?php echo e($action['title'], false); ?>

        </a>
    <?php endif; ?>
</li>
<?php else: ?>
 <li class="dropdown dropdown-submenu">
     <a href="javascript:">
         <?php if (! (empty($action['icon']))): ?>
             <i class="icon <?php echo e($action['icon'], false); ?>"></i>
         <?php endif; ?>
         <?php echo e($action['title'], false); ?>

         <span class="caret"></span>
     </a>
     <ul class="dropdown-menu">
         <?php $__currentLoopData = $action['actions']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
             <?php echo $__env->make('front::Lookup.partials.action', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
         <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
     </ul>
 </li>
<?php endif; ?>
<?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Frontend/Lookup/partials/action.blade.php ENDPATH**/ ?>