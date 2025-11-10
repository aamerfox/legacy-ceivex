<?php

namespace Tobuli\Reports\Reports;

use Tobuli\History\Actions\AppendDateUserZone;
use Tobuli\History\Actions\Distance;
use Tobuli\History\Actions\GroupDailySplit;
use Tobuli\History\Group;
use Tobuli\Reports\DeviceHistoryReport;
use Formatter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;

class DaywiseDistanceReport extends DeviceHistoryReport
{
    const TYPE_ID = 100;

    protected $disableFields = ['geofences', 'speed_limit', 'stops', 'show_addresses', 'zones_instead'];

    public function typeID()
    {
        return self::TYPE_ID;
    }

    public function title()
    {
        return trans('front.daywise_distance_report');
    }

    protected function getActionsList()
    {
        // Note: We query positions directly, so these actions are not strictly needed
        // But keeping them for compatibility and in case DeviceHistory is used elsewhere
        return [
            AppendDateUserZone::class,
            Distance::class,
            GroupDailySplit::class,
        ];
    }

    protected $allDeviceData = [];
    
    /**
     * Date range calculated once and reused for all devices
     * @var array
     */
    protected $dateRange = [];
    
    /**
     * Start date for filtering (Carbon instance)
     * @var \Carbon\Carbon
     */
    protected $startDate;
    
    /**
     * End date for filtering (Carbon instance)
     * @var \Carbon\Carbon
     */
    protected $endDate;

    /**
     * Override isEmptyResult to always include devices, even if they have no data
     * This ensures all selected vehicles appear in the report with zero distances
     */
    protected function isEmptyResult($data)
    {
        // Always return false to include all devices, even those with no data
        // This allows vehicles with zero distance to still appear in the report
        return false;
    }

    protected function generate()
    {
        $this->group = new Group('report');
        $this->allDeviceData = [];
        
        // Calculate date range once for all devices (performance optimization)
        $this->calculateDateRange();

        // Load devices with users and their companies, plus device company and branch relationships
        $this->getDevicesQuery()
            ->with(['users.company', 'company', 'branch'])
            ->chunk(1000, function ($devices) {
            foreach ($devices as $device) {
                try {
                    $deviceData = $this->generateDevice($device);
                    // Always include device data, even if null (will create row with zeros)
                    if ($deviceData) {
                        $this->allDeviceData[] = $deviceData;
                    } else {
                        // Create device data with zeros if generateDevice returns null
                        $this->allDeviceData[] = $this->createEmptyDeviceData($device);
                    }
                } catch (\Exception $e) {
                    // Log error but continue processing other devices
                    Log::error('DaywiseDistanceReport: Error processing device ' . $device->id . ': ' . $e->getMessage());
                    // Still create empty device data to ensure all devices appear
                    $this->allDeviceData[] = $this->createEmptyDeviceData($device);
                }
            }
        });
    }
    
    /**
     * Calculate date range once and store as class properties
     * This ensures consistency and improves performance
     */
    protected function calculateDateRange()
    {
        $this->startDate = \Carbon\Carbon::parse($this->date_from)->startOfDay();
        $this->endDate = \Carbon\Carbon::parse($this->date_to)->startOfDay();
        
        // Ensure end date is at least equal to start date
        if ($this->endDate->lt($this->startDate)) {
            $this->endDate = $this->startDate->copy();
        }
        
        // Generate array of all dates in the selected range
        $this->dateRange = [];
        $currentDate = $this->startDate->copy();
        while ($currentDate->lte($this->endDate)) {
            $dateKey = $currentDate->format('Y-m-d');
            $this->dateRange[$dateKey] = [
                'date' => $dateKey,
                'day' => $currentDate->format('j'),
                'month' => $currentDate->format('n'),
                'year' => $currentDate->format('Y'),
            ];
            $currentDate->addDay();
        }
    }
    
    /**
     * Create empty device data structure for devices with no history data
     * Ensures all selected devices appear in the report
     */
    protected function createEmptyDeviceData($device)
    {
        $meta = $this->getDeviceMeta($device);
        $companyName = $this->getCompanyName($device);
        $branchName = $this->getBranchName($device);
        
        $row = [
            'company_name' => $companyName,
            'branch' => $branchName,
            'vehicle' => $device->name ?? '-',
            'type' => $this->getVehicleType($device),
            'brand' => $this->getVehicleBrand($device),
            'model' => $this->getVehicleModel($device),
            'total_distance' => 0,
        ];
        
        // Add daily distance columns with zero values
        foreach ($this->dateRange as $dateKey => $dateInfo) {
            $dayKey = 'date_' . $dateKey;
            $row[$dayKey] = 0;
        }
        
        return [
            'meta' => $meta,
            'table' => [
                'rows' => [$row],
                'date_range' => $this->dateRange,
            ],
        ];
    }
    
    /**
     * Extract company name from device
     * Priority: device->company > user->company
     */
    protected function getCompanyName($device)
    {
        if (!$device) {
            return '-';
        }
        
        try {
            // First priority: Device's direct company relationship
            if ($device->company_id && $device->company) {
                return $device->company->name ?? '-';
            }
            
            // Fallback: Get from first user's company
            if ($device->users && $device->users->count() > 0) {
                $firstUser = $device->users->first();
                if ($firstUser && $firstUser->company) {
                    return $firstUser->company->name ?? '-';
                }
            }
        } catch (\Exception $e) {
            Log::warning('DaywiseDistanceReport: Failed to fetch company for device ' . $device->id . ': ' . $e->getMessage());
        }
        
        return '-';
    }
    
    /**
     * Extract branch name from device
     */
    protected function getBranchName($device)
    {
        if (!$device) {
            return '-';
        }
        
        try {
            if ($device->branch_id && $device->branch) {
                return $device->branch->name ?? '-';
            }
        } catch (\Exception $e) {
            Log::warning('DaywiseDistanceReport: Failed to fetch branch for device ' . $device->id . ': ' . $e->getMessage());
        }
        
        return '-';
    }
    
    /**
     * Get vehicle type with fallback
     */
    protected function getVehicleType($device)
    {
        if (!$device) {
            return '-';
        }
        
        return $device->vehicle_type ?? $device->device_model ?? '-';
    }
    
    /**
     * Get vehicle brand
     */
    protected function getVehicleBrand($device)
    {
        if (!$device) {
            return '-';
        }
        
        return $device->vehicle_brand ?? '-';
    }
    
    /**
     * Get vehicle model
     */
    protected function getVehicleModel($device)
    {
        if (!$device) {
            return '-';
        }
        
        return $device->vehicle_model ?? '-';
    }

    protected function generateDevice($device)
    {
        // Step 1: Error Handling & Validation
        // Check for device errors before processing
        if ($error = $this->precheckError($device)) {
            return [
                'meta' => $this->getDeviceMeta($device),
                'error' => $error,
                'table' => [
                    'rows' => [],
                    'date_range' => $this->dateRange,
                ],
            ];
        }
        
        // Check if device has traccar_device_id
        if (!$device->traccar_device_id) {
            Log::warning('DaywiseDistanceReport: Device ' . $device->id . ' has no traccar_device_id');
            return $this->createEmptyDeviceData($device);
        }
        
        // Get positions table name and connection
        $tableName = 'positions_' . $device->traccar_device_id;
        $connection = 'traccar_mysql';
        
        // Try to get the correct connection from device if available
        try {
            if ($device->traccar && method_exists($device->traccar, 'getDatabaseName')) {
                $dbName = $device->traccar->getDatabaseName();
                if ($dbName) {
                    $connection = $dbName;
                }
            } else {
                // Fallback: Get connection from positions relationship
                $connection = $device->positions()->getRelated()->getConnectionName();
            }
        } catch (\Exception $e) {
            Log::warning('DaywiseDistanceReport: Could not get database connection for device ' . $device->id . ', using default: ' . $e->getMessage());
        }
        
        // Check if table exists
        $tableExists = false;
        try {
            $tableExists = Schema::connection($connection)->hasTable($tableName);
        } catch (\Exception $e) {
            Log::warning('DaywiseDistanceReport: Could not check table existence for device ' . $device->id . ': ' . $e->getMessage());
        }
        
        if (!$tableExists) {
            Log::warning('DaywiseDistanceReport: Table ' . $tableName . ' does not exist for device ' . $device->id);
            return $this->createEmptyDeviceData($device);
        }
        
        $meta = $this->getDeviceMeta($device);
        $companyName = $this->getCompanyName($device);
        $branchName = $this->getBranchName($device);
        
        // Initialize daily distances array with date keys (all zeros)
        $dailyDistances = [];
        foreach ($this->dateRange as $dateKey => $dateInfo) {
            $dailyDistances[$dateKey] = 0.0; // Use float for precision
        }
        
        $totalDistance = 0.0;
        
        // Query positions directly from traccar positions table
        try {
            $dateFrom = $this->startDate->format('Y-m-d H:i:s');
            $dateTo = $this->endDate->copy()->endOfDay()->format('Y-m-d H:i:s');
            
            // Query positions with distance field, grouped by date
            $positions = DB::connection($connection)
                ->table($tableName)
                ->select([
                    'time',
                    'distance',
                    DB::raw('DATE(time) as date')
                ])
                ->whereBetween('time', [$dateFrom, $dateTo])
                ->where('valid', '>', 0)
                ->orderBy('time')
                ->get();
            
            Log::info('DaywiseDistanceReport: Device ' . $device->id . ' - Found ' . $positions->count() . ' positions between ' . $dateFrom . ' and ' . $dateTo);
            
            // Group positions by date and sum distance
            foreach ($positions as $position) {
                if (!isset($position->distance) || $position->distance === null || $position->distance <= 0) {
                    continue;
                }
                
                // Get date key from position time
                $positionDate = \Carbon\Carbon::parse($position->time)->startOfDay()->format('Y-m-d');
                
                // Only process if date is within our date range
                if (isset($dailyDistances[$positionDate])) {
                    $distanceValue = (float) $position->distance;
                    $dailyDistances[$positionDate] += $distanceValue;
                    $totalDistance += $distanceValue;
                }
            }
            
        } catch (QueryException $e) {
            // Handle case where table doesn't exist (caught by exception)
            if (str_contains($e->getMessage(), '1146') || str_contains($e->getMessage(), "doesn't exist")) {
                Log::warning('DaywiseDistanceReport: Table ' . $tableName . ' does not exist for device ' . $device->id . ' (exception caught)');
                return $this->createEmptyDeviceData($device);
            } else {
                // Re-throw if it's a different error
                Log::error('DaywiseDistanceReport: Database error for device ' . $device->id . ': ' . $e->getMessage());
                throw $e;
            }
        } catch (\Exception $e) {
            Log::error('DaywiseDistanceReport: Error querying positions for device ' . $device->id . ': ' . $e->getMessage());
            // Continue with zeros if query fails
        }
        
        // Verify total_distance matches sum of daily distances (data consistency check)
        $sumOfDailyDistances = array_sum($dailyDistances);
        if (abs($totalDistance - $sumOfDailyDistances) > 0.01) {
            // If mismatch, use sum of daily distances as source of truth
            Log::warning('DaywiseDistanceReport: Total distance mismatch for device ' . $device->id . '. Total: ' . $totalDistance . ', Sum: ' . $sumOfDailyDistances . '. Using sum.');
            $totalDistance = $sumOfDailyDistances;
        }
        
        // Build the row for this device
        $row = [
            'company_name' => $companyName,
            'branch' => $branchName,
            'vehicle' => $device->name ?? '-',
            'type' => $this->getVehicleType($device),
            'brand' => $this->getVehicleBrand($device),
            'model' => $this->getVehicleModel($device),
            'total_distance' => round($totalDistance, 2), // Round to 2 decimal places
        ];
        
        // Add daily distance columns using date keys
        foreach ($this->dateRange as $dateKey => $dateInfo) {
            $dayKey = 'date_' . $dateKey;
            $row[$dayKey] = round($dailyDistances[$dateKey] ?? 0.0, 2);
        }
        
        return [
            'meta' => $meta,
            'table' => [
                'rows' => [$row],
                'date_range' => $this->dateRange,
            ],
        ];
    }
    

    protected function afterGenerate()
    {
        // Edge case handling: Validate allDeviceData exists and is not empty
        if (empty($this->allDeviceData) || !is_array($this->allDeviceData)) {
            return;
        }
        
        // Validate that we have at least one device with valid structure
        $firstDeviceData = null;
        foreach ($this->allDeviceData as $deviceData) {
            if (!empty($deviceData['table']['date_range'])) {
                $firstDeviceData = $deviceData;
                break;
            }
        }
        
        if (!$firstDeviceData) {
            // No valid device data found, but we should still try to create empty structure
            if (!empty($this->dateRange)) {
                $this->items[] = [
                    'meta' => [],
                    'table' => [
                        'rows' => [],
                        'totals' => [
                            'total_distance' => 0,
                            'daily_totals' => array_fill_keys(array_keys($this->dateRange), 0),
                        ],
                        'date_range' => $this->dateRange,
                    ],
                ];
            }
            return;
        }
        
        // Use date range from first valid device (should be same for all due to calculateDateRange)
        $dateRange = $firstDeviceData['table']['date_range'];
        
        // Combine all device data into a single table
        $allRows = [];
        $totals = [
            'total_distance' => 0.0,
            'daily_totals' => []
        ];
        
        // Initialize daily totals
        foreach ($dateRange as $dateKey => $dateInfo) {
            $totals['daily_totals'][$dateKey] = 0.0;
        }
        
        foreach ($this->allDeviceData as $deviceData) {
            // Validate device data structure
            if (empty($deviceData['table']['rows']) || !is_array($deviceData['table']['rows'])) {
                continue;
            }
            
            $row = $deviceData['table']['rows'][0];
            if (!is_array($row)) {
                continue;
            }
            
            $allRows[] = $row;
            
            // Calculate totals with type validation
            $rowTotalDistance = isset($row['total_distance']) ? (float) $row['total_distance'] : 0.0;
            $totals['total_distance'] += $rowTotalDistance;
            
            // Calculate daily totals using date keys
            foreach ($dateRange as $dateKey => $dateInfo) {
                $dayKey = 'date_' . $dateKey;
                $dayValue = isset($row[$dayKey]) ? (float) $row[$dayKey] : 0.0;
                $totals['daily_totals'][$dateKey] += $dayValue;
            }
        }
        
        // Round totals for display
        $totals['total_distance'] = round($totals['total_distance'], 2);
        foreach ($totals['daily_totals'] as $dateKey => $value) {
            $totals['daily_totals'][$dateKey] = round($value, 2);
        }
        
        // Verify totals consistency
        $sumOfDailyTotals = array_sum($totals['daily_totals']);
        if (abs($totals['total_distance'] - $sumOfDailyTotals) > 0.01) {
            Log::warning('DaywiseDistanceReport: Total distance mismatch in afterGenerate. Sum: ' . $sumOfDailyTotals . ', Total: ' . $totals['total_distance']);
            // Use sum as source of truth
            $totals['total_distance'] = round($sumOfDailyTotals, 2);
        }
        
        // Get meta from first device (or use empty array if not available)
        $meta = !empty($firstDeviceData['meta']) ? $firstDeviceData['meta'] : [];
        
        // Create a single item with all rows combined
        $this->items[] = [
            'meta' => $meta,
            'table' => [
                'rows' => $allRows,
                'totals' => $totals,
                'date_range' => $dateRange,
            ],
        ];
    }
}
