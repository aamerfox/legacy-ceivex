<div class="tab-pane-header">
    <div id="history-form" class="form-horizontal">
        <div class="form-group">
            <label class="col-xs-3 control-label"><?php echo trans('global.device'); ?>:</label>
            <div class="col-xs-9">
                <?php echo Form::select('device_id', [], null, [
                    'class' => 'form-control',
                    'data-live-search' => 'true',
                    'data-ajax' => route('devices.index')
                ]); ?>

            </div>
        </div>

        <div class="form-group">
            <label class="col-xs-3 control-label"><?php echo trans('global.from'); ?>:</label>
            <div class="col-xs-9">
                <div class="input-group">
                    <?php echo Form::text('from_date', $history['start'], ['class' => 'datepicker form-control']); ?>

                    <span class="input-group-btn">
                        <?php echo Form::select('from_time', getSelectTimeRange(), null, ['class' => 'form-control timeselect', 'data-custom-input' => 'true']); ?>

                    </span>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label class="col-xs-3 control-label"><?php echo trans('global.to'); ?>:</label>
            <div class="col-xs-9">
                <div class="input-group">
                    <?php echo Form::text('to_date', $history['end'], ['class' => 'datepicker form-control']); ?>

                    <span class="input-group-btn">
                        <?php echo Form::select('to_time', getSelectTimeRange(), $history['end_time'], ['class' => 'form-control timeselect', 'data-custom-input' => 'true', 'id' => 'ttt']); ?>

                    </span>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="col-xs-12 text-right">
                <a href="javascript:" class="collapsed" data-toggle="collapse" data-target="#history-advanced" data-parent="#history_tab" aria-expanded="false" aria-controls="history-advanced">
                    <?php echo e(trans('global.advanced'), false); ?>

                </a>
            </div>
        </div>

        <div id="history-advanced" class="group-collapse collapse" role="tabpanel" aria-expanded="false" style="height: 0px;">
            <div class="form-group">
                <label class="col-xs-3 control-label"><?php echo e(trans('validation.attributes.stops'), false); ?></label>
                <div class="col-xs-9">
                    <?php echo Form::select('stops', config('tobuli.stops_seconds'), 180, ['class' => 'form-control']); ?>

                </div>
            </div>
            <?php if(config('services.snaptoroad.key')): ?>
            <div class="form-group">
                <label class="col-xs-3 control-label"></label>
                <div class="col-xs-9">
                    <div class="checkbox">
                        <?php echo Form::checkbox('snap_to_road', 1, false); ?>

                        <?php echo Form::label(null, trans('front.snap_to_road')); ?>

                    </div>
                </div>
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label class="col-xs-3 control-label"></label>
                <div class="col-xs-9">
                    <div class="checkbox">
                        <?php echo Form::checkbox('show_invalid', 1, settings('history_show_invalid')); ?>

                        <?php echo Form::label(null, trans('front.show_invalid_coordinates')); ?>

                    </div>
                </div>
            </div>
        </div>

        <div class="input-group">
            <button class="btn btn-primary btn-block" type="button" onclick="app.history.get()"><?php echo trans('front.show_history'); ?></button>
            <span class="input-group-btn">
                <div class="btn-group dropdown">
                    <button class="btn btn-default" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="icon history-export"></i>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a href="javascript:" onclick="app.history.export( 'gsr' )"><?php echo e(trans('front.export_gsr'), false); ?></a></li>
                        <li><a href="javascript:" onclick="app.history.export( 'kml' )"><?php echo e(trans('front.export_kml'), false); ?></a></li>
                        <li><a href="javascript:" onclick="app.history.export( 'gpx' )"><?php echo e(trans('front.export_gpx'), false); ?></a></li>
                        <li><a href="javascript:" onclick="app.history.export( 'csv' )"><?php echo e(trans('front.export_csv'), false); ?></a></li>
                    </ul>
                </div>
                <button class="btn btn-default" type="button" onclick="app.history.clear()">
                    <i class="icon history-clean"></i>
                </button>
            </span>
        </div>
    </div>
</div>
<div class="tab-pane-body">
    <div id="ajax-history"></div>
</div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Objects/tabs/history.blade.php ENDPATH**/ ?>