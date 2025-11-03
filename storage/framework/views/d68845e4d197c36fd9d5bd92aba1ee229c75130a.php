<div class="widget widget-sensor-graph" id="widget-fuel-graph" >
    <div class="widget-heading">
        <div class="widget-title">
            <i class="icon fuel_tank"></i> <?php echo e(trans('front.fuel'), false); ?>

        </div>
    </div>

    <div class="widget-body">
        <?php if(empty($data)): ?>
            <div class="widget-empty" style="display: block">
                <p><?php echo e($error ?? '', false); ?></p>
            </div>
        <?php else: ?>
            <?php $__currentLoopData = $data; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sensor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div id="sensor-graph-<?php echo e($sensor['id'], false); ?>" class="sensor-graph"></div>
            <script>
                options.yaxis.tickFormatter = function(value, axis) {
                    return value.toFixed(axis.tickDecimals) + '<?php echo $sensor['unit']; ?>';
                };
                var graph_items = [];
                $.each(<?php echo json_encode($sensor['values']); ?>, function(index, value) {
                    var date = moment.unix(value.t).toDate().getTime();
                    graph_items.push([date, value.v, 0, index]);
                });
                plots['<?php echo e($sensor['id'], false); ?>'] = $.plot("#sensor-graph-<?php echo e($sensor['id'], false); ?>", [graph_items], options);
            </script>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
    </div>

    <script>
        var plots = {};
        var options = {
            colors: ["rgba(76, 84, 84, 1)"],
            lines: {
                show: true,
                lineWidth: 1.5,
                lineColor: 'red',
                fill: true,
                fillColor: "rgba(76, 84, 84, 0.4)"
            },
            xaxis: {
                minTickSize: [30, "minute"],
                mode: 'time',
                twelveHourClock: app.settings.timeFormat.includes(' A')
            },
            yaxis: {
                tickFormatter: function(value, axis) { return value.toFixed(axis.tickDecimals) + 'L'; },
                minTickSize: 1,
                tickDecimals: 0,
                zoomRange: false
            },
            grid: {
                color: "#999999",
                margin: {
                    top: 0,
                    left: 0,
                    bottom: 0,
                    right: 5
                },
                hoverable: false,
                borderWidth: 1,
                borderColor: '#DDDDDD'
            }
        };
    </script>
</div><?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/Widgets/fuel_graph.blade.php ENDPATH**/ ?>