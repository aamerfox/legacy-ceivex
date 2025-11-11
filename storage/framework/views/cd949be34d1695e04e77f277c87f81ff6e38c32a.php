

<?php $__env->startSection('items'); ?>
<div class="tab-content">
    <div class="tab-pane active" id="objects_tab">
        <?php echo $__env->make('Frontend.Objects.tabs.objects', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    </div>
    <?php if(Auth::user()->perm('events', 'view')): ?>
        <div class="tab-pane" id="events_tab">
            <?php echo $__env->make('Frontend.Objects.tabs.events', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>
    <?php endif; ?>
    <div class="tab-pane" id="history_tab">
        <?php echo $__env->make('Frontend.Objects.tabs.history', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    </div>
    <div class="tab-pane" id="alerts_tab">
        <?php echo $__env->make('Frontend.Objects.tabs.alerts', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    </div>

    <?php echo $__env->make('Frontend.Objects.tabs.geofencing', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('Frontend.Objects.tabs.routes', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('Frontend.Objects.tabs.pois', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
</div>
<?php echo $__env->make('Frontend.Objects.partials.deleteObject', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('Frontend.Objects.partials.deleteGeofence', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('Frontend.Objects.partials.deleteRoute', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('Frontend.Objects.partials.deleteAlert', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('Frontend.Objects.partials.deletePoi', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('Frontend.Objects.tools.showPoint', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php echo $__env->make('Frontend.Objects.tools.showAddress', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>

<script>
    function my_account_settings_edit_modal_callback(res) {
        if (res.status == 1)
            window.location.reload();
    }

    function devices_create_modal_callback(res) {
        device_added(res);
    }

    function beacons_create_modal_callback(res) {
        device_added(res);
    }

    function device_added(res) {
        if (res.status == 1) {
            app.notice.success('<?php echo e(trans('front.successfully_added_device'), false); ?>');
            app.devices.loadData(res.id);
            app.devices.list();
        }
    }

    function devices_edit_modal_callback(res) {
        device_edited(res);
    }

    function beacons_edit_modal_callback(res) {
        device_edited(res);
    }

    function device_edited(res) {
        if (res.status == 1) {
            app.notice.success('<?php echo e(trans('front.successfully_updated_device'), false); ?>');

            if (typeof res.deleted != 'undefined') {
                app.devices.remove(res.id);

                $('.history-tab-form .devices_list option[value="' + res.id + '"]').selectpicker('refresh');
            }

            app.devices.loadData(res.id);
            app.devices.list();
        }
    }

    function email_confirmation_edit_modal_callback(res) {
        if (res.status == 1) {
            app.notice.success('<?php echo e(trans('front.successfully_confirmed_email'), false); ?>');
            $('#email_confirmation').hide();
        }
    }

    function my_account_edit_modal_callback(res) {
    if (res.status == 1) {
        app.notice.success('<?php echo e(trans('front.successfully_updated_profile'), false); ?>');
            if (res.email_changed == 1) {
                 $('#email_confirmation').show();
                 $('#email_confirmation a').trigger('click');
            }
        }
    }

    function email_resend_code_modal_callback(res) {
        if (res.status == 1) {
            app.notice.success('<?php echo e(trans('front.activation_email_sent'), false); ?>');
        }
    }

    function events_do_destroy_modal_callback(res) {
        if (res.status == 1) {
            app.events.list();
        }
    }

    function home_view_modal_callback(res) {
        if (res.status == 1) {
            app.homeView.resetSettings();
        }
    }

    function objects_delete_modal_callback(res) {
        if (res.status == 1) {
            $('.history-tab-form .devices_list option[value="' + res.id + '"]').selectpicker('refresh');

            $('#devices_edit').modal('hide');
            $('#beacons_edit').modal('hide');

            app.devices.remove(res.id);

            app.devices.list();
        }
    }

    // Auto-open history tab if query parameters are present (from playback URL)
    // This maintains the existing system behavior - when playback link is clicked from reports,
    // it opens objects.index with query parameters, and this script automatically opens history tab
    (function() {
        // Get URL parameters helper function
        function getUrlParameter(name) {
            name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
            var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
            var results = regex.exec(location.search);
            return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
        }
        
        // Read query parameters
        var deviceId = getUrlParameter('device_id');
        var fromDate = getUrlParameter('from_date');
        var fromTime = getUrlParameter('from_time');
        var toDate = getUrlParameter('to_date');
        var toTime = getUrlParameter('to_time');
        var tab = getUrlParameter('tab');

        // Only proceed if this is a playback request (tab=history and device_id exists)
        if (tab === 'history' && deviceId) {
            // Wait for document ready and app initialization
            $(document).ready(function() {
                var maxAttempts = 50; // Maximum 5 seconds (50 * 100ms)
                var attempts = 0;
                
                // Check if app and history are ready
                var checkAppReady = setInterval(function() {
                    attempts++;
                    
                    // Check if app, history, and openTab are available
                    if (typeof app !== 'undefined' && 
                        typeof app.history !== 'undefined' && 
                        typeof app.openTab === 'function' &&
                        typeof app.history.device === 'function') {
                        
                        clearInterval(checkAppReady);
                        
                        // Wait a bit more for DOM to be fully ready
                        setTimeout(function() {
                            try {
                                var $historyForm = $('#history-form');
                                
                                if ($historyForm.length > 0) {
                                    // Set dates and times in the form (before opening tab)
                                    if (fromDate) {
                                        var $fromDateInput = $historyForm.find('input[name="from_date"]');
                                        if ($fromDateInput.length > 0) {
                                            $fromDateInput.val(fromDate);
                                            // Try to set datepicker if available
                                            try {
                                                if (typeof $fromDateInput.datepicker === 'function') {
                                                    $fromDateInput.datepicker('setDate', fromDate);
                                                }
                                            } catch(e) {
                                                console.log('Datepicker not available for from_date');
                                            }
                                        }
                                    }
                                    
                                    if (fromTime) {
                                        var $fromTimeSelect = $historyForm.find('select[name="from_time"]');
                                        if ($fromTimeSelect.length > 0) {
                                            $fromTimeSelect.val(fromTime).trigger('change');
                                        }
                                    }
                                    
                                    if (toDate) {
                                        var $toDateInput = $historyForm.find('input[name="to_date"]');
                                        if ($toDateInput.length > 0) {
                                            $toDateInput.val(toDate);
                                            // Try to set datepicker if available
                                            try {
                                                if (typeof $toDateInput.datepicker === 'function') {
                                                    $toDateInput.datepicker('setDate', toDate);
                                                }
                                            } catch(e) {
                                                console.log('Datepicker not available for to_date');
                                            }
                                        }
                                    }
                                    
                                    if (toTime) {
                                        var $toTimeSelect = $historyForm.find('select[name="to_time"]');
                                        if ($toTimeSelect.length > 0) {
                                            $toTimeSelect.val(toTime).trigger('change');
                                        }
                                    }
                                    
                                    // Open history tab first
                                    app.openTab('history_tab');
                                    
                                    // Wait a bit for tab to open, then set device
                                    setTimeout(function() {
                                        var $deviceSelect = $historyForm.find('select[name="device_id"]');
                                        
                                        if ($deviceSelect.length > 0 && deviceId) {
                                            // Use the same method as history.js device() function
                                            // This ensures compatibility with the existing system
                                            try {
                                                // Set value first
                                                $deviceSelect.val(deviceId);
                                                
                                                // Try to use selectpicker setValWithAjax if available
                                                if (typeof $deviceSelect.selectpicker === 'function') {
                                                    // Check if setValWithAjax exists
                                                    try {
                                                        $deviceSelect.selectpicker('setValWithAjax', deviceId, function(){
                                                            // After device is loaded via AJAX, trigger history get
                                                            setTimeout(function() {
                                                                if (typeof app.history !== 'undefined' && typeof app.history.get === 'function') {
                                                                    app.history.get();
                                                                }
                                                            }, 500);
                                                        });
                                                    } catch(e) {
                                                        // Fallback: refresh selectpicker and trigger change
                                                        $deviceSelect.selectpicker('refresh');
                                                        $deviceSelect.trigger('change');
                                                        
                                                        // Trigger history get after delay
                                                        setTimeout(function() {
                                                            if (typeof app.history !== 'undefined' && typeof app.history.get === 'function') {
                                                                app.history.get();
                                                            }
                                                        }, 1000);
                                                    }
                                                } else {
                                                    // No selectpicker, just trigger change
                                                    $deviceSelect.trigger('change');
                                                    
                                                    // Trigger history get after delay
                                                    setTimeout(function() {
                                                        if (typeof app.history !== 'undefined' && typeof app.history.get === 'function') {
                                                            app.history.get();
                                                        }
                                                    }, 1500);
                                                }
                                            } catch(e) {
                                                console.error('Error setting device in history form:', e);
                                            }
                                        }
                                    }, 500);
                                    
                                    // Clean URL by removing query parameters (maintains clean URL)
                                    setTimeout(function() {
                                        if (window.history && window.history.replaceState) {
                                            var cleanUrl = window.location.pathname;
                                            window.history.replaceState({}, document.title, cleanUrl);
                                        }
                                    }, 3000);
                                } else {
                                    console.warn('History form not found');
                                }
                            } catch(e) {
                                console.error('Error in playback auto-open:', e);
                            }
                        }, 1500);
                    } else if (attempts >= maxAttempts) {
                        // Timeout reached
                        clearInterval(checkAppReady);
                        console.warn('App initialization timeout - playback may not work correctly');
                    }
                }, 100);
            });
        }
    })();
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('Frontend.Layouts.loged', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Frontend/Objects/index.blade.php ENDPATH**/ ?>