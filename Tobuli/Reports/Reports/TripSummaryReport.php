<?php

namespace Tobuli\Reports\Reports;

use Carbon\Carbon;
use Formatter;
use Illuminate\Support\Facades\DB;
use Tobuli\Entities\DeviceGroup;
use Tobuli\Entities\Event;
use Tobuli\History\Actions\Distance;
use Tobuli\History\Actions\Drivers;
use Tobuli\History\Actions\DriveStop;
use Tobuli\History\Actions\Duration;
use Tobuli\History\Actions\EngineHours;
use Tobuli\History\Actions\Fuel;
use Tobuli\History\Actions\Odometer;
use Tobuli\History\Actions\OverspeedStatic;
use Tobuli\History\Actions\Speed;
use Tobuli\History\Group;
use Tobuli\Reports\DeviceHistoryReport;

class TripSummaryReport extends DeviceHistoryReport
{
    const TYPE_ID = 101;

    protected $disableFields = ['geofences', 'show_addresses', 'zones_instead', 'speed_limit'];

    public function typeID()
    {
        return self::TYPE_ID;
    }

    public function title()
    {
        return trans('front.trip_summary_report');
    }

    protected function getActionsList()
    {
        return [
            DriveStop::class,
            Duration::class,
            Distance::class,
            Speed::class,
            Fuel::class,
            EngineHours::class,
            Drivers::class,
            OverspeedStatic::class,
            Odometer::class,
        ];
    }

    protected function getTable($data)
    {
        $rows = [];
        $tripRows = [];

        // Get all groups to count trips
        $groups = $data['groups']->all();

        // Get root stats
        $root = $data['root'];

        // Get device - stored during generateDevice
        $device = $this->currentDevice;

        if (!$device) {
            return [
                'rows'   => [],
                'totals' => [],
            ];
        }

        // Count drive groups (trips) and build trip rows
        $tripCount = 0;
        $cumulativeDistance = 0;

        foreach ($groups as $group) {
            if ($group->getKey() === 'drive') {
                $tripCount++;

                // Get trip data
                $startPos = $group->getStartPosition();
                $endPos   = $group->getEndPosition();
                
                $tripDistance = $group->stats()->has('distance') ? $group->stats()->get('distance')->get() : 0;
                $cumulativeDistance += $tripDistance;
                
                // Get driver from group
                $tripDriver = $this->getDriverFromGroup($group, $device);
                
                // Get odometer values
                $startOdometer = $this->getOdometerValue($startPos);
                $endOdometer = $this->getOdometerValue($endPos);
                
                // Build trip row
                $tripRow = [
                    'start_time' => $startPos ? Formatter::dtime()->human($startPos->time) : '-',
                    'start_location' => $startPos ? $this->getLocation($startPos) : '-',
                    'start_odometer' => $startOdometer,
                    'start_coordinate' => $startPos ? "({$startPos->latitude}, {$startPos->longitude})" : '-',
                    'end_time' => $endPos ? Formatter::dtime()->human($endPos->time) : '-',
                    'end_location' => $endPos ? $this->getLocation($endPos) : '-',
                    'end_odometer' => $endOdometer,
                    'end_coordinate' => $endPos ? "({$endPos->latitude}, {$endPos->longitude})" : '-',
                    'driver' => $tripDriver,
                    'distance' => $group->stats()->has('distance') ? $group->stats()->human('distance') : '0',
                    'total_distance' => Formatter::distance()->human($cumulativeDistance),
                    'running_vs_stop' => $this->calculateRunningVsStop($group),
                    'running' => $group->stats()->has('drive_duration') ? $group->stats()->human('drive_duration') : '00:00:00',
                    'idle' => $group->stats()->has('engine_idle') ? $group->stats()->human('engine_idle') : '00:00:00',
                    'work' => $group->stats()->has('engine_work') ? $group->stats()->human('engine_work') : '00:00:00',
                    'inactive' => $this->calculateInactiveForGroup($group),
                    'stop' => $group->stats()->has('stop_duration') ? $group->stats()->human('stop_duration') : '00:00:00',
                    'speed_avg' => $group->stats()->has('speed_avg') ? round($group->stats()->get('speed_avg')->get()) : 0,
                    'speed_max' => $group->stats()->has('speed_max') ? round($group->stats()->get('speed_max')->get()) : 0,
                    'cost_based_on_distance' => 'NA',
                    'cost_based_on_duration' => 'NA',
                    'over_speed' => $group->stats()->has('overspeed_count') ? $group->stats()->get('overspeed_count')->get() : 0,
                    'immob' => $this->checkImmobility($group),
                    'alerts' => $this->getAlertsCountForTrip($device, $startPos, $endPos),
                    'approx_toll_cost' => '0.00',
                    'show_path' => $this->getPlaybackUrl($device),
                ];
                
                $tripRows[] = $tripRow;
            }
        }

        // Calculate working days
        $workingDays = $this->calculateWorkingDays($root);

        // Get driver information
        $driver = $this->getDriverInfo($device);

        // Get first and last ignition times
        $firstIgnitionOn = $this->getFirstIgnitionOn($root);
        $lastIgnitionOff = $this->getLastIgnitionOff($root);

        // Calculate running vs stop ratio
        $runningVsStop = $this->calculateRunningVsStop($root);

        // Get alerts count
        $alertsCount = $this->getAlertsCount($device);

        // Get immobility count (periods of no movement)
        $immobilityCount = $this->getImmobilityCount($groups);

        // Build device row data
        $row = [
            'department' => $this->getDepartment($device),
            'object' => $this->getObjectInfo($device),
            'vehicle_brand' => $device->vehicle_brand ?? '-',
            'vehicle_model' => $device->vehicle_model ?? '-',
            'driver' => $driver['name'],
            'imei_no' => $device->imei ?? '-',
            'distance' => $root->stats()->has('distance') ? $root->stats()->human('distance') : '0',
            'running' => $root->stats()->has('drive_duration') ? $root->stats()->human('drive_duration') : '00:00:00',
            'idle' => $root->stats()->has('engine_idle') ? $root->stats()->human('engine_idle') : '00:00:00',
            'stop' => $root->stats()->has('stop_duration') ? $root->stats()->human('stop_duration') : '00:00:00',
            'inactive' => $this->calculateInactive($root),
            'work' => $root->stats()->has('engine_work') ? $root->stats()->human('engine_work') : '00:00:00',
            'working_days' => $workingDays,
            'running_vs_stop' => $runningVsStop,
            'first_ignition_on_time' => $firstIgnitionOn['time'],
            'first_ignition_on_location' => $firstIgnitionOn['location'],
            'last_ignition_off_time' => $lastIgnitionOff['time'],
            'last_ignition_off_location' => $lastIgnitionOff['location'],
            'speed_avg' => $root->stats()->has('speed_avg') ? round($root->stats()->get('speed_avg')->get()) : 0,
            'speed_max' => $root->stats()->has('speed_max') ? round($root->stats()->get('speed_max')->get()) : 0,
            'cost_based_on_distance' => 'NA',
            'cost_based_on_duration' => 'NA',
            'immobility' => $immobilityCount,
            'over_speed' => $root->stats()->has('overspeed_count') ? $root->stats()->get('overspeed_count')->get() : 0,
            'alerts' => $alertsCount,
            'approx_toll_cost' => $this->getApproxTollCost($device),
            'no_of_trip' => $tripCount,
            'playback' => $this->getPlaybackUrl($device),
            'trips' => $tripRows, // Trip details for this device
        ];

        $rows[] = $row;

        return [
            'rows'   => $rows,
            'totals' => [],
        ];
    }

    /**
     * Store current device during generation
     */
    protected $currentDevice;

    /**
     * Get department (group name) from user_device_pivot -> device_groups
     */
    protected function getDepartment($device)
    {
        if (!$device) {
            return '-';
        }

        try {
            // Get group_id from user_device_pivot table
            $pivot = DB::table('user_device_pivot')
                ->where('device_id', $device->id)
                ->where('user_id', $this->user->id)
                ->first();

            if (!$pivot || !$pivot->group_id) {
                return '-';
            }

            // Try to get group from cache first
            $group = runCacheEntity(DeviceGroup::class, $pivot->group_id)->first();


            if ($group) {
                // Handle both object and array
                if (is_object($group)) {
                    return $group->title ?? '-';
                } elseif (is_array($group)) {
                    return $group['title'] ?? '-';
                }
            }

            // Fallback: direct query if cache fails
            $group = DeviceGroup::find($pivot->group_id);
            if ($group) {
                if (is_object($group)) {
                    return $group->title ?? '-';
                } elseif (is_array($group)) {
                    return $group['title'] ?? '-';
                }
            }

            // Last fallback: direct DB query
            $groupData = DB::table('device_groups')
                ->where('id', $pivot->group_id)
                ->first();
            
            if ($groupData) {
                return $groupData->title ?? '-';
            }
        } catch (\Exception $e) {
            // If any error occurs, just return '-'
            return '-';
        }

        return '-';
    }

    /**
     * Get object information (name, type, seating)
     */
    protected function getObjectInfo($device)
    {
        if (!$device) {
            return '-';
        }

        $name = $device->name ?? '-';
        $type = $device->vehicle_type ?? $device->device_model ?? '-';

        // Try to get seating capacity from custom fields or device model
        $seating = $this->getSeatingCapacity($device);

        if ($seating) {
            return "{$name} - {$type} - {$seating} SEATER";
        }

        return "{$name} - {$type}";
    }

    /**
     * Get seating capacity from device
     */
    protected function getSeatingCapacity($device)
    {
        // Check custom fields first
        if ($device->custom_data && is_array($device->custom_data)) {
            foreach ($device->custom_data as $key => $value) {
                if (stripos($key, 'seating') !== false || stripos($key, 'seat') !== false) {
                    return $value;
                }
            }
        }

        // Check if there's a seating field in device model
        if ($device->model_id && $device->deviceType) {
            // Could check device model table for seating info
        }

        return null;
    }

    /**
     * Get driver information
     */
    protected function getDriverInfo($device)
    {
        if (!$device) {
            return ['name' => 'No Dr', 'id' => null];
        }

        // Get current driver
        if ($device->current_driver_id && $device->driver) {
            return [
                'name' => $device->driver->name ?? 'No Dr',
                'id'   => $device->driver->id,
            ];
        }

        // Try to get from history drivers
        return ['name' => 'No Dr', 'id' => null];
    }

    /**
     * Calculate working days
     */
    protected function calculateWorkingDays($root)
    {
        if (!$root->getStartPosition() || !$root->getEndPosition()) {
            return 0;
        }

        $startDate = Carbon::parse($root->getStartPosition()->time)->startOfDay();
        $endDate   = Carbon::parse($root->getEndPosition()->time)->startOfDay();

        $days = $startDate->diffInDays($endDate) + 1;

        return round($days, 1);
    }

    /**
     * Get first ignition on time and location
     */
    protected function getFirstIgnitionOn($root)
    {
        if (!$root->getStartPosition()) {
            return ['time' => '-', 'location' => '-'];
        }

        $time     = Formatter::dtime()->human($root->getStartPosition()->time);
        $location = $this->getLocation($root->getStartPosition());

        return [
            'time'     => $time,
            'location' => $location,
        ];
    }

    /**
     * Get last ignition off time and location
     */
    protected function getLastIgnitionOff($root)
    {
        if (!$root->getEndPosition()) {
            return ['time' => '-', 'location' => '-'];
        }

        $time     = Formatter::dtime()->human($root->getEndPosition()->time);
        $location = $this->getLocation($root->getEndPosition());

        return [
            'time'     => $time,
            'location' => $location,
        ];
    }

    /**
     * Calculate running vs stop ratio (progress bar percentage)
     */
    protected function calculateRunningVsStop($root)
    {
        $driveDuration = $root->stats()->has('drive_duration') ? $root->stats()->get('drive_duration')->get() : 0;
        $stopDuration  = $root->stats()->has('stop_duration') ? $root->stats()->get('stop_duration')->get() : 0;

        $total = $driveDuration + $stopDuration;

        if ($total == 0) {
            return [
                'running_percent' => 0,
                'stop_percent'    => 0,
            ];
        }

        return [
            'running_percent' => round(($driveDuration / $total) * 100, 1),
            'stop_percent'    => round(($stopDuration / $total) * 100, 1),
        ];
    }

    /**
     * Calculate inactive time
     */
    protected function calculateInactive($root)
    {
        // Inactive = total time - (running + stopped + idle)
        $totalDuration = $root->stats()->has('duration') ? $root->stats()->get('duration')->get() : 0;
        $driveDuration = $root->stats()->has('drive_duration') ? $root->stats()->get('drive_duration')->get() : 0;
        $stopDuration  = $root->stats()->has('stop_duration') ? $root->stats()->get('stop_duration')->get() : 0;
        $idleDuration  = $root->stats()->has('engine_idle') ? $root->stats()->get('engine_idle')->get() : 0;

        $activeDuration   = $driveDuration + $stopDuration + $idleDuration;
        $inactiveDuration = $totalDuration - $activeDuration;

        if ($inactiveDuration < 0) {
            $inactiveDuration = 0;
        }

        return Formatter::duration()->human($inactiveDuration);
    }

    /**
     * Get alerts count for device in date range
     */
    protected function getAlertsCount($device)
    {
        if (!$device) {
            return 0;
        }

        try {
            $count = Event::where('device_id', $device->id)
                ->whereBetween('time', [$this->date_from, $this->date_to])
                ->count();

            return $count;
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get immobility count (periods of no movement)
     */
    protected function getImmobilityCount($groups)
    {
        $count                 = 0;
        $minImmobilityDuration = 300; // 5 minutes in seconds

        foreach ($groups as $group) {
            if ($group->getKey() === 'stop') {
                $duration = $group->stats()->has('duration') ? $group->stats()->get('duration')->get() : 0;
                if ($duration >= $minImmobilityDuration) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Get approximate toll cost
     */
    protected function getApproxTollCost($device)
    {
        // This could be calculated from device expenses or routes
        // For now, return 0.00
        return '0.00';
    }

    /**
     * Get playback URL
     */
    protected function getPlaybackUrl($device)
    {
        if (!$device) {
            return null;
        }

        // Generate playback URL based on device and date range
        $dateFrom = Formatter::time()->convert($this->date_from);
        $dateTo   = Formatter::time()->convert($this->date_to);

        return route('history.index', [
            'device_id' => $device->id,
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ]);
    }

    /**
     * Get driver from group (trip)
     */
    protected function getDriverFromGroup($group, $device)
    {
        // Try to get driver from group stats
        if ($group->stats()->has('drivers')) {
            $drivers = $group->stats()->get('drivers')->get();
            if (!empty($drivers) && is_array($drivers)) {
                $driverId = array_key_first($drivers);
                if ($driverId) {
                    $driver = \Tobuli\Entities\UserDriver::find($driverId);
                    if ($driver) {
                        return $driver->name . ' ' . ($driver->id_number ?? '');
                    }
                }
            }
        }

        // Fallback to device current driver
        if ($device && $device->current_driver_id && $device->driver) {
            return $device->driver->name . ' ' . ($device->driver->id_number ?? '');
        }

        return 'No Dr';
    }

    /**
     * Get odometer value from position
     */
    protected function getOdometerValue($position)
    {
        if (!$position) {
            return '-';
        }

        // Try to get odometer from position other/parameters
        if (isset($position->other) && is_array($position->other)) {
            foreach (['odometer', 'totalDistance', 'distance'] as $key) {
                if (isset($position->other[$key])) {
                    return Formatter::distance()->human($position->other[$key]);
                }
            }
        }

        return '-';
    }

    /**
     * Calculate inactive time for a group (trip)
     */
    protected function calculateInactiveForGroup($group)
    {
        $totalDuration = $group->stats()->has('duration') ? $group->stats()->get('duration')->get() : 0;
        $driveDuration = $group->stats()->has('drive_duration') ? $group->stats()->get('drive_duration')->get() : 0;
        $stopDuration = $group->stats()->has('stop_duration') ? $group->stats()->get('stop_duration')->get() : 0;
        $idleDuration = $group->stats()->has('engine_idle') ? $group->stats()->get('engine_idle')->get() : 0;

        $activeDuration = $driveDuration + $stopDuration + $idleDuration;
        $inactiveDuration = $totalDuration - $activeDuration;

        if ($inactiveDuration < 0) {
            $inactiveDuration = 0;
        }

        return Formatter::duration()->human($inactiveDuration);
    }

    /**
     * Check if group is immobile
     */
    protected function checkImmobility($group)
    {
        if ($group->getKey() !== 'stop') {
            return 'N';
        }

        $duration = $group->stats()->has('duration') ? $group->stats()->get('duration')->get() : 0;
        $minImmobilityDuration = 300; // 5 minutes

        return $duration >= $minImmobilityDuration ? 'Y' : 'N';
    }

    /**
     * Get alerts count for a trip (between start and end positions)
     */
    protected function getAlertsCountForTrip($device, $startPos, $endPos)
    {
        if (!$device || !$startPos || !$endPos) {
            return 0;
        }

        try {
            $count = Event::where('device_id', $device->id)
                ->whereBetween('time', [$startPos->time, $endPos->time])
                ->count();

            return $count;
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Override generateDevice to set current device
     */
    protected function generateDevice($device)
    {
        // Store current device for use in getTable
        $this->currentDevice = $device;

        if ($error = $this->precheckError($device))
            return [
                'meta'  => $this->getDeviceMeta($device),
                'error' => $error
            ];

        $data = $this->getDeviceHistoryData($device);

        if ($this->isEmptyResult($data))
            return null;

        // Get table data with device context
        $tableData = $this->getTable($data);

        return [
            'meta'   => $this->getDeviceMeta($device) + $this->getHistoryMeta($data['root']),
            'table'  => $tableData,
            'totals' => $this->getTotals($data['root'])
        ];
    }
}

