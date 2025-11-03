<?php if(!empty($events)): ?>
    <?php /** @var \Tobuli\Entities\Event $item */ ?>
    <?php $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr data-event-id="<?php echo $item->id; ?>" onClick="app.events.select(<?php echo $item->id; ?>);">
            <td>
                <div class="row">
                    <div class="col-xs-3 datetime">
                        <span class="time"><?php echo e(Formatter::date()->human($item->time), false); ?></span>
                        <span class="date"><?php echo e(Formatter::dtime()->human($item->time), false); ?></span>
                    </div>

                    <div class="col-xs-4">
                        <?php echo e($item->device->name ?? '', false); ?>

                    </div>
                    <div class="col-xs-5">
                        <?php echo e($item->title, false); ?>

                    </div>
                </div>

                <?php if(settings('plugins.event_section_address.status')): ?>
                    <div class="row">
                        <div class="col-sm-12">
                            <span data-device="address" data-lat="<?php echo e($item->latitude, false); ?>" data-lng="<?php echo e($item->longitude, false); ?>"></span>
                        </div>
                    </div>
                <?php endif; ?>
            </td>
            <td>
                <?php
                    $eventActions = [
                        'delete' => Auth::user()->can('remove', $item),
                        'edit_alert' => $item->alert ? Auth::user()->can('edit', $item->alert) : false,
                        'create_call_action' => Auth::user()->perm('call_actions', 'edit') && Auth::user()->perm('events', 'view'),
                    ]
                ?>

                <?php if(array_filter($eventActions)): ?>
                <div class="btn-group dropleft droparrow"  data-position="fixed">
                    <i class="btn icon options" data-toggle="dropdown" data-position="fixed" aria-haspopup="true" aria-expanded="false"></i>
                    <ul class="dropdown-menu">
                        <?php if($eventActions['edit_alert']): ?>
                            <li>
                                <a href="javascript:;" data-url="<?php echo e(route('alerts.edit', $item->alert_id), false); ?>" data-modal="alerts_edit">
                                    <span class="icon event"></span>
                                    <span class="text"><?php echo e(trans('global.alert'), false); ?></span>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if($eventActions['create_call_action']): ?>
                            <li>
                                <a href="javascript:" data-url="<?php echo e(route('call_actions.create', ['device_id' => $item->device_id, 'event_id' => $item->id]), false); ?>" data-modal="call_action_create">
                                    <span class="icon call_action"></span>
                                    <span class="text"><?php echo e(trans('front.call_action'), false); ?></span>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if($eventActions['delete']): ?>
                            <li>
                                <a href="javascript:;" data-url="<?php echo e(route('events.do_destroy', ['id' => $item->id]), false); ?>" data-modal="events_do_destroy">
                                    <span class="icon delete"></span>
                                    <span class="text"><?php echo e(trans('global.delete'), false); ?></span>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </td>
            <?php
                $arr = $item->toArray();
                $arr['time'] = Formatter::time()->human($item->time);
                unset($arr['geofence'], $arr['device'], $arr['alert'], $arr['poi']);
                if (isset($item->device) ?  : '')
                    $arr['device']['name'] = $item->device->name;
                if (isset($item->geofence->name) ?  : '')
                    $arr['geofence']['name'] = $item->geofence->name;
            ?>
            <script>app.events.add(<?php echo json_encode($arr); ?>);</script>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php if(method_exists($events, 'nextPageUrl') && $events->nextPageUrl()): ?>
        <tr data-toggle="scroll" data-parent=".tab-pane-body" data-url="<?php echo e($events->nextPageUrl(), false); ?>">
            <td colspan="2"></td>
        </tr>
    <?php endif; ?>
<?php else: ?>
    <tr>
        <td class="no-data"><?php echo trans('front.no_events'); ?></td>
    </tr>
<?php endif; ?>
<?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Frontend/Events/index.blade.php ENDPATH**/ ?>