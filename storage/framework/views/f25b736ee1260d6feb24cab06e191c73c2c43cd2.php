<?php $__empty_1 = true; $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <div class="group" data-toggle="multiCheckbox" >
        <div class="group-heading">
            <div class="checkbox">
                <?php echo Form::checkbox(null, $group['id'], $group['active'], ['data-toggle' => 'checkbox']); ?>

                <label></label>
            </div>

            <div class="group-title <?php echo e($group['open'] ? '' : 'collapsed', false); ?>" data-toggle="collapse" data-target="#device-group-<?php echo e($group['id'], false); ?>" data-parent="#objects_tab" aria-expanded="<?php echo e($group['open'] ? 'true' : 'false', false); ?>" aria-controls="device-group-<?php echo e($group['id'], false); ?>">
                <?php echo e($group['title'], false); ?> <span class="count"><?php echo e($group['count'], false); ?></span>
            </div>

            <div class="btn-group">
                <?php if($group['id']): ?>
                    <i class="btn icon options" data-url="<?php echo e(route('devices_groups.edit', $group['id']), false); ?>" data-modal="devices_groups_edit"></i>
                <?php else: ?>
                    <i class="btn icon options" data-url="<?php echo e(route('devices_groups.create'), false); ?>" data-modal="devices_groups_create"></i>
                <?php endif; ?>
            </div>
        </div>

        <div id="device-group-<?php echo e($group['id'], false); ?>" class="group-collapse collapse <?php echo e(! $group['open'] ? '' : 'in', false); ?>" data-id="<?php echo e($group['id'], false); ?>" role="tabpanel" aria-expanded="<?php echo e($group['open'] ? 'true' : 'false', false); ?>">
            <div class="group-body">
                <?php if(($group['open'])): ?>
                    <?php echo $__env->make('front::Objects.items', ['items' => $group['items']], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php else: ?>
                    <div data-toggle="scroll" data-parent=".tab-pane-body" data-url="<?php echo e($group['next'], false); ?>"></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <p class="no-results"><?php echo trans('front.no_devices'); ?></p>
<?php endif; ?>

<?php if($groups->nextPageUrl()): ?>
    <div data-toggle="scroll" data-parent=".tab-pane-body" data-url="<?php echo e($groups->nextPageUrl(), false); ?>"></div>
<?php endif; ?><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Objects/groups.blade.php ENDPATH**/ ?>