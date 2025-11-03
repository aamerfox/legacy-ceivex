<div class="tab-pane-header">
    <div class="form">
        <div class="input-group">
            <div class="form-group search">
                <?php echo Form::text('search', null, ['class' => 'form-control', 'placeholder' => trans('front.search'), 'autocomplete' => 'off']); ?>

            </div>
            <span class="input-group-btn">
                
                <?php /*
                <button class="btn btn-primary" type="button"  data-url="{!! \Tobuli\Lookups\Tables\DevicesLookupTable::route('index') !!}" data-modal="devices_lookup">
                    <i class="icon lookup"></i>
                </button>
                */ ?>


                <?php if( config('addon.object_filter') ): ?>
                <a class="btn btn-default" href="javascript:" data-url="<?php echo e(route('objects.sidebar.filters'), false); ?>" data-modal="device_sidebar_filter">
                    <i class="icon filter"></i>
                </a>
                <?php endif; ?>

                <?php if( settings('plugins.object_listview.status') && Auth::User()->perm('devices', 'view') ): ?>
                    <a href="<?php echo e(route('objects.listview'), false); ?>" class="btn btn-primary" target="_blank">
                        <i class="icon list"></i>
                    </a>
                <?php endif; ?>

                <?php if(Auth::User()->perm('custom_device_add', 'view')): ?>
                    <a class="btn btn-primary" href="<?php echo route('register.step.create', 'device'); ?>">
                        <i class="icon add"></i>
                    </a>
                <?php else: ?>
                    <?php
                        $actions = [];
                        if (Auth::User()->perm('devices', 'edit')) {
                            $actions[] = [
                               'url' => route('devices.create'),
                               'modal' => 'devices_create',
                               'title' => trans('front.devices'),
                            ];
                        }
                        if (settings('plugins.beacons.status') && Auth::User()->perm('beacons', 'edit')) {
                            $actions[] = [
                               'url' => route('beacons.create'),
                               'modal' => 'beacons_create',
                               'title' => trans('front.beacons'),
                            ];
                        }
                    ?>

                    <div class="btn-group" id="device_add_btn">
                    <?php if(count($actions) > 1): ?>
                            <button class="btn btn-primary dropdown-toggle" data-toggle="dropdown">
                                <i class="icon add"></i>
                            </button>
                            <ul class="dropdown-menu pull-left">
                                <?php $__currentLoopData = $actions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li>
                                    <a href="javascript:" data-url="<?php echo e($action['url'], false); ?>" data-modal="<?php echo e($action['modal'], false); ?>">
                                        <?php echo e($action['title'], false); ?>

                                    </a>
                                </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>

                    <?php elseif(count($actions) > 0): ?>
                        <button class="btn btn-primary"
                                type="button"
                                data-url="<?php echo e($actions[0]['url'], false); ?>"
                                data-modal="<?php echo e($actions[0]['modal'], false); ?>">
                            <i class="icon add"></i>
                        </button>
                    <?php endif; ?>
                    </div>
                <?php endif; ?>
            </span>
        </div>
    </div>
</div>

<div class="tab-pane-body">
    <div id="ajax-items"></div>
</div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Objects/tabs/objects.blade.php ENDPATH**/ ?>