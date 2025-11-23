<?php

namespace Tobuli\Reports\Reports;

use Carbon\Carbon;
use Formatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tobuli\Entities\DeviceGroup;
use Tobuli\Entities\Event;
use Tobuli\History\Actions\Distance;
use Tobuli\History\Actions\Drivers;
use Tobuli\History\Actions\DriveStop;
use Tobuli\History\Actions\Duration;
use Tobuli\History\Actions\EngineHours;
use Tobuli\History\Actions\Fuel;
use Tobuli\History\Actions\GroupDriveStop;
use Tobuli\History\Actions\GroupEngineStatus;
use Tobuli\History\Actions\Odometer;
use Tobuli\History\Actions\OverspeedStatic;
use Tobuli\History\Actions\Positions;
use Tobuli\History\Actions\Speed;
use Tobuli\History\Group;
use Tobuli\Reports\DeviceHistoryReport;

class TripSummaryReport extends DeviceHistoryReport
{
    const TYPE_ID = 101;

    protected $disableFields = ['geofences', 'show_addresses', 'zones_instead', 'speed_limit'];

    protected $currentDevice;

    protected $timeTotals;

    protected $earliestStartPosition;
    protected $latestEndPosition;
    
    protected $totalStopDurationAcrossDevices = 0; // Track total stop duration across all devices for totals calculation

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
            GroupDriveStop::class, // Required to create drive/stop groups for movement tracking
            GroupEngineStatus::class, // Required to create engine_on/engine_off groups for trip boundaries
            Positions::class, // Required to collect positions for trip path
        ];
    }

    protected function getTable($data)
    {
        $rows = [];
        $tripRows = [];

        // Validate data structure
        if (!is_array($data) || !isset($data['groups']) || !isset($data['root'])) {
            return [
                'rows'   => [],
                'totals' => [],
            ];
        }

        // Get all groups to count trips - check if groups is iterable
        if (!is_object($data['groups']) || !method_exists($data['groups'], 'all')) {
            return [
                'rows'   => [],
                'totals' => [],
            ];
        }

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

        // Count engine_on groups (trips) and build trip rows
        // Trips are defined by engine_on -> engine_off events
        $tripCount = 0;
        $cumulativeDistance = 0;
        $tripRows = []; // Initialize trips array
        $previousTripEndTime = null; // Track previous trip's end time for stop duration calculation
        $totalStopDuration = 0; // Track total stop duration between trips for device summary

        foreach ($groups as $group) {
            // Check if this is an engine_on group (trip)
            // Trips are now defined by engine_on -> engine_off events
            // Groups can be: 'engine_on', 'engine_off', 'drive', 'stop', etc.
            if ($group->getKey() === 'engine_on') {
                // Get trip data
                $startPos = $group->getStartPosition();
                $endPos   = $group->getEndPosition();
                
                // Calculate stop duration: time from previous trip's engine_off to current trip's engine_on
                $stopDuration = 0;
                if ($previousTripEndTime && $startPos && isset($startPos->time)) {
                    $stopDuration = strtotime($startPos->time) - strtotime($previousTripEndTime);
                    if ($stopDuration < 0) {
                        $stopDuration = 0; // Ensure non-negative
                    }
                } elseif ($startPos && isset($startPos->time) && !empty($this->date_from)) {
                    // For first trip: calculate from report start date to trip start
                    try {
                        $reportStart = Carbon::parse($this->date_from);
                        $tripStart = Carbon::parse($startPos->time);
                        if ($tripStart->gt($reportStart)) {
                            $stopDuration = $tripStart->diffInSeconds($reportStart);
                        }
                    } catch (\Exception $e) {
                        // If date parsing fails, stop duration remains 0
                        $stopDuration = 0;
                    }
                }
                
                // Filter trips: Only include trips that START within the date range
                // This prevents trips starting before the start date or after the end date from being included
                if ($startPos && isset($startPos->time) && !empty($this->date_from) && !empty($this->date_to)) {
                    try {
                        // Normalize date range for comparison
                        $rangeStart = $this->normalizeDateTimeForQuery($this->date_from, true);
                        $rangeEnd = $this->normalizeDateTimeForQuery($this->date_to, false);
                        
                        // Compare trip start time with date range using Carbon for accurate comparison
                        $tripStart = Carbon::parse($startPos->time);
                        $rangeStartCarbon = Carbon::parse($rangeStart);
                        $rangeEndCarbon = Carbon::parse($rangeEnd);
                        
                        // Skip trip if it starts before the date range start or after the date range end
                        if ($tripStart->lt($rangeStartCarbon) || $tripStart->gt($rangeEndCarbon)) {
                            continue;
                        }
                    } catch (\Exception $e) {
                        // If date comparison fails, log warning but include the trip to avoid data loss
                        Log::warning('Error comparing trip start time with date range in getTable: ' . $e->getMessage(), [
                            'trip_start' => $startPos->time ?? null,
                            'date_from' => $this->date_from ?? null,
                            'date_to' => $this->date_to ?? null,
                            'exception' => $e->getMessage(),
                        ]);
                        // Include the trip to avoid data loss
                    }
                } elseif (!$startPos || !isset($startPos->time)) {
                    // Skip trip if we can't determine start time
                    continue;
                }
                
                $tripCount++;
                
                $tripDistance = $group->stats()->has('distance') ? $group->stats()->get('distance')->get() : 0;
                $cumulativeDistance += $tripDistance;
                
                // Get driver from group
                $tripDriver = $this->getDriverFromGroup($group, $device);
                
                // Get odometer values
                $startOdometer = $this->getOdometerValue($startPos);
                $endOdometer = $this->getOdometerValue($endPos);
                
                // Build trip row - ensure all values are strings (except arrays)
                $startLocation = $startPos ? $this->getLocation($startPos) : '-';
                $endLocation = $endPos ? $this->getLocation($endPos) : '-';
                
                // Get status color for this trip
                $statusColor = $this->getTripStatusColor($group, $device);
                
                $tripRow = [
                    'start_time'             => (string)($startPos ? $this->formatDateTime($startPos->time) : '-'),
                    'start_location'         => (string)(is_string($startLocation) ? $startLocation : '-'),
                    'start_odometer'         => (string)($startOdometer ?? '-'),
                    'start_coordinate'       => (string)($startPos ? "({$startPos->latitude}, {$startPos->longitude})" : '-'),
                    'end_time'               => (string)($endPos ? $this->formatDateTime($endPos->time) : '-'),
                    'end_location'           => (string)(is_string($endLocation) ? $endLocation : '-'),
                    'end_odometer'           => (string)($endOdometer ?? '-'),
                    'end_coordinate'         => (string)($endPos ? "({$endPos->latitude}, {$endPos->longitude})" : '-'),
                    'driver'                 => (string)($tripDriver ?? 'No Dr'),
                    'distance'               => (string)($group->stats()->has('distance') ? $group->stats()->human('distance') : '0'),
                    'total_distance'         => (string)(Formatter::distance()->human($cumulativeDistance)),
                    'running_vs_stop'        => $this->calculateRunningVsStopForTrip($group, $stopDuration), // Keep as array
                    'running'                => (string)($group->stats()->has('drive_duration') ? Formatter::duration()->human($group->stats()->get('drive_duration')->get(), 'standart') : '0' . trans('front.second_short')),
                    'running_color'         => (string)$this->getColumnStatusColor('running', '', $group, $device),
                    'idle'                   => (string)($group->stats()->has('engine_idle') ? Formatter::duration()->human($group->stats()->get('engine_idle')->get(), 'standart') : '0' . trans('front.second_short')),
                    'idle_color'             => (string)$this->getColumnStatusColor('idle', '', $group, $device),
                    'stop'                   => (string)(Formatter::duration()->human($stopDuration, 'standart')),
                    'stop_color'            => (string)$this->getColumnStatusColor('stop', '', $group, $device),
                    'inactive'               => (string)($this->calculateInactiveForGroup($group, $stopDuration) ?? '0' . trans('front.second_short')),
                    'inactive_color'        => (string)$this->getColumnStatusColor('inactive', '', $group, $device),
                    'work'                   => (string)($this->calculateWorkState($group)),
                    'speed_avg'              => (int)($group->stats()->has('speed_avg') ? round($group->stats()->get('speed_avg')->get()) : 0),
                    'speed_max'              => (int)($group->stats()->has('speed_max') ? round($group->stats()->get('speed_max')->get()) : 0),
                    'cost_based_on_distance' => 'NA',
                    'cost_based_on_duration' => 'NA',
                    'over_speed'             => (int)($group->stats()->has('overspeed_count') ? $group->stats()->get('overspeed_count')->get() : 0),
                    'alerts'                 => (int)($this->getAlertsCountForTrip($device, $startPos, $endPos) ?? 0),
                    'show_path'              => (string)($this->getTripHistoryUrl($device, $startPos ? $startPos->time : '', $endPos ? $endPos->time : '') ?? ''),
                    'status_color'           => (string)$statusColor, // Status color for this trip
                ];
                
                $tripRows[] = $tripRow;
                
                // Accumulate stop duration for device summary and total
                $totalStopDuration += $stopDuration;
                $this->totalStopDurationAcrossDevices += $stopDuration;
                
                // Update previous trip end time for next iteration
                if ($endPos && isset($endPos->time)) {
                    $previousTripEndTime = $endPos->time;
                }
            }
        }
        
        // Debug: Log trips count (remove in production)
        // \Log::info('TripSummaryReport trips:', [
        //     'device_id' => $device->id,
        //     'device_name' => $device->name,
        //     'total_groups' => count($groups),
        //     'drive_groups' => $tripCount,
        //     'trips_array_count' => count($tripRows)
        // ]);

        // Calculate working days
        $workingDays = $this->calculateWorkingDays($root);

        // Get driver information
        $driver = $this->getDriverInfo($device);

        // Get first and last ignition times
        $firstIgnitionOn = $this->getFirstIgnitionOn($root);
        $lastIgnitionOff = $this->getLastIgnitionOff($root);

        // Calculate running vs stop ratio (using totalStopDuration for device summary)
        $runningVsStop = $this->calculateRunningVsStopWithStopDuration($root, $totalStopDuration);

        // Get alerts count
        $alertsCount = $this->getAlertsCount($device);

        // Get company and branch names
        $companyName = '';
        $branchName = '';
        
        try {
            if ($device->company_id && $device->company) {
                $companyName = $device->company->name ?? '';
            }
        } catch (\Exception $e) {
            $companyName = '';
        }
        
        try {
            if ($device->branch_id && $device->branch) {
                $branchName = $device->branch->name ?? '';
            }
        } catch (\Exception $e) {
            $branchName = '';
        }
        
        // Use cumulative distance from filtered trips for main row distance
        // This ensures the total distance matches the last trip's cumulative distance
        // If no trips were found, fall back to root distance
        $totalDistance = $cumulativeDistance > 0 
            ? Formatter::distance()->human($cumulativeDistance)
            : ($root->stats()->has('distance') ? $root->stats()->human('distance') : '0');
        
        // Build device row data - ensure all values are strings (except arrays)
        $row = [
            'company'                    => (string)($companyName ?: ''),
            'branch'                     => (string)($branchName ?: ''),
            'group'                      => (string)($this->getDepartment($device) ?? '-'),
            'object'                     => (string)($this->getObjectInfo($device) ?? '-'),
            'vehicle_brand'              => (string)($device->vehicle_brand ?? '-'),
            'vehicle_model'              => (string)($device->vehicle_model ?? '-'),
            'driver'                     => (string)($driver['name'] ?? 'No Dr'),
            'imei_no'                    => (string)($device->imei ?? '-'),
            'distance'                   => (string)$totalDistance,
            'running'                    => (string)($root->stats()->has('drive_duration') ? Formatter::duration()->human($root->stats()->get('drive_duration')->get(), 'standart') : '0' . trans('front.second_short')),
            'idle'                       => (string)($root->stats()->has('engine_idle') ? Formatter::duration()->human($root->stats()->get('engine_idle')->get(), 'standart') : '0' . trans('front.second_short')),
            'stop'                       => (string)(Formatter::duration()->human($totalStopDuration, 'standart')),
            'inactive'                   => (string)($this->calculateInactive($root, $totalStopDuration) ?? '0' . trans('front.second_short')),
            'work'                       => (string)($this->calculateWorkState($root)),
            'working_days'               => (string)($workingDays ?? '0'),
            'running_vs_stop'            => $runningVsStop, // Keep as array for progress bar
            'first_ignition_on_time'     => (string)($firstIgnitionOn['time'] ?? '-'),
            'first_ignition_on_location' => (string)($firstIgnitionOn['location'] ?? '-'),
            'last_ignition_off_time'     => (string)($lastIgnitionOff['time'] ?? '-'),
            'last_ignition_off_location' => (string)($lastIgnitionOff['location'] ?? '-'),
            'speed_avg'                  => (int)($root->stats()->has('speed_avg') ? round($root->stats()->get('speed_avg')->get()) : 0),
            'speed_max'                  => (int)($root->stats()->has('speed_max') ? round($root->stats()->get('speed_max')->get()) : 0),
            'cost_based_on_distance'     => 'NA',
            'cost_based_on_duration'     => 'NA',
            'over_speed'                 => (int)($root->stats()->has('overspeed_count') ? $root->stats()->get('overspeed_count')->get() : 0),
            'alerts'                     => (int)($alertsCount ?? 0),
            'no_of_trip'                 => (int)($tripCount ?? 0),
            'playback'                   => (string)($this->getPlaybackUrl($device) ?? ''),
            'device_id'                  => (int)($device->id ?? 0), // Store device ID for AJAX requests
        ];

        $rows[] = $row;

        return [
            'rows'   => $rows,
            'totals' => [],
        ];
    }

    /**
     * Get empty table data for device with no data
     */
    protected function getEmptyTable($device)
    {
        if (!$device) {
            return [
                'rows'   => [],
                'totals' => [],
            ];
        }

        // Get driver information
        $driver = $this->getDriverInfo($device);

        // Get company and branch names
        $companyName = '';
        $branchName = '';
        
        try {
            if ($device->company_id && $device->company) {
                $companyName = $device->company->name ?? '';
            }
        } catch (\Exception $e) {
            $companyName = '';
        }
        
        try {
            if ($device->branch_id && $device->branch) {
                $branchName = $device->branch->name ?? '';
            }
        } catch (\Exception $e) {
            $branchName = '';
        }

        // Build empty row with zeros
        $row = [
            'company'                    => (string)($companyName ?: ''),
            'branch'                     => (string)($branchName ?: ''),
            'department'                 => (string)($this->getDepartment($device) ?? '-'),
            'object'                     => (string)($this->getObjectInfo($device) ?? '-'),
            'vehicle_brand'              => (string)($device->vehicle_brand ?? '-'),
            'vehicle_model'              => (string)($device->vehicle_model ?? '-'),
            'driver'                     => (string)($driver['name'] ?? 'No Dr'),
            'imei_no'                    => (string)($device->imei ?? '-'),
            'distance'                   => '0',
            'running'                    => '0' . trans('front.second_short'),
            'idle'                       => '0' . trans('front.second_short'),
            'stop'                       => '0' . trans('front.second_short'),
            'inactive'                   => '0' . trans('front.second_short'),
            'work'                       => '0' . trans('front.second_short'),
            'working_days'               => '0',
            'running_vs_stop'            => ['running_percent' => 0, 'stop_percent' => 0],
            'first_ignition_on_time'     => '-',
            'first_ignition_on_location' => '-',
            'last_ignition_off_time'     => '-',
            'last_ignition_off_location' => '-',
            'speed_avg'                  => 0,
            'speed_max'                  => 0,
            'cost_based_on_distance'     => 'NA',
            'cost_based_on_duration'     => 'NA',
            'over_speed'                 => 0,
            'alerts'                     => 0,
            'no_of_trip'                 => 0,
            'playback'                   => (string)($this->getPlaybackUrl($device) ?? ''),
            'device_id'                  => (int)($device->id ?? 0),
        ];

        return [
            'rows'   => [$row],
            'totals' => [],
        ];
    }

    /**
     * Get trips details for a specific device (for AJAX requests)
     * This method is optimized to only load trips when requested
     */
    public function getDeviceTrips($deviceId, $dateFrom = null, $dateTo = null)
    {
        // Log entry point
        Log::info('TripSummaryReport->getDeviceTrips called', [
            'device_id' => $deviceId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'user_set' => isset($this->user),
        ]);

        $originalDateFrom = null;
        $originalDateTo = null;
        
        try {
            // CRITICAL: Ensure user is set first - many methods require it
            if (!isset($this->user) || !is_object($this->user)) {
                Log::error('User not set in TripSummaryReport when calling getDeviceTrips', [
                    'device_id' => $deviceId,
                    'user_type' => gettype($this->user ?? null),
                ]);
                return [
                    'status' => 0,
                    'message' => 'User session not available',
                    'trips' => []
                ];
            }

            // Validate device ID
            if (empty($deviceId) || !is_numeric($deviceId)) {
                Log::warning('Invalid device ID provided to getDeviceTrips', [
                    'device_id' => $deviceId,
                ]);
                return [
                    'status' => 0,
                    'message' => 'Invalid device ID',
                    'trips' => []
                ];
            }

            // Validate getDevicesQuery method exists
            if (!method_exists($this, 'getDevicesQuery')) {
                Log::error('getDevicesQuery method not found in TripSummaryReport');
                return [
                    'status' => 0,
                    'message' => 'Report configuration error',
                    'trips' => []
                ];
            }

            // Get device with error handling
            try {
                $deviceQuery = $this->getDevicesQuery();
                if (!$deviceQuery) {
                    Log::error('getDevicesQuery returned null in getDeviceTrips', [
                        'device_id' => $deviceId,
                    ]);
                    return [
                        'status' => 0,
                        'message' => 'Error accessing device query',
                        'trips' => []
                    ];
                }
                $device = $deviceQuery->find($deviceId);
            } catch (\RuntimeException $e) {
                // RuntimeExceptions usually indicate user not set or configuration issue
                Log::error('RuntimeException in getDeviceTrips device query: ' . $e->getMessage(), [
                    'device_id' => $deviceId,
                    'trace' => $e->getTraceAsString(),
                ]);
                return [
                    'status' => 0,
                    'message' => 'Report configuration error: ' . $e->getMessage(),
                    'trips' => []
                ];
            } catch (\Exception $e) {
                Log::error('Error querying device in getDeviceTrips: ' . $e->getMessage(), [
                    'device_id' => $deviceId,
                    'trace' => $e->getTraceAsString(),
                    'exception_class' => get_class($e),
                ]);
                return [
                    'status' => 0,
                    'message' => 'Error accessing device: ' . (config('app.debug') ? $e->getMessage() : 'Database error'),
                    'trips' => []
                ];
            }
            
            if (!$device) {
                Log::warning('Device not found in getDeviceTrips', [
                    'device_id' => $deviceId,
                ]);
                return [
                    'status' => 0,
                    'message' => 'Device not found',
                    'trips' => []
                ];
            }

            // Ensure user is set before calling methods that require it
            if (!isset($this->user) || !is_object($this->user)) {
                Log::error('User not set in TripSummaryReport when calling getDeviceTrips (before date methods)', [
                    'device_id' => $deviceId,
                ]);
                return [
                    'status' => 0,
                    'message' => 'User session not available',
                    'trips' => []
                ];
            }

            // Use report date range if not provided
            try {
                if (!$dateFrom) {
                    $dateFrom = $this->getDateFrom();
                }
                if (!$dateTo) {
                    $dateTo = $this->getDateTo();
                }
            } catch (\Exception $e) {
                Log::error('Error getting date range in getDeviceTrips: ' . $e->getMessage(), [
                    'device_id' => $deviceId,
                ]);
                // Use fallback dates
                $dateFrom = $dateFrom ?: date('Y-m-d 00:00:00');
                $dateTo = $dateTo ?: date('Y-m-d 23:59:59');
            }

            // Normalize dates to ensure they include time (datetime format)
            // If only date is provided (Y-m-d), add time (00:00:00 for from, 23:59:59 for to)
            // Uses parent class method normalizeDateTimeForQuery
            try {
                $dateFrom = $this->normalizeDateTimeForQuery($dateFrom, true);  // true = start of day
                $dateTo = $this->normalizeDateTimeForQuery($dateTo, false);     // false = end of day
            } catch (\Exception $e) {
                Log::error('Error normalizing dates in getDeviceTrips: ' . $e->getMessage());
                // Use current date range as fallback
                $dateFrom = $dateFrom ?: date('Y-m-d 00:00:00');
                $dateTo = $dateTo ?: date('Y-m-d 23:59:59');
            }

            // Validate dates are not empty
            if (empty($dateFrom) || empty($dateTo)) {
                return [
                    'status' => 0,
                    'message' => 'Invalid date range provided',
                    'trips' => []
                ];
            }

            // Store current device
            $this->currentDevice = $device;
            
            // Temporarily update date range for this device query
            $originalDateFrom = $this->date_from ?? null;
            $originalDateTo = $this->date_to ?? null;
            $this->date_from = $dateFrom;
            $this->date_to = $dateTo;

            // Get device history data
            try {
                $data = $this->getDeviceHistoryData($device);
            } catch (\Exception $e) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                Log::error('Error getting device history data in getDeviceTrips: ' . $e->getMessage(), [
                    'device_id' => $deviceId,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ]);
                
                return [
                    'status' => 0,
                    'message' => 'Error loading device history: ' . $e->getMessage(),
                    'trips' => []
                ];
            }

            // Explicit null check - getDeviceHistoryData can return null on PDOException
            if ($data === null) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                Log::info('No device history data returned (null) for device in getDeviceTrips', [
                    'device_id' => $deviceId,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ]);
                
                return [
                    'status' => 1,
                    'message' => 'No data found',
                    'trips' => []
                ];
            }

            // Validate data structure before accessing
            if (!is_array($data)) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                Log::warning('Invalid data structure (not array) in getDeviceTrips', [
                    'device_id' => $deviceId,
                    'data_type' => gettype($data),
                ]);
                
                return [
                    'status' => 1,
                    'message' => 'No data found',
                    'trips' => []
                ];
            }

            if ($this->isEmptyResult($data)) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                return [
                    'status' => 1,
                    'message' => 'No data found',
                    'trips' => []
                ];
            }

            // Validate data structure before accessing nested keys
            if (!isset($data['groups']) || !is_object($data['groups'])) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                Log::warning('Invalid data structure (missing or invalid groups) in getDeviceTrips', [
                    'device_id' => $deviceId,
                    'has_groups' => isset($data['groups']),
                    'groups_type' => isset($data['groups']) ? gettype($data['groups']) : 'not_set',
                ]);
                
                // Invalid data structure, return empty trips
                return [
                    'status' => 1,
                    'message' => 'No data found',
                    'trips' => []
                ];
            }

            // Get all groups - check if method exists
            if (!method_exists($data['groups'], 'all')) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                Log::warning('Groups object does not have all() method in getDeviceTrips', [
                    'device_id' => $deviceId,
                    'groups_type' => gettype($data['groups']),
                ]);
                
                return [
                    'status' => 1,
                    'message' => 'No data found',
                    'trips' => []
                ];
            }

            // Safely get groups with error handling
            try {
                $groups = $data['groups']->all();
                
                // Validate groups is iterable
                if (!is_array($groups) && !($groups instanceof \Traversable)) {
                    Log::warning('Groups->all() returned non-iterable result', [
                        'device_id' => $deviceId,
                        'groups_type' => gettype($groups),
                    ]);
                    $groups = [];
                }
            } catch (\Exception $e) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                Log::error('Error calling groups->all() in getDeviceTrips: ' . $e->getMessage(), [
                    'device_id' => $deviceId,
                    'trace' => $e->getTraceAsString(),
                ]);
                
                return [
                    'status' => 0,
                    'message' => 'Error processing trip data: ' . $e->getMessage(),
                    'trips' => []
                ];
            }

            // Build trip rows
            $tripRows = [];
            $cumulativeDistance = 0;
            $previousTripEndTimeDrive = null; // Track previous trip's end time for stop duration calculation

            foreach ($groups as $group) {
                try {
                    if (!is_object($group) || !method_exists($group, 'getKey') || $group->getKey() !== 'drive') {
                        continue;
                    }
                    
                    // Get trip data
                    $startPos = null;
                    $endPos = null;
                    
                    try {
                        $startPos = $group->getStartPosition();
                        $endPos = $group->getEndPosition();
                    } catch (\Exception $e) {
                        Log::warning('Error getting positions from group in getDeviceTrips: ' . $e->getMessage());
                        continue; // Skip this trip if we can't get positions
                    }
                    
                    // Calculate stop duration: time from previous trip's end to current trip's start
                    $stopDurationDrive = 0;
                    if ($previousTripEndTimeDrive && $startPos && isset($startPos->time)) {
                        $stopDurationDrive = strtotime($startPos->time) - strtotime($previousTripEndTimeDrive);
                        if ($stopDurationDrive < 0) {
                            $stopDurationDrive = 0; // Ensure non-negative
                        }
                    } elseif ($startPos && isset($startPos->time) && !empty($dateFrom)) {
                        // For first trip: calculate from report start date to trip start
                        try {
                            $reportStart = Carbon::parse($dateFrom);
                            $tripStart = Carbon::parse($startPos->time);
                            if ($tripStart->gt($reportStart)) {
                                $stopDurationDrive = $tripStart->diffInSeconds($reportStart);
                            }
                        } catch (\Exception $e) {
                            // If date parsing fails, stop duration remains 0
                            $stopDurationDrive = 0;
                        }
                    }
                    
                    // Filter trips: Only include trips that START within the date range
                    // This prevents trips starting before the start date or after the end date from being included
                    if ($startPos && isset($startPos->time)) {
                        try {
                            // Ensure dates are normalized for comparison
                            $rangeStart = $this->normalizeDateTimeForQuery($dateFrom, true);
                            $rangeEnd = $this->normalizeDateTimeForQuery($dateTo, false);
                            
                            // Compare trip start time with date range using Carbon for accurate comparison
                            $tripStart = Carbon::parse($startPos->time);
                            $rangeStartCarbon = Carbon::parse($rangeStart);
                            $rangeEndCarbon = Carbon::parse($rangeEnd);
                            
                            // Skip trip if it starts before the date range start or after the date range end
                            if ($tripStart->lt($rangeStartCarbon) || $tripStart->gt($rangeEndCarbon)) {
                                continue;
                            }
                        } catch (\Exception $e) {
                            // If date comparison fails, log warning but include the trip to avoid data loss
                            Log::warning('Error comparing trip start time with date range in getDeviceTrips: ' . $e->getMessage(), [
                                'trip_start' => $startPos->time ?? null,
                                'date_from' => $dateFrom ?? null,
                                'date_to' => $dateTo ?? null,
                            ]);
                        }
                    } else {
                        // Skip trip if we can't determine start time
                        continue;
                    }
                    
                    $tripDistance = 0;
                    try {
                        if ($group->stats()->has('distance')) {
                            $tripDistance = $group->stats()->get('distance')->get();
                        }
                    } catch (\Exception $e) {
                        Log::warning('Error getting distance from group stats: ' . $e->getMessage());
                    }
                    $cumulativeDistance += $tripDistance;
                    
                    // Get driver from group
                    $tripDriver = 'No Dr';
                    try {
                        $tripDriver = $this->getDriverFromGroup($group, $device) ?? 'No Dr';
                    } catch (\Exception $e) {
                        Log::warning('Error getting driver from group: ' . $e->getMessage());
                    }
                    
                    // Get odometer values
                    $startOdometer = '-';
                    $endOdometer = '-';
                    try {
                        $startOdometer = $this->getOdometerValue($startPos) ?? '-';
                        $endOdometer = $this->getOdometerValue($endPos) ?? '-';
                    } catch (\Exception $e) {
                        Log::warning('Error getting odometer values: ' . $e->getMessage());
                    }
                    
                    // Build trip row
                    $startLocation = '-';
                    $endLocation = '-';
                    try {
                        $startLocation = $startPos ? $this->getLocation($startPos) : '-';
                        $endLocation = $endPos ? $this->getLocation($endPos) : '-';
                        $startLocation = is_string($startLocation) ? $startLocation : '-';
                        $endLocation = is_string($endLocation) ? $endLocation : '-';
                    } catch (\Exception $e) {
                        Log::warning('Error getting locations: ' . $e->getMessage());
                    }
                    
                    // Get status color for this trip
                    $statusColor = '#000000';
                    try {
                        $statusColor = $this->getTripStatusColor($group, $device);
                    } catch (\Exception $e) {
                        Log::warning('Error getting trip status color: ' . $e->getMessage());
                    }
                    
                    // Safely get stats values
                    $running = '0' . trans('front.second_short');
                    $idle = '0' . trans('front.second_short');
                    $stop = '0' . trans('front.second_short');
                    $inactive = '0' . trans('front.second_short');
                    $work = '0' . trans('front.second_short');
                    $distance = '0';
                    $speedAvg = 0;
                    $speedMax = 0;
                    $overSpeed = 0;
                    $runningVsStop = ['running_percent' => 0, 'stop_percent' => 0];
                    
                    try {
                        if ($group->stats()->has('distance')) {
                            $distance = $group->stats()->human('distance');
                        }
                        if ($group->stats()->has('drive_duration')) {
                            $running = Formatter::duration()->human($group->stats()->get('drive_duration')->get(), 'standart');
                        }
                        if ($group->stats()->has('engine_idle')) {
                            $idle = Formatter::duration()->human($group->stats()->get('engine_idle')->get(), 'standart');
                        }
                        // Stop duration is calculated as time between trips, not from stats
                        $stop = Formatter::duration()->human($stopDurationDrive, 'standart');
                        $work = $this->calculateWorkState($group);
                        if ($group->stats()->has('speed_avg')) {
                            $speedAvg = round($group->stats()->get('speed_avg')->get());
                        }
                        if ($group->stats()->has('speed_max')) {
                            $speedMax = round($group->stats()->get('speed_max')->get());
                        }
                        if ($group->stats()->has('overspeed_count')) {
                            $overSpeed = $group->stats()->get('overspeed_count')->get();
                        }
                        $runningVsStop = $this->calculateRunningVsStopForTrip($group, $stopDurationDrive);
                        $inactive = $this->calculateInactiveForGroup($group, $stopDurationDrive) ?? '0' . trans('front.second_short');
                    } catch (\Exception $e) {
                        Log::warning('Error getting group stats: ' . $e->getMessage());
                    }
                    
                    // Get column status colors
                    $runningColor = '#00FF00';
                    $idleColor = '#FFFF00';
                    $stopColor = '#FF0000';
                    $inactiveColor = '#0000FF';
                    try {
                        $runningColor = $this->getColumnStatusColor('running', '', $group, $device);
                        $idleColor = $this->getColumnStatusColor('idle', '', $group, $device);
                        $stopColor = $this->getColumnStatusColor('stop', '', $group, $device);
                        $inactiveColor = $this->getColumnStatusColor('inactive', '', $group, $device);
                    } catch (\Exception $e) {
                        Log::warning('Error getting column status colors: ' . $e->getMessage());
                    }
                    
                    // Get alerts count
                    $alerts = 0;
                    try {
                        $alerts = $this->getAlertsCountForTrip($device, $startPos, $endPos) ?? 0;
                    } catch (\Exception $e) {
                        Log::warning('Error getting alerts count: ' . $e->getMessage());
                    }
                    
                    // Get trip history URL
                    $showPath = '';
                    try {
                        $showPath = $this->getTripHistoryUrl($device, $startPos ? $startPos->time : '', $endPos ? $endPos->time : '') ?? '';
                    } catch (\Exception $e) {
                        Log::warning('Error getting trip history URL: ' . $e->getMessage());
                    }
                    
                    $tripRow = [
                        'start_time'             => (string)($startPos && isset($startPos->time) ? $this->formatDateTime($startPos->time) : '-'),
                        'start_time_raw'         => (string)($startPos && isset($startPos->time) ? $startPos->time : ''),
                        'start_location'         => (string)$startLocation,
                        'start_odometer'         => (string)$startOdometer,
                        'start_coordinate'       => (string)($startPos && isset($startPos->latitude) && isset($startPos->longitude) ? "({$startPos->latitude}, {$startPos->longitude})" : '-'),
                        'start_lat'              => ($startPos && isset($startPos->latitude)) ? (float)$startPos->latitude : null,
                        'start_lng'              => ($startPos && isset($startPos->longitude)) ? (float)$startPos->longitude : null,
                        'end_time'               => (string)($endPos && isset($endPos->time) ? $this->formatDateTime($endPos->time) : '-'),
                        'end_time_raw'           => (string)($endPos && isset($endPos->time) ? $endPos->time : ''),
                        'end_location'           => (string)$endLocation,
                        'end_odometer'           => (string)$endOdometer,
                        'end_coordinate'         => (string)($endPos && isset($endPos->latitude) && isset($endPos->longitude) ? "({$endPos->latitude}, {$endPos->longitude})" : '-'),
                        'end_lat'                => ($endPos && isset($endPos->latitude)) ? (float)$endPos->latitude : null,
                        'end_lng'                => ($endPos && isset($endPos->longitude)) ? (float)$endPos->longitude : null,
                        'driver'                 => (string)$tripDriver,
                        'distance'               => (string)$distance,
                        'total_distance'         => (string)(Formatter::distance()->human($cumulativeDistance)),
                        'running_vs_stop'        => $runningVsStop,
                        'running'                => (string)$running,
                        'running_color'         => (string)$runningColor,
                        'idle'                   => (string)$idle,
                        'idle_color'             => (string)$idleColor,
                        'stop'                   => (string)$stop,
                        'stop_color'            => (string)$stopColor,
                        'inactive'               => (string)$inactive,
                        'inactive_color'        => (string)$inactiveColor,
                        'work'                   => (string)$work,
                        'speed_avg'              => (int)$speedAvg,
                        'speed_max'              => (int)$speedMax,
                        'cost_based_on_distance' => 'NA',
                        'cost_based_on_duration' => 'NA',
                        'over_speed'             => (int)$overSpeed,
                        'alerts'                 => (int)$alerts,
                        'show_path'              => (string)$showPath,
                        'status_color'           => (string)$statusColor,
                    ];
                    
                    $tripRows[] = $tripRow;
                    
                    // Update previous trip end time for next iteration
                    if ($endPos && isset($endPos->time)) {
                        $previousTripEndTimeDrive = $endPos->time;
                    }
                } catch (\Exception $e) {
                    // Log error but continue processing other trips
                    Log::warning('Error processing trip in getDeviceTrips: ' . $e->getMessage(), [
                        'device_id' => $deviceId,
                        'group_key' => is_object($group) && method_exists($group, 'getKey') ? $group->getKey() : 'unknown',
                    ]);
                    continue; // Skip this trip and continue with next
                }
            }

            // Restore original date range
            $this->date_from = $originalDateFrom;
            $this->date_to = $originalDateTo;

            Log::info('TripSummaryReport->getDeviceTrips completed successfully', [
                'device_id' => $deviceId,
                'trips_count' => count($tripRows),
            ]);

            Log::info('TripSummaryReport->getDeviceTrips completed successfully', [
                'device_id' => $deviceId,
                'trips_count' => count($tripRows),
            ]);

            return [
                'status' => 1,
                'message' => 'Success',
                'trips' => $tripRows
            ];
        } catch (\Throwable $e) {
            // Restore original date range in case of error
            if ($originalDateFrom !== null) {
                $this->date_from = $originalDateFrom;
            }
            if ($originalDateTo !== null) {
                $this->date_to = $originalDateTo;
            }
            
            Log::error('Error in getDeviceTrips: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'device_id' => $deviceId ?? null,
                'exception_class' => get_class($e),
                'date_from' => $dateFrom ?? null,
                'date_to' => $dateTo ?? null,
            ]);
            
            return [
                'status' => 0,
                'message' => 'Error loading trips: ' . $e->getMessage(),
                'trips' => []
            ];
        }
    }

    /**
     * Get trip history data (positions) for a specific trip
     * 
     * @param int $deviceId Device ID
     * @param string $startTime Trip start time (database format: Y-m-d H:i:s)
     * @param string $endTime Trip end time (database format: Y-m-d H:i:s)
     * @return array Trip history data with positions and metadata
     */
    public function getTripHistoryData($deviceId, $startTime, $endTime)
    {
        $originalDateFrom = null;
        $originalDateTo = null;
        
        try {
            // Validate input parameters
            if (empty($deviceId) || empty($startTime) || empty($endTime)) {
                return [
                    'status' => 0,
                    'message' => 'Device ID, start time, and end time are required',
                    'positions' => [],
                    'trip_metadata' => null
                ];
            }
            
            // Get device
            $device = $this->getDevicesQuery()->find($deviceId);
            
            if (!$device) {
                return [
                    'status' => 0,
                    'message' => 'Device not found',
                    'positions' => [],
                    'trip_metadata' => null
                ];
            }

            // Normalize times to ensure proper format
            try {
                $startTime = $this->normalizeDateTimeForQuery($startTime, true);
                $endTime = $this->normalizeDateTimeForQuery($endTime, false);
            } catch (\Exception $e) {
                Log::error('Error normalizing times in getTripHistoryData: ' . $e->getMessage(), [
                    'device_id' => $deviceId,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                ]);
                return [
                    'status' => 0,
                    'message' => 'Invalid time format provided',
                    'positions' => [],
                    'trip_metadata' => null
                ];
            }

            // Store current device
            $this->currentDevice = $device;
            
            // Temporarily update date range for this device query
            $originalDateFrom = $this->date_from ?? null;
            $originalDateTo = $this->date_to ?? null;
            $this->date_from = $startTime;
            $this->date_to = $endTime;

            // Get device history data
            try {
                $data = $this->getDeviceHistoryData($device);
            } catch (\Exception $e) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                Log::error('Error getting device history data in getTripHistoryData: ' . $e->getMessage(), [
                    'device_id' => $deviceId,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                ]);
                
                return [
                    'status' => 0,
                    'message' => 'Error loading device history: ' . $e->getMessage(),
                    'positions' => [],
                    'trip_metadata' => null
                ];
            }

            // Explicit null check - getDeviceHistoryData can return null on PDOException
            if ($data === null) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                Log::info('No device history data returned (null) for device in getTripHistoryData', [
                    'device_id' => $deviceId,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                ]);
                
                return [
                    'status' => 1,
                    'message' => 'No data found',
                    'positions' => [],
                    'trip_metadata' => null
                ];
            }

            // Validate data structure before accessing
            if (!is_array($data)) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                Log::warning('Invalid data structure (not array) in getTripHistoryData', [
                    'device_id' => $deviceId,
                    'data_type' => gettype($data),
                ]);
                
                return [
                    'status' => 1,
                    'message' => 'No data found',
                    'positions' => [],
                    'trip_metadata' => null
                ];
            }

            if ($this->isEmptyResult($data)) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                return [
                    'status' => 1,
                    'message' => 'No data found',
                    'positions' => [],
                    'trip_metadata' => null
                ];
            }

            // Validate data structure before accessing nested keys
            if (!isset($data['groups']) || !is_object($data['groups'])) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                Log::warning('Invalid data structure (missing or invalid groups) in getTripHistoryData', [
                    'device_id' => $deviceId,
                    'has_groups' => isset($data['groups']),
                    'groups_type' => isset($data['groups']) ? gettype($data['groups']) : 'not_set',
                ]);
                
                // Invalid data structure, return empty data
                return [
                    'status' => 1,
                    'message' => 'No data found',
                    'positions' => [],
                    'trip_metadata' => null
                ];
            }

            // Get all groups - check if method exists
            if (!method_exists($data['groups'], 'all')) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                return [
                    'status' => 1,
                    'message' => 'No data found',
                    'positions' => [],
                    'trip_metadata' => null
                ];
            }

            $groups = $data['groups']->all();

            // Find the matching trip (drive group) by comparing start/end times
            $matchingGroup = null;
            foreach ($groups as $group) {
                try {
                    if (!is_object($group) || !method_exists($group, 'getKey') || $group->getKey() !== 'drive') {
                        continue;
                    }
                    
                    $startPos = null;
                    $endPos = null;
                    
                    try {
                        $startPos = $group->getStartPosition();
                        $endPos = $group->getEndPosition();
                    } catch (\Exception $e) {
                        Log::warning('Error getting positions from group in getTripHistoryData: ' . $e->getMessage());
                        continue;
                    }
                    
                    if ($startPos && $endPos && isset($startPos->time) && isset($endPos->time)) {
                        // Compare times (allow small tolerance for rounding differences)
                        $groupStartTime = $startPos->time;
                        $groupEndTime = $endPos->time;
                        
                        // Check if times match (within 1 second tolerance)
                        $startDiff = abs(strtotime($groupStartTime) - strtotime($startTime));
                        $endDiff = abs(strtotime($groupEndTime) - strtotime($endTime));
                        
                        if ($startDiff <= 1 && $endDiff <= 1) {
                            $matchingGroup = $group;
                            break;
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('Error processing group in getTripHistoryData: ' . $e->getMessage());
                    continue;
                }
            }

            if (!$matchingGroup) {
                // Restore original date range
                $this->date_from = $originalDateFrom;
                $this->date_to = $originalDateTo;
                
                return [
                    'status' => 1,
                    'message' => 'Trip not found',
                    'positions' => [],
                    'trip_metadata' => null
                ];
            }

            // Get positions from the group first (if Positions action collected them)
            $positions = [];
            try {
                if ($matchingGroup->stats()->has('positions')) {
                    $rawPositions = $matchingGroup->getStat('positions')->value();
                    
                    if ($rawPositions && is_array($rawPositions) && count($rawPositions) > 0) {
                        foreach ($rawPositions as $position) {
                            try {
                                if (!is_object($position) || !isset($position->latitude) || !isset($position->longitude)) {
                                    continue;
                                }
                                
                                $positions[] = [
                                    'lat' => (float)$position->latitude,
                                    'lng' => (float)$position->longitude,
                                    'time' => isset($position->time) ? Formatter::time()->convert($position->time) : '',
                                    'speed' => isset($position->speed) ? Formatter::speed()->format($device->getSpeed($position)) : '0',
                                    'altitude' => Formatter::altitude()->format($position->altitude ?? 0),
                                    'course' => $position->course ?? 0,
                                    'valid' => $position->valid ?? true,
                                ];
                            } catch (\Exception $e) {
                                Log::warning('Error processing position in getTripHistoryData: ' . $e->getMessage());
                                continue;
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Error getting positions from group stats: ' . $e->getMessage());
            }
            
            // If no positions from group, query directly from database for the full trip period
            // This ensures we get all positions from start to stop engine (full time range)
            if (empty($positions)) {
                try {
                    $connection = $device->positions()->getRelated()->getConnectionName();
                    $tableName = $device->positions()->getRelated()->getTable();
                    
                    $rawPositions = DB::connection($connection)
                        ->table($tableName)
                        ->where('device_id', $device->traccar_device_id)
                        ->whereBetween('time', [$startTime, $endTime])
                        ->where('valid', '>', 0)
                        ->orderBy('time', 'asc')
                        ->get(['id', 'latitude', 'longitude', 'time', 'speed', 'altitude', 'course', 'valid']);
                    
                    foreach ($rawPositions as $position) {
                        try {
                            $positions[] = [
                                'lat' => (float)$position->latitude,
                                'lng' => (float)$position->longitude,
                                'time' => Formatter::time()->convert($position->time),
                                'speed' => Formatter::speed()->format($device->getSpeed($position)),
                                'altitude' => Formatter::altitude()->format($position->altitude ?? 0),
                                'course' => $position->course ?? 0,
                                'valid' => $position->valid ?? true,
                            ];
                        } catch (\Exception $e) {
                            Log::warning('Error processing database position in getTripHistoryData: ' . $e->getMessage());
                            continue;
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('TripSummaryReport: Failed to query positions from database', [
                        'device_id' => $device->id,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            // Get trip metadata
            $startPos = null;
            $endPos = null;
            try {
                $startPos = $matchingGroup->getStartPosition();
                $endPos = $matchingGroup->getEndPosition();
            } catch (\Exception $e) {
                Log::warning('Error getting positions for metadata: ' . $e->getMessage());
            }
            
            $startLocation = '-';
            $endLocation = '-';
            try {
                $startLocation = $startPos ? $this->getLocation($startPos) : '-';
                $endLocation = $endPos ? $this->getLocation($endPos) : '-';
                $startLocation = is_string($startLocation) ? $startLocation : '-';
                $endLocation = is_string($endLocation) ? $endLocation : '-';
            } catch (\Exception $e) {
                Log::warning('Error getting locations for metadata: ' . $e->getMessage());
            }
            
            // Safely get metadata values
            $tripMetadata = [
                'start_time' => '-',
                'start_location' => $startLocation,
                'start_lat' => null,
                'start_lng' => null,
                'end_time' => '-',
                'end_location' => $endLocation,
                'end_lat' => null,
                'end_lng' => null,
                'distance' => '0',
                'duration' => '0',
                'speed_avg' => 0,
                'speed_max' => 0,
                'running' => '0',
                'idle' => '0',
                'stop' => '0',
                'inactive' => '0',
            ];
            
            try {
                if ($startPos && isset($startPos->time)) {
                    $tripMetadata['start_time'] = $this->formatDateTime($startPos->time);
                    $tripMetadata['start_lat'] = isset($startPos->latitude) ? (float)$startPos->latitude : null;
                    $tripMetadata['start_lng'] = isset($startPos->longitude) ? (float)$startPos->longitude : null;
                }
                if ($endPos && isset($endPos->time)) {
                    $tripMetadata['end_time'] = $this->formatDateTime($endPos->time);
                    $tripMetadata['end_lat'] = isset($endPos->latitude) ? (float)$endPos->latitude : null;
                    $tripMetadata['end_lng'] = isset($endPos->longitude) ? (float)$endPos->longitude : null;
                }
                
                if ($matchingGroup->stats()->has('distance')) {
                    $tripMetadata['distance'] = $matchingGroup->stats()->human('distance');
                }
                if ($matchingGroup->stats()->has('drive_duration')) {
                    $tripMetadata['duration'] = Formatter::duration()->human($matchingGroup->stats()->get('drive_duration')->get(), 'standart');
                    $tripMetadata['running'] = $tripMetadata['duration'];
                }
                if ($matchingGroup->stats()->has('speed_avg')) {
                    $tripMetadata['speed_avg'] = (int)round($matchingGroup->stats()->get('speed_avg')->get());
                }
                if ($matchingGroup->stats()->has('speed_max')) {
                    $tripMetadata['speed_max'] = (int)round($matchingGroup->stats()->get('speed_max')->get());
                }
                if ($matchingGroup->stats()->has('engine_idle')) {
                    $tripMetadata['idle'] = Formatter::duration()->human($matchingGroup->stats()->get('engine_idle')->get(), 'standart');
                }
                if ($matchingGroup->stats()->has('stop_duration')) {
                    $tripMetadata['stop'] = Formatter::duration()->human($matchingGroup->stats()->get('stop_duration')->get(), 'standart');
                }
                $tripMetadata['inactive'] = $this->calculateInactiveForGroup($matchingGroup) ?? '0';
            } catch (\Exception $e) {
                Log::warning('Error getting trip metadata: ' . $e->getMessage());
            }

            // Restore original date range
            $this->date_from = $originalDateFrom;
            $this->date_to = $originalDateTo;

            return [
                'status' => 1,
                'message' => 'Success',
                'positions' => $positions,
                'trip_metadata' => $tripMetadata
            ];
        } catch (\Exception $e) {
            // Restore original date range in case of error
            if ($originalDateFrom !== null) {
                $this->date_from = $originalDateFrom;
            }
            if ($originalDateTo !== null) {
                $this->date_to = $originalDateTo;
            }
            
            Log::error('Error in getTripHistoryData: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'device_id' => $deviceId ?? null,
                'start_time' => $startTime ?? null,
                'end_time' => $endTime ?? null,
            ]);
            
            return [
                'status' => 0,
                'message' => 'Error loading trip history: ' . $e->getMessage(),
                'positions' => [],
                'trip_metadata' => null
            ];
        }
    }

    /**
     * Get department (group name) from user_device_pivot -> device_groups
     * 
     * DATA FLOW EXPLANATION:
     * ======================
     * 1. Device belongs to many Groups (many-to-many relationship)
     * 2. The pivot table is: user_device_pivot
     *    - Columns: device_id, user_id, group_id
     *    - This allows same device to belong to different groups for different users
     * 3. Group information is in: device_groups table
     *    - Column: title (this is the department name)
     * 
     * QUERY FLOW:
     * -----------
     * Step 1: Find which group this device belongs to for current user
     *   SELECT group_id FROM user_device_pivot 
     *   WHERE device_id = ? AND user_id = ?
     * 
     * Step 2: Get group title (department name)
     *   SELECT title FROM device_groups WHERE id = ?
     * 
     * RESULT: Returns the department/group name as string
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
     * Format datetime string to Y-m-d H:i:s format
     * 
     * @param string|null $datetime The datetime string to format
     * @return string Formatted datetime string or '-' if invalid
     */
    protected function formatDateTime($datetime)
    {
        if (empty($datetime)) {
            return '-';
        }

        try {
            return Carbon::parse($datetime)->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            Log::warning('Error formatting datetime in formatDateTime: ' . $e->getMessage(), [
                'datetime' => $datetime
            ]);
            return '-';
        }
    }

    /**
     * Get first ignition on time and location
     */
    protected function getFirstIgnitionOn($root)
    {
        if (!$root->getStartPosition()) {
            return ['time' => '-', 'location' => '-'];
        }

        $time     = $this->formatDateTime($root->getStartPosition()->time);
        $location = $this->getLocation($root->getStartPosition());

        // Ensure location is string (getLocation returns HTML string)
        $location = is_string($location) ? $location : '-';

        return [
            'time'     => (string)$time,
            'location' => (string)$location,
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

        $time     = $this->formatDateTime($root->getEndPosition()->time);
        $location = $this->getLocation($root->getEndPosition());

        // Ensure location is string (getLocation returns HTML string)
        $location = is_string($location) ? $location : '-';

        return [
            'time'     => (string)$time,
            'location' => (string)$location,
        ];
    }

    /**
     * Calculate running vs stop ratio (progress bar percentage)
     * For device summary: uses totalStopDuration (sum of gaps between trips)
     */
    protected function calculateRunningVsStopWithStopDuration($root, $totalStopDuration)
    {
        $driveDuration = $root->stats()->has('drive_duration') ? $root->stats()->get('drive_duration')->get() : 0;
        // totalStopDuration is the sum of gaps between trips

        $total = $driveDuration + $totalStopDuration;

        if ($total == 0) {
            return [
                'running_percent' => 0,
                'stop_percent'    => 0,
            ];
        }

        return [
            'running_percent' => round(($driveDuration / $total) * 100, 1),
            'stop_percent'    => round(($totalStopDuration / $total) * 100, 1),
        ];
    }
    
    /**
     * Calculate running vs stop ratio for a trip (with stop duration as gap before trip)
     */
    protected function calculateRunningVsStopForTrip($group, $stopDuration)
    {
        $driveDuration = $group->stats()->has('drive_duration') ? $group->stats()->get('drive_duration')->get() : 0;
        // stopDuration is passed as parameter (time between trips)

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
     * Calculate work state (running time + idle time)
     */
    protected function calculateWorkState($group)
    {
        $driveDuration = $group->stats()->has('drive_duration') 
            ? $group->stats()->get('drive_duration')->get() 
            : 0;
        $idleDuration = $group->stats()->has('engine_idle') 
            ? $group->stats()->get('engine_idle')->get() 
            : 0;
        
        // Work state = running time + idle time
        $workDuration = $driveDuration + $idleDuration;
        
        return Formatter::duration()->human($workDuration, 'standart');
    }

    /**
     * Calculate inactive time
     */
    protected function calculateInactive($root)
    {
        // Inactive = total time - (running + stopped + idle)
        // Connection gaps during trips are automatically included as inactive time
        // since they are not counted in drive_duration, stop_duration, or engine_idle
        $totalDuration = $root->stats()->has('duration') ? $root->stats()->get('duration')->get() : 0;
        $driveDuration = $root->stats()->has('drive_duration') ? $root->stats()->get('drive_duration')->get() : 0;
        $stopDuration  = $root->stats()->has('stop_duration') ? $root->stats()->get('stop_duration')->get() : 0;
        $idleDuration  = $root->stats()->has('engine_idle') ? $root->stats()->get('engine_idle')->get() : 0;

        // Active duration includes: running (drive), stopped, and idle
        $activeDuration   = $driveDuration + $stopDuration + $idleDuration;
        
        // Inactive duration = total time - active time
        // This includes connection gaps during trips (when device connection is cut)
        $inactiveDuration = $totalDuration - $activeDuration;

        // Ensure inactive is not negative (can happen due to rounding or calculation differences)
        if ($inactiveDuration < 0) {
            $inactiveDuration = 0;
        }

        return Formatter::duration()->human($inactiveDuration, 'standart');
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
     * Get trip history URL for a specific trip
     * Opens objects.index (map) with history tab for the trip's start and end times
     * 
     * @param \Tobuli\Entities\Device $device
     * @param string $startTime Trip start time (database format: Y-m-d H:i:s)
     * @param string $endTime Trip end time (database format: Y-m-d H:i:s)
     * @return string|null URL to history page with trip time range
     */
    protected function getTripHistoryUrl($device, $startTime, $endTime)
    {
        if (!$device || !$startTime || !$endTime) {
            return null;
        }

        try {
            // Parse start and end times
            $startDateTime = \Carbon\Carbon::parse($startTime);
            $endDateTime = \Carbon\Carbon::parse($endTime);
            
            $fromDate = $startDateTime->format('Y-m-d');
            $fromTime = $startDateTime->format('H:i');
            $toDate = $endDateTime->format('Y-m-d');
            $toTime = $endDateTime->format('H:i');
        } catch (\Exception $e) {
            Log::warning('TripSummaryReport: Failed to parse trip times for history URL', [
                'device_id' => $device->id,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'error' => $e->getMessage()
            ]);
            return null;
        }
        
        // Build URL to objects.index with query parameters
        // JavaScript will detect these and open history tab
        $url = route('objects.index') . '?' . http_build_query([
            'device_id' => $device->id,
            'from_date' => $fromDate,
            'from_time' => $fromTime,
            'to_date' => $toDate,
            'to_time' => $toTime,
            'tab' => 'history',
        ]);

        return $url;
    }

    /**
     * Get playback URL
     * Opens objects.index (map) with history tab and device/date range
     */
    protected function getPlaybackUrl($device)
    {
        if (!$device) {
            return null;
        }

        // Parse date_from and date_to to separate date and time
        $dateFrom = $this->getDateFrom();
        $dateTo = $this->getDateTo();
        
        // If dates are not set, use current date
        if (!$dateFrom || !$dateTo) {
            $dateFrom = date('Y-m-d 00:00:00');
            $dateTo = date('Y-m-d 23:59:59');
        }
        
        try {
            // Convert to format expected by objects.index (YYYY-MM-DD and HH:MM)
            // Format: 'Y-m-d H:i:s' -> split to date and time
            $fromDateTime = \Carbon\Carbon::parse($dateFrom);
            $toDateTime = \Carbon\Carbon::parse($dateTo);
            
            $fromDate = $fromDateTime->format('Y-m-d');
            $fromTime = $fromDateTime->format('H:i');
            $toDate = $toDateTime->format('Y-m-d');
            $toTime = $toDateTime->format('H:i');
        } catch (\Exception $e) {
            // Fallback to current date if parsing fails
            $fromDate = date('Y-m-d');
            $fromTime = '00:00';
            $toDate = date('Y-m-d');
            $toTime = '23:59';
        }
        
        // Build URL to objects.index with query parameters
        // JavaScript will detect these and open history tab
        $url = route('objects.index') . '?' . http_build_query([
            'device_id' => $device->id,
            'from_date' => $fromDate,
            'from_time' => $fromTime,
            'to_date' => $toDate,
            'to_time' => $toTime,
            'tab' => 'history',
        ]);

        return $url;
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
                        $name = is_object($driver) ? ($driver->name ?? '') : ($driver['name'] ?? '');
                        $idNumber = is_object($driver) ? ($driver->id_number ?? '') : ($driver['id_number'] ?? '');
                        return trim($name . ' ' . $idNumber);
                    }
                }
            }
        }

        // Fallback to device current driver
        if ($device && $device->current_driver_id && $device->driver) {
            $name = $device->driver->name ?? '';
            $idNumber = $device->driver->id_number ?? '';
            return trim($name . ' ' . $idNumber);
        }

        return 'No Dr';
    }

    /**
     * Get odometer value from position
     * 
     * Odometer values can come from:
     * 1. Position's odometer property (set by AppendOdometer action from device sensor)
     * 2. Position parameters (getParameter/hasParameter methods)
     * 3. Position's other array (raw GPS data)
     * 
     * Start Odometer: The cumulative distance reading at the start of a trip
     * End Odometer: The cumulative distance reading at the end of a trip
     */
    protected function getOdometerValue($position)
    {
        if (!$position) {
            return '-';
        }

        $value = null;
        $valueInMeters = false;

        // First, check if position has odometer property (set by AppendOdometer action)
        // This is the most reliable source as it comes from configured device sensors
        if (isset($position->odometer) && $position->odometer !== null && $position->odometer !== '') {
            $value = $position->odometer;
            // Odometer from sensor is typically already in kilometers
            $valueInMeters = false;
        }

        // If not found, check position parameters
        if ($value === null) {
            $meterKeys = ['totaldistance', 'totalDistance', 'distance', 'metric.odometer'];
            $kilometerKeys = ['odometer', 'odometer_value', 'odometer_km', 'mileage'];

            $hasParameterMethod = method_exists($position, 'hasParameter');
            $getParameterMethod = method_exists($position, 'getParameter');

            if ($hasParameterMethod && $getParameterMethod) {
                foreach ($meterKeys as $key) {
                    if ($position->hasParameter($key)) {
                        $value = $position->getParameter($key);
                        $valueInMeters = true;
                        break;
                    }
                }

                if ($value === null) {
                    foreach ($kilometerKeys as $key) {
                        if ($position->hasParameter($key)) {
                            $value = $position->getParameter($key);
                            break;
                        }
                    }
                }
            }

            // If still not found, check position's other array (raw GPS data)
            if ($value === null && isset($position->other) && is_array($position->other)) {
                foreach ($meterKeys as $key) {
                    if (array_key_exists($key, $position->other)) {
                        $value = $position->other[$key];
                        $valueInMeters = true;
                        break;
                    }
                }

                if ($value === null) {
                    foreach ($kilometerKeys as $key) {
                        if (array_key_exists($key, $position->other)) {
                            $value = $position->other[$key];
                            break;
                        }
                    }
                }
            }
        }

        // If no value found, return '-'
        if ($value === null || $value === '') {
            return '-';
        }

        // Clean and validate numeric value
        if (!is_numeric($value)) {
            $value = preg_replace('/[^0-9.\-]/', '', (string)$value);
        }

        if ($value === '' || !is_numeric($value)) {
            return '-';
        }

        $numericValue = (float)$value;

        // Convert from meters to kilometers if needed
        if ($valueInMeters) {
            $numericValue = $numericValue / 1000;
        }

        // Validate non-negative
        if ($numericValue < 0) {
            return '-';
        }

        return Formatter::distance()->human($numericValue);
    }

    /**
     * Calculate inactive time for a group (trip)
     */
    protected function calculateInactiveForGroup($group, $stopDurationBetweenTrips = 0)
    {
        // Inactive = total time - (running + stopped + idle)
        // Connection gaps during trips are automatically included as inactive time
        // since they are not counted in drive_duration, stop_duration, or engine_idle
        // Note: stopDurationBetweenTrips is the gap before this trip, not part of the trip itself
        $totalDuration = $group->stats()->has('duration') ? $group->stats()->get('duration')->get() : 0;
        $driveDuration = $group->stats()->has('drive_duration') ? $group->stats()->get('drive_duration')->get() : 0;
        $idleDuration = $group->stats()->has('engine_idle') ? $group->stats()->get('engine_idle')->get() : 0;

        // Active duration includes: running (drive) and idle
        // Stop duration is between trips, not during the trip, so don't include it here
        $activeDuration = $driveDuration + $idleDuration;
        
        // Inactive duration = total time - active time
        // This includes connection gaps during trips (when device connection is cut)
        $inactiveDuration = $totalDuration - $activeDuration;

        // Ensure inactive is not negative (can happen due to rounding or calculation differences)
        if ($inactiveDuration < 0) {
            $inactiveDuration = 0;
        }

        return Formatter::duration()->human($inactiveDuration, 'standart');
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
     * Get status color for a trip based on group stats
     * Status colors:
     * - Moving (Green): When device is moving (has drive_duration)
     * - Idle (Yellow): When engine is on but not moving (has engine_idle)
     * - Stop (Red): When device is stopped (has stop_duration)
     * - Inactive (Blue): When device is inactive (no activity)
     * - Never Connected (Gray): When device never connected
     */
    protected function getTripStatusColor($group, $device)
    {
        // Get device icon colors or default from config
        $iconColors = $device->icon_colors ?? [];
        $defaultColors = settings('device.status_colors.colors', [
            'moving' => 'green',
            'stopped' => 'yellow',
            'offline' => 'red',
            'engine' => 'yellow',
        ]);

        // Determine status based on group stats
        $hasDriveDuration = $group->stats()->has('drive_duration') && $group->stats()->get('drive_duration')->get() > 0;
        $hasEngineIdle = $group->stats()->has('engine_idle') && $group->stats()->get('engine_idle')->get() > 0;
        $hasStopDuration = $group->stats()->has('stop_duration') && $group->stats()->get('stop_duration')->get() > 0;
        // Work state = running + idle, so check if either exists
        $hasDriveDuration = $group->stats()->has('drive_duration') && $group->stats()->get('drive_duration')->get() > 0;
        $hasEngineWork = $hasDriveDuration || $hasEngineIdle;

        // Status priority: Moving > Idle > Stop > Inactive
        if ($hasDriveDuration) {
            // Moving (Green)
            $color = $iconColors['moving'] ?? $defaultColors['moving'] ?? 'green';
            return $this->normalizeColor($color, '#00FF00');
        } elseif ($hasEngineIdle || $hasEngineWork) {
            // Idle (Yellow) - Engine on but not moving
            $color = $iconColors['engine'] ?? $defaultColors['engine'] ?? 'yellow';
            return $this->normalizeColor($color, '#FFFF00');
        } elseif ($hasStopDuration) {
            // Stop (Red)
            $color = $iconColors['stopped'] ?? $defaultColors['stopped'] ?? 'yellow';
            return $this->normalizeColor($color, '#FF0000');
        } else {
            // Inactive (Blue) or Never Connected (Gray)
            // Check if device is offline
            if (!$device->active) {
                $color = $iconColors['offline'] ?? $defaultColors['offline'] ?? 'red';
                return $this->normalizeColor($color, '#808080');
            }
            // Default to inactive (blue)
            return '#0000FF'; // Blue for inactive
        }
    }
    
    /**
     * Get status color for a column based on value
     * Always returns color regardless of value (as per user requirement)
     */
    protected function getColumnStatusColor($columnName, $value, $group, $device)
    {
        $iconColors = $device->icon_colors ?? [];
        $defaultColors = settings('device.status_colors.colors', [
            'moving' => 'green',
            'stopped' => 'yellow',
            'offline' => 'red',
            'engine' => 'yellow',
        ]);
        
        switch ($columnName) {
            case 'running':
                // Moving (Green) - always show color
                $color = $iconColors['moving'] ?? $defaultColors['moving'] ?? 'green';
                return $this->normalizeColor($color, '#00FF00');
            case 'idle':
                // Idle (Yellow) - always show color
                $color = $iconColors['engine'] ?? $defaultColors['engine'] ?? 'yellow';
                return $this->normalizeColor($color, '#FFFF00');
            case 'stop':
                // Stop (Red) - always show color
                $color = $iconColors['stopped'] ?? $defaultColors['stopped'] ?? 'yellow';
                return $this->normalizeColor($color, '#FF0000');
            case 'inactive':
                // Inactive (Blue) - always show color
                // Check if device is offline (Never Connected - Gray)
                if ($device && !$device->active) {
                    return '#808080'; // Gray for Never Connected
                }
                return '#0000FF'; // Blue for Inactive
        }
        
        return 'transparent'; // Default for unknown columns
    }
    
    /**
     * Normalize color to hex format
     */
    protected function normalizeColor($color, $default = '#000000')
    {
        if (empty($color)) {
            return $default;
        }
        
        // If already hex format
        if (strpos($color, '#') === 0) {
            return $color;
        }
        
        // Convert color name to hex
        $colorMap = [
            'green' => '#00FF00',
            'yellow' => '#FFFF00',
            'red' => '#FF0000',
            'blue' => '#0000FF',
            'gray' => '#808080',
            'grey' => '#808080',
        ];
        
        if (isset($colorMap[strtolower($color)])) {
            return $colorMap[strtolower($color)];
        }
        
        // Try to convert if it's a hex number without #
        if (ctype_xdigit($color)) {
            return '#' . $color;
        }
        
        return $default;
    }

    /**
     * Override generateDevice to set current device
     * 
     * DATA SOURCE EXPLANATION:
     * ========================
     * 
     * 1. DEVICE DATA:
     *    - Source: devices table
     *    - Relationship: devices.traccar_device_id -> traccar_devices.id
     *    - Fields used: name, imei, vehicle_brand, vehicle_model, etc.
     * 
     * 2. TRACCAR DEVICE DATA:
     *    - Source: traccar_devices table
     *    - Access: $device->traccar (hasOne relationship)
     *    - Contains: latestPosition_id, database_id, speed, time, etc.
     * 
     * 3. POSITIONS DATA (GPS locations):
     *    - Source: positions_{traccar_device_id} table in ANOTHER database
     *    - Database: Specified by traccar_devices.database_id
     *    - Access: $device->positions() or $device->traccar->positions()
     *    - Table name: "positions_" + traccar_device_id
     *    - Example: If traccar_device_id = 123, table is "positions_123"
     *    - Connection: Automatically handled by TraccarDevice model
     *    - Contains: latitude, longitude, time, speed, distance, etc.
     * 
     * 4. DISTANCE CALCULATION:
     *    - Calculated from positions table by DeviceHistory system
     *    - Uses Haversine formula or stored distance field
     *    - Automatically handled by Distance action class
     * 
     * 5. DEPARTMENT DATA:
     *    - Source: user_device_pivot -> device_groups
     *    - See getDepartment() method for details
     * 
     * HOW IT WORKS:
     * ------------
     * - DeviceHistoryReport (parent class) calls getDeviceHistoryData($device)
     * - This queries positions from positions_{id} table in other DB
     * - Groups positions into drive/stop segments (trips)
     * - Calculates statistics (distance, speed, duration, etc.)
     * - Returns grouped data with statistics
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

        // If no data, return empty row instead of null
        if ($this->isEmptyResult($data)) {
            // Return empty data structure with zeros
            $emptyTableData = $this->getEmptyTable($device);
            return [
                'meta'   => $this->getDeviceMeta($device),
                'table'  => $emptyTableData,
                'totals' => []
            ];
        }

        // Validate data structure before accessing
        if (!is_array($data) || !isset($data['root']) || !is_object($data['root'])) {
            // Invalid data structure, return empty table
            $emptyTableData = $this->getEmptyTable($device);
            return [
                'meta'   => $this->getDeviceMeta($device),
                'table'  => $emptyTableData,
                'totals' => []
            ];
        }

        // Ensure group is initialized before aggregating stats
        if (!isset($this->group) || !$this->group) {
            $this->group = new Group('report');
        }

        // Aggregate stats across all devices for totals row
        $this->group->applyArray($data['root']->stats()->only([
            'distance',
            'drive_duration',
            'stop_duration',
            'engine_idle',
            'engine_work',
            'speed_avg',
            'speed_max',
            'overspeed_count',
        ]));

        // Track earliest start and latest end positions across all devices for working days calculation
        try {
            $startPos = $data['root']->getStartPosition();
            $endPos = $data['root']->getEndPosition();
            
            if ($startPos && isset($startPos->time)) {
                if (!isset($this->earliestStartPosition) || 
                    Carbon::parse($startPos->time)->lt(Carbon::parse($this->earliestStartPosition->time))) {
                    $this->earliestStartPosition = $startPos;
                }
            }
            
            if ($endPos && isset($endPos->time)) {
                if (!isset($this->latestEndPosition) || 
                    Carbon::parse($endPos->time)->gt(Carbon::parse($this->latestEndPosition->time))) {
                    $this->latestEndPosition = $endPos;
                }
            }
        } catch (\Exception $e) {
            Log::warning('Error tracking start/end positions in generateDevice: ' . $e->getMessage());
        }

        // Get table data with device context
        $tableData = $this->getTable($data);

        return [
            'meta'   => $this->getDeviceMeta($device) + $this->getHistoryMeta($data['root']),
            'table'  => $tableData,
            'totals' => $this->getTotals($data['root'])
        ];
    }

    /**
     * Override generate to load company and branch relationships
     */
    protected function generate()
    {
        $this->group = new Group('report');
        
        // Initialize position tracking for working days calculation
        $this->earliestStartPosition = null;
        $this->latestEndPosition = null;
        
        // Initialize total stop duration tracking
        $this->totalStopDurationAcrossDevices = 0;

        // Load devices with company and branch relationships for better performance
        $this->getDevicesQuery()
            ->with(['company', 'branch'])
            ->chunk(1000, function ($devices) {
                foreach ($devices as $device) {
                    try {
                        $data = $this->generateDevice($device);

                        if ($this->getSkipBlankResults() && empty($data))
                            continue;

                        $this->items[] = $data ? $data : [
                            'meta' => $this->getDeviceMeta($device),
                            'error' => trans('front.nothing_found_request')
                        ];
                    } catch (\Exception $e) {
                        // Log error but continue processing other devices
                        Log::error('TripSummaryReport: Error processing device ' . $device->id . ': ' . $e->getMessage(), [
                            'device_id' => $device->id,
                            'device_name' => $device->name ?? 'Unknown',
                            'exception' => $e->getMessage(),
                            'trace' => $e->getTraceAsString()
                        ]);
                        
                        // Try to get device meta, but use empty array if it fails
                        $meta = [];
                        try {
                            $meta = $this->getDeviceMeta($device);
                        } catch (\Exception $metaException) {
                            Log::warning('TripSummaryReport: Failed to get device meta for device ' . $device->id . ': ' . $metaException->getMessage());
                        }
                        
                        // Add error entry to ensure device appears in report with error message
                        $this->items[] = [
                            'meta' => $meta,
                            'error' => trans('front.nothing_found_request') . ' (' . $e->getMessage() . ')'
                        ];
                    }
                }
            });

        // Ensure group exists before accessing stats
        if (!isset($this->group) || !$this->group) {
            $this->group = new Group('report');
        }

        $this->totals = $this->getDataFromGroup($this->group, $this->group->stats()->keys());
    }

    /**
     * After generating all devices, create totals row from aggregated stats
     */
    protected function afterGenerate()
    {
        // Calculate totals from aggregated group stats
        if (count($this->items) > 0) {
            // Ensure group exists before accessing
            if (!isset($this->group) || !$this->group) {
                $this->group = new Group('report');
            }
            
            // Get aggregated totals from $this->group
            $aggregatedTotals = $this->getTotals($this->group);
            
            // Calculate time totals from aggregated group stats
            $this->calculateTimeTotals();
            
            // Store totals for use in view
            $this->totals = $aggregatedTotals;
        }
    }

    /**
     * Calculate formatted time totals from aggregated group stats
     * Stores totals in $this->timeTotals property for access by view
     */
    protected function calculateTimeTotals()
    {
        if (!isset($this->group) || !$this->group) {
            $this->timeTotals = [
                'running' => '0' . trans('front.second_short'),
                'stop' => '0' . trans('front.second_short'),
                'work' => '0' . trans('front.second_short'),
                'idle' => '0' . trans('front.second_short'),
                'inactive' => '0' . trans('front.second_short'),
                'working_days' => '0',
            ];
            return;
        }

        try {
            // Get raw time values in seconds from aggregated stats
            $driveDuration = $this->group->stats()->has('drive_duration') 
                ? $this->group->stats()->get('drive_duration')->get() 
                : 0;
            
            // Stop duration is calculated as time between trips, not from stats
            // Use the accumulated total stop duration across all devices
            $stopDuration = $this->totalStopDurationAcrossDevices;
            
            // Work state = running time + idle time
            $engineIdle = $this->group->stats()->has('engine_idle') 
                ? $this->group->stats()->get('engine_idle')->get() 
                : 0;
            $engineWork = $driveDuration + $engineIdle; // Work = running + idle
            
            // Calculate inactive: duration - (drive_duration + stop_duration + engine_idle)
            // Connection gaps during trips are automatically included as inactive time
            $totalDuration = $this->group->stats()->has('duration') 
                ? $this->group->stats()->get('duration')->get() 
                : 0;
            
            // Active duration includes: running (drive), stopped, and idle
            $activeDuration = $driveDuration + $stopDuration + $engineIdle;
            
            // Inactive duration = total time - active time
            // This includes connection gaps during trips (when device connection is cut)
            $inactiveDuration = $totalDuration - $activeDuration;
            
            // Ensure inactive is not negative
            if ($inactiveDuration < 0) {
                $inactiveDuration = 0;
            }
            
            // Calculate total working days from tracked earliest start and latest end positions
            $workingDays = 0;
            if (isset($this->earliestStartPosition) && isset($this->latestEndPosition) && 
                isset($this->earliestStartPosition->time) && isset($this->latestEndPosition->time)) {
                try {
                    $startDate = Carbon::parse($this->earliestStartPosition->time)->startOfDay();
                    $endDate = Carbon::parse($this->latestEndPosition->time)->startOfDay();
                    $days = $startDate->diffInDays($endDate) + 1;
                    $workingDays = round($days, 1);
                } catch (\Exception $e) {
                    Log::warning('Error calculating working days from tracked positions: ' . $e->getMessage());
                    $workingDays = 0;
                }
            }
            
            // Format each time value using Formatter::duration()->human() with 'standart' format
            $this->timeTotals = [
                'running' => Formatter::duration()->human($driveDuration, 'standart'),
                'stop' => Formatter::duration()->human($stopDuration, 'standart'),
                'work' => Formatter::duration()->human($engineWork, 'standart'),
                'idle' => Formatter::duration()->human($engineIdle, 'standart'),
                'inactive' => Formatter::duration()->human($inactiveDuration, 'standart'),
                'working_days' => (string)$workingDays,
            ];
        } catch (\Exception $e) {
            Log::warning('Error calculating time totals in calculateTimeTotals: ' . $e->getMessage());
            // Default to zeros on error
            $this->timeTotals = [
                'running' => '0' . trans('front.second_short'),
                'stop' => '0' . trans('front.second_short'),
                'work' => '0' . trans('front.second_short'),
                'idle' => '0' . trans('front.second_short'),
                'inactive' => '0' . trans('front.second_short'),
                'working_days' => '0',
            ];
        }
    }

    /**
     * Get formatted time totals for display in view
     * 
     * @return array Array with keys: running, stop, work, idle, inactive, working_days
     */
    public function getTimeTotals()
    {
        if (!isset($this->timeTotals)) {
            // If not calculated yet, return defaults
            return [
                'running' => '0' . trans('front.second_short'),
                'stop' => '0' . trans('front.second_short'),
                'work' => '0' . trans('front.second_short'),
                'idle' => '0' . trans('front.second_short'),
                'inactive' => '0' . trans('front.second_short'),
                'working_days' => '0',
            ];
        }
        
        return $this->timeTotals;
    }
}

