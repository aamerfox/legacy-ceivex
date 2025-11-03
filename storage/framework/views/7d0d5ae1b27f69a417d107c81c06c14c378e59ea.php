<!DOCTYPE html>
<html lang="<?php echo e(Language::iso(), false); ?>">
<head>
    <?php echo $__env->make('Frontend.Layouts.partials.head', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->yieldContent('styles'); ?>
</head>

<body style="overflow: hidden;">

<?php echo $__env->make('Frontend.Popups.index_banners_top', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('Frontend.Layouts.partials.loading', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('Frontend.Layouts.partials.header', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<div id="sidebar" class="sidebar left">

    <a class="btn-collapse" onclick="app.changeSetting('toggleSidebar');"><i></i></a>

    <div class="sidebar-content">
        <ul class="nav nav-tabs nav-default">
            <li role="presentation" class="active">
                <a href="#objects_tab" type="button" data-toggle="tab"><?php echo trans('front.objects'); ?></a>
            </li>
            <?php if(Auth::user()->perm('events', 'view')): ?>
                <li role="presentation">
                    <a href="#events_tab" type="button" data-toggle="tab"><?php echo trans('front.events'); ?></a>
                </li>
            <?php endif; ?>
            <li role="presentation">
                <a href="#history_tab" type="button" data-toggle="tab"><?php echo trans('front.history'); ?></a>
            </li>
            
            <li role="presentation" class="hidden"><a href="#alerts_tab" data-toggle="tab"></a></li>
            <li role="presentation" class="hidden"><a href="#geofencing_tab" data-toggle="tab"></a></li>
            <li role="presentation" class="hidden"><a href="#geofencing_create" data-toggle="tab"></a></li>
            <li role="presentation" class="hidden"><a href="#geofencing_edit" data-toggle="tab"></a></li>
            <li role="presentation" class="hidden"><a href="#routes_tab" data-toggle="tab"></a></li>
            <li role="presentation" class="hidden"><a href="#routes_create" data-toggle="tab"></a></li>
            <li role="presentation" class="hidden"><a href="#routes_edit" data-toggle="tab"></a></li>
            <li role="presentation" class="hidden"><a href="#pois_tab" data-toggle="tab"></a></li>
            <li role="presentation" class="hidden"><a href="#pois_create" data-toggle="tab"></a></li>
            <li role="presentation" class="hidden"><a href="#pois_edit" data-toggle="tab"></a></li>
        </ul>

        <?php echo $__env->yieldContent('items'); ?>
    </div>
</div>

<div id="mapWrap">
    <div id="map"></div>
    <div id="map-controls" class="map-controls top-right">
        <div>
            <div class="btn-group-vertical" role="group">
                <button type="button" class="btn" onclick="app.mapFull();">
                    <span class="icon map-expand"></span>
                </button>
            </div>
        </div>

        <div id="map-controls-tile">
            <div class="btn-group-vertical" data-position="fixed" role="group">
                <button type="button" class="btn" onClick="$('.leaflet-control-layers').toggleClass('leaflet-control-layers-expanded');">
                    <span class="icon map-change"></span>
                </button>
            </div>
        </div>

        <div>
            <div class="btn-group-vertical" role="group">
                <button type="button" class="btn" onclick="app.zoomIn();"><span class="icon zoomIn"></span></button>
                <button type="button" class="btn" onclick="app.zoomOut();"><span class="icon zoomOut"></span></button>
            </div>
        </div>

        <?php if(auth()->user()->perm('home_view', 'view')): ?>
            <div>
                <button type="button" class="btn" onClick="app.homeView.show();">
                    <span class="icon point"></span>
                </button>
            </div>
        <?php endif; ?>

        <div id="map-controls-layers">
            <div class="btn-group-vertical" role="group" data-toggle="buttons">
                <label class="btn">
                    <input id="clusterDevice" type="checkbox" autocomplete="off" onchange="app.changeSetting('clusterDevice', this.checked);">
                    <span class="icon group-devices"></span>
                </label>
                <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.fit_objects'); ?>">
                    <input id="fitBounds" type="checkbox" autocomplete="off" onchange="app.devices.toggleFitBounds(this.checked);">
                    <span class="icon fitBounds"></span>
                </label>
                <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.objects'); ?>">
                    <input id="showDevice" type="checkbox" autocomplete="off" onchange="app.changeSetting('showDevice', this.checked);">
                    <span class="icon devices"></span>
                </label>
                <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.geofences'); ?>">
                    <input id="showGeofences" type="checkbox" autocomplete="off" onchange="app.changeSetting('showGeofences', this.checked);">
                    <span class="icon geofences"></span>
                </label>
                <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.routes'); ?>">
                    <input id="showRoutes" type="checkbox" autocomplete="off" onchange="app.changeSetting('showRoutes', this.checked);">
                    <span class="icon routes"></span>
                </label>
                <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.poi'); ?>">
                    <input id="showPoi" type="checkbox" autocomplete="off" onchange="app.changeSetting('showPoi', this.checked);">
                    <span class="icon poi"></span>
                </label>
                <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.show_names'); ?>">
                    <input id="showNames" type="checkbox" autocomplete="off" onchange="app.changeSetting('showNames', this.checked);">
                    <span class="icon show-name"></span>
                </label>
                <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.show_tails'); ?>">
                    <input id="showTail" type="checkbox" autocomplete="off" onchange="app.changeSetting('showTail', this.checked);">
                    <span class="icon show-tail"></span>
                </label>
                <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.live_traffic'); ?>">
                    <input id="showTraffic" type="checkbox" autocomplete="off" onchange="app.changeSetting('showTraffic', this.checked);">
                    <span class="icon traffic"></span>
                </label>

                <?php if(auth()->user()->able('flights_info')): ?>
                    <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.live_aircraft'); ?>">
                        <input id="showAircraft" type="checkbox" autocomplete="off" onchange="app.changeSetting('showAircraft', this.checked);">
                        <span class="fa fa-plane"></span>
                    </label>
                <?php endif; ?>

                <?php if(config('addon.html_geolocation')): ?>
                    <button type="button" class="btn" onclick="app.getMyLocation();"><span class="icon icon-fa fa-dot-circle-o"></span></button>
                <?php endif; ?>
            </div>
        </div>

        <div id="history-control-layers" style="display: none;">
            <div class="btn-group-vertical" role="group" data-toggle="buttons">
                <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.route'); ?>">
                    <input id="showHistoryRoute" type="checkbox" autocomplete="off" onchange="app.changeSetting('showHistoryRoute', this.checked);">
                    <span class="icon routes"></span>
                </label>
                <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.arrows'); ?>">
                    <input id="showHistoryArrow" type="checkbox" autocomplete="off" onchange="app.changeSetting('showHistoryArrow', this.checked);">
                    <span class="icon device"></span>
                </label>
                <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.stops'); ?>">
                    <input id="showHistoryStop" type="checkbox" autocomplete="off" onchange="app.changeSetting('showHistoryStop', this.checked);">
                    <span class="icon parking"></span>
                </label>
                <label class="btn" data-toggle="tooltip" data-placement="left" title="<?php echo trans('front.events'); ?>">
                    <input id="showHistoryEvent" type="checkbox" autocomplete="off" onchange="app.changeSetting('showHistoryEvent', this.checked);">
                    <span class="icon event"></span>
                </label>
            </div>
        </div>
    </div>
</div>

<a class="ajax-popup-link hidden"></a>
<input id="upload_file" type="file" style="display: none;" onchange=""/>

<?php echo $__env->make('Frontend.Layouts.partials.trans', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<?php echo $__env->yieldContent('self-scripts'); ?>

<script src="<?php echo e(asset_resource('assets/js/core.js'), false); ?>" type="text/javascript"></script>
<script src="<?php echo e(asset_resource('assets/js/app.js'), false); ?>" type="text/javascript"></script>

<div id="bottombar">
    <?php echo $__env->make('Frontend.History.bottom', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('Frontend.Widgets.index', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
</div>

<div id="conversations"></div>


<script type="text/javascript">
    var handlers = L.drawLocal.draw.handlers;
    handlers.polygon.tooltip.start = '<?php echo e(trans('front.click_to_start_drawing_shape'), false); ?>';
    handlers.polygon.tooltip.cont = '<?php echo e(trans('front.click_to_continue_drawing_shape'), false); ?>';
    handlers.polygon.tooltip.end = '<?php echo e(trans('front.click_first_point_to_close_this_shape'), false); ?>';
    handlers.polyline.error = '<?php echo e(trans('front.shape_edges_cannot_cross'), false); ?>';
    handlers.polyline.tooltip.start = '<?php echo e(trans('front.click_to_start_drawing_line'), false); ?>';
    handlers.polyline.tooltip.cont = '<?php echo e(trans('front.click_to_continue_drawing_line'), false); ?>';
    handlers.polyline.tooltip.end = '<?php echo e(trans('front.click_last_point_to_finish_line'), false); ?>';

    handlers.circle.radius = '<?php echo e(trans('front.radius'), false); ?>';
    handlers.circle.tooltip.start = '<?php echo e(trans('front.click_and_drag_to_draw_shape'), false); ?>';
    handlers.simpleshape.tooltip.end = '<?php echo e(trans('front.release_mouse_to_finish_drawing'), false); ?>';
</script>

<?php echo $__env->yieldContent('scripts'); ?>
<?php echo $__env->make('Frontend.Layouts.partials.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<script type="text/javascript">
    $(window).on("load", function() {
        app.init();
        <?php if($dashboard): ?>
            app.dashboard.init();
        <?php endif; ?>
    });
</script>

<div class="modal" id="js-confirm-link" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-body">
                loading
            </div>
            <div class="modal-footer" style="margin-top: 0">
                <button type="button" value="confirm" class="btn btn-primary btn-main submit js-confirm-link-yes"><?php echo e(trans('admin.confirm'), false); ?></button>
                <button type="button" value="cancel" class="btn btn-default" data-dismiss="modal"><?php echo e(trans('admin.cancel'), false); ?></button>
            </div>
        </div>
    </div>
</div>

<?php echo $__env->make('Frontend.Popups.index', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
</body>
</html><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Layouts/loged.blade.php ENDPATH**/ ?>