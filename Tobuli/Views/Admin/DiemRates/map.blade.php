<div id="diemRateMap" style="height: 350px;"></div>

<script>
    var map;
    var geofences;

    $(document).ready( function() {
        var mapCenter = app.settings.mapCenter;
        if (!Array.isArray(mapCenter) && mapCenter && typeof mapCenter === 'object') {
            mapCenter = [mapCenter.lat || mapCenter[0] || 51.505, mapCenter.lng || mapCenter.lon || mapCenter[1] || -0.09];
        } else if (!Array.isArray(mapCenter)) {
            mapCenter = [51.505, -0.09];
        }
        map = L.map('diemRateMap', {
            zoomControl: false,
            attributionControl: false,
            maxZoom: 18,
        }).setView(mapCenter, app.settings.mapZoom || 13);
        app.maps.init(map);

        geofences = new Geofences();
        geofences.init(map);
        geofences.addMulti({!! json_encode($geofences) !!});

        setTimeout(function () {
            map.invalidateSize();

            @if ($item->geofence)
            geofences.fitBounds({{ $item->geofence->id }});
            geofences.edit({{ $item->geofence->id }});
            @else
            geofences.create();
            @endif
        }, 500);

        $form = $('#diemRateMap').closest('form');

        map.on(L.Draw.Event.CREATED, function (e) {
            formInput($form, 'type').val(e.layerType);
            formInput($form, 'polygon').val(JSON.stringify(  e.layer.getLatLngs()[0] ));
        });

        map.on(L.Draw.Event.EDITVERTEX, function (e) {
            formInput($form, 'type').val('polygon');
            formInput($form, 'polygon').val(JSON.stringify(  e.poly.getLatLngs()[0] ));
        });

        function formInput($form, name) {
            var $input = $('input[name="'+name+'"]', $form);

            if (! $input.length) {
                $input = $('<input name="'+name+'" type="hidden" />');
                $form.append($input);
            }

            return $input;
        }
    });
</script>
