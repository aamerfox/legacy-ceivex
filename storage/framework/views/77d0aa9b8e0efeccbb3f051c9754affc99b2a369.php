<?php /** @var \Tobuli\Entities\Device $item */ ?>
<li id="list-device-<?php echo e($item->id, false); ?>" data-device-id="<?php echo e($item->id, false); ?>">
    <div class="checkbox">
        <input type="checkbox" name="items[<?php echo e($item->id, false); ?>]" value="<?php echo e($item->id, false); ?>" <?php echo e(!empty($item->pivot->active) ? 'checked="checked"' : '', false); ?> onChange="app.devices.active('<?php echo e($item->id, false); ?>', this.checked);"/>
        <label></label>
    </div>
    <div class="name" onClick="app.devices.select(<?php echo e($item->id, false); ?>);">
        <span data-device="name"><?php echo e($item->name, false); ?></span>
        <span data-device="time">
            <?php echo e($item->time, false); ?>

            <?php if($item->isExpiredWithoutExtra() && $item->isPlanAble()): ?>
                <?php if(Auth::User()->perm('custom_device_add', 'view')): ?>
                    <a href="<?php echo route('register.step.create', ['step' => 'plan', 'device_id' => $item->id]); ?>">
                        <?php echo e(trans('front.upgrade'), false); ?>

                    </a>
                <?php else: ?>
                    <a href="javascript:" data-url="<?php echo e(route('device_plans.index', ['device_id' => $item->id]), false); ?>" data-modal="device_plans_index">
                        <?php echo e(trans('front.upgrade'), false); ?>

                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </span>
    </div>
    <div class="details">
        <span data-device="speed"><?php echo e(Formatter::speed()->human($item->getSpeed()), false); ?></span>
        <?php if( ! is_null($item->getEngineStatus())): ?>
        <span data-device="detect_engine" class="<?php echo e($item->getEngineStatus() ? 'on' : 'off', false); ?>"><i class="icon detect_engine"></i></span>
        <?php endif; ?>
        <span data-device="status" style="background-color: <?php echo e($item->getStatusColor(), false); ?>" title="<?php echo e(trans("global.".$item->getStatus()), false); ?>"><?php echo e($item->getStatus(), false); ?></span>

        <div class="btn-group dropleft droparrow"  data-position="fixed">
            <i class="btn icon options" data-toggle="dropdown" data-position="fixed" aria-haspopup="true" aria-expanded="false"></i>
            <ul class="dropdown-menu" >
                <?php if( Auth::User()->perm('history', 'view') ): ?>
                    <li>
                        <a href="javascript:" class="object_show_history" onClick="app.history.device('<?php echo e($item->id, false); ?>', 'last_hour');">
                            <span class="icon last-hour"></span>
                            <span class="text"><?php echo e(trans('front.show_history'), false); ?> (<?php echo e(mb_strtolower(trans('front.last_hour')), false); ?>)</span>
                        </a>
                    </li>
                    <li>
                        <a href="javascript:" class="object_show_history" onClick="app.history.device('<?php echo e($item->id, false); ?>', 'today');">
                            <span class="icon today"></span>
                            <span class="text"><?php echo e(trans('front.show_history'), false); ?> (<?php echo e(mb_strtolower(trans('front.today')), false); ?>)</span>
                        </a>
                    </li>
                    <li>
                        <a href="javascript:" class="object_show_history" onClick="app.history.device('<?php echo e($item->id, false); ?>', 'yesterday');">
                            <span class="icon yesterday"></span>
                            <span class="text"><?php echo e(trans('front.show_history'), false); ?> (<?php echo e(mb_strtolower(trans('front.yesterday')), false); ?>)</span>
                        </a>
                    </li>
                <?php endif; ?>

                <li>
                    <a href="javascript:" data-url="<?php echo e(route('devices.follow_map', [$item->id]), false); ?>" data-id="<?php echo e($item->id, false); ?>" onClick="app.devices.follow(<?php echo e($item->id, false); ?>);" data-name="<?php echo e(trans('front.follow').' ('.$item['name'].')', false); ?>">
                        <span class="icon follow"></span>
                        <span class="text"><?php echo e(trans('front.follow'), false); ?></span>
                    </a>
                </li>

                <?php if( Auth::User()->perm('send_command', 'view') ): ?>
                    <li>
                        <a href="javascript:" data-url="<?php echo e(route('send_command.create'), false); ?>" data-modal="send_command" data-id="<?php echo e($item->id, false); ?>">
                            <span class="icon send-command"></span>
                            <span class="text"><?php echo e(trans('front.send_command'), false); ?></span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if( Auth::User()->perm('devices', 'edit') ): ?>
                    <li>
                        <a href="javascript:" data-url="<?php echo e(route('devices.edit', [$item->id, 0]), false); ?>" data-modal="devices_edit">
                            <span class="icon edit"></span>
                            <span class="text"><?php echo e(trans('global.edit'), false); ?></span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if(  Auth::User()->perm('chat', 'view') && $item->canChat()): ?>
                <li>
                    <a href="javascript:" class="chat_device" data-url="<?php echo e(route('chat.init', [$item->id, 'device', 1]), false); ?>">
                        <span class="icon icon-fa fa-comments-o"></span>
                        <span class="text"><?php echo e(trans('front.chat'), false); ?></span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if(Auth::User()->perm('sharing', 'view')): ?>
                <li>
                    <a href="javascript:" data-url="<?php echo e(route('sharing.index', ['devices_id' => $item->id]), false); ?>" data-modal="device_sharing">
                        <span class="icon sharing"></span>
                        <span class="text"><?php echo e(trans('front.sharing'), false); ?></span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if(Auth::User()->perm('checklist_qr_code', 'view')): ?>
                <li>
                    <a href="javascript:" data-url="<?php echo e(route('checklist.qr_code_preview', ['device_id' => $item->id]), false); ?>" data-modal="device_qr_code">
                        <span class="icon qrcode"></span>
                        <span class="text"><?php echo e(trans('front.checklist_qr_code'), false); ?></span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if(! empty($item->sim_number) && Auth::User()->able('configure_device')): ?>
                <li>
                    <a href="javascript:" data-url="<?php echo e(route('device_config.index', ['device_id' => $item->id]), false); ?>" data-modal="device_config">
                        <span class="icon devices"></span>
                        <span class="text"><?php echo e(trans('front.device_configuration'), false); ?></span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if(Auth::user()->perm('call_actions', 'edit') && Auth::user()->perm('events', 'view')): ?>
                <li>
                    <a href="javascript:" data-url="<?php echo e(route('call_actions.create', ['device_id' => $item->id]), false); ?>" data-modal="call_action_create">
                        <span class="icon call_action"></span>
                        <span class="text"><?php echo e(trans('front.call_action'), false); ?></span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if($item->isPlanAble()): ?>
                    <li>
                        <?php if(Auth::User()->perm('custom_device_add', 'view')): ?>
                        <a href="<?php echo route('register.step.create', ['step' => 'plan', 'device_id' => $item->id]); ?>">
                        <?php else: ?>
                        <a href="javascript:" data-url="<?php echo e(route('device_plans.index', ['device_id' => $item->id]), false); ?>" data-modal="device_plans_index">
                        <?php endif; ?>
                            <span class="icon icon-fa fa-money"></span>
                            <span class="text"><?php echo e(trans('admin.device_plans'), false); ?></span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if( Auth::User()->perm('alerts', 'view') ): ?>
                    <li>
                        <a href="javascript:" data-url="<?php echo e(route('device.alerts.index', ['device_id' => $item->id]), false); ?>" data-modal="device_alerts_index">
                            <span class="icon alerts"></span>
                            <span class="text"><?php echo e(trans('front.device_alerts'), false); ?></span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if(Auth::User()->perm('device_route_types', 'view') ): ?>
                    <li>
                        <a href="javascript:" data-url="<?php echo e(route('device_route_type.show', ['device_id' => $item->id]), false); ?>" data-modal="device_route_type_show">
                            <span class="icon route_type"></span>
                            <span class="text"><?php echo e(trans('front.route_types'), false); ?></span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if(Auth::User()->perm('devices', 'edit') && $item->app_uuid ): ?>
                    <li>
                        <a href="<?php echo e(route("devices.do_reset_app_uuid", $item->id), false); ?>">
                            <span class="icon unlock"></span>
                            <span class="text"><?php echo e(trans('front.reset_app_uuid'), false); ?></span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if( Auth::User()->perm('camera', 'view') && $item->isGeneral() ): ?>
                    <li>
                        <a href="javascript:"
                           data-url="<?php echo e(route('device_media.create', ['search_phrase' => $item->imei, 'device_id' => $item->id]), false); ?>"
                           data-modal="camera_photos"
                           role="button"
                        >
                            <span class="icon camera"></span>
                            <span class="text"><?php echo trans('front.camera'); ?></span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</li>
<?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Objects/item.blade.php ENDPATH**/ ?>