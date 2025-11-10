<?php

namespace Tobuli\Reports\Reports;

use Tobuli\History\Actions\Distance;
use Tobuli\History\Actions\Duration;
use Tobuli\History\Actions\Drivers;
use Tobuli\History\Actions\GroupDrive;
use Tobuli\History\Actions\GroupStop;
use Tobuli\Reports\DeviceHistoryReport;
use Tobuli\Entities\UserDriver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

class DistanceReport extends DeviceHistoryReport
{
    const TYPE_ID = 102;

    public function typeID()
    {
        return self::TYPE_ID;
    }

    public function title()
    {
        return trans('front.distance_report');
    }

    protected function getActionsList()
    {
        return [
            Duration::class,
            Distance::class,
            Drivers::class,
            GroupDrive::class,
            GroupStop::class,
        ];
    }

    protected function generateDevice($device)
    {
        if ($error = $this->precheckError($device))
            return [
                'meta' => $this->getDeviceMeta($device),
                'error' => $error
            ];

        // Check if positions table exists before querying
        if (!$device->traccar_device_id) {
            Log::warning('DistanceReport: Device ' . $device->id . ' has no traccar_device_id');
            return [
                'meta' => $this->getDeviceMeta($device),
                'error' => trans('front.no_data')
            ];
        }
        
        $tableName = 'positions_' . $device->traccar_device_id;
        $connection = 'traccar_mysql';
        
        // Try to get the correct connection from device if available
        try {
            if ($device->traccar && method_exists($device->traccar, 'getDatabaseName')) {
                $dbName = $device->traccar->getDatabaseName();
                if ($dbName) {
                    $connection = $dbName;
                }
            }
        } catch (\Exception $e) {
            Log::warning('DistanceReport: Could not get database connection for device ' . $device->id . ', using default: ' . $e->getMessage());
        }
        
        // Check if table exists
        if (!Schema::connection($connection)->hasTable($tableName)) {
            Log::warning('DistanceReport: Table ' . $tableName . ' does not exist for device ' . $device->id);
            
            // Return empty result with device info
            $driverData = $this->getDriverData($device);
            $companyName = $this->getCompanyName($device);
            $branchName = $this->getBranchName($device);
            $groupName = $this->getGroupName($device);
            
            $row = [
                'row_number' => 1,
                'company' => $companyName,
                'branch' => $branchName,
                'group' => $groupName,
                'plate_number' => $device->plate_number ?: '-',
                'start_at' => $this->getDateFrom(),
                'end_at' => $this->getDateTo(),
                'distance' => 0,
                'driver' => $driverData['name'],
                'phone' => $driverData['phone'],
                'description' => $driverData['description'],
            ];
            
            return [
                'meta' => $this->getDeviceMeta($device),
                'table' => [
                    'rows' => [$row],
                    'totals' => [],
                ],
                'totals' => [],
                'root' => new \Tobuli\History\Group('root')
            ];
        }

        // Get positions directly from database
        try {
            $positions = DB::connection($connection)
                ->table($tableName)
                ->whereBetween('time', [$this->getDateFrom(), $this->getDateTo()])
                ->where('valid', '>', 0)
                ->orderBy('time')
                ->get();
                
            Log::info('DistanceReport: Device ' . $device->id . ' - Found ' . $positions->count() . ' positions between ' . $this->getDateFrom() . ' and ' . $this->getDateTo());
        } catch (\Exception $e) {
            // Handle case where table doesn't exist (caught by exception)
            if (str_contains($e->getMessage(), '1146') || str_contains($e->getMessage(), "doesn't exist")) {
                Log::warning('DistanceReport: Table ' . $tableName . ' does not exist for device ' . $device->id . ' (exception caught)');
                $positions = collect([]);
            } else {
                // Re-throw if it's a different error
                throw $e;
            }
        }

        // Calculate total distance
        $totalDistance = 0;
        if ($positions->count() > 0) {
            // Sum up all distance values from positions
            foreach ($positions as $position) {
                if (isset($position->distance) && $position->distance > 0) {
                    $totalDistance += $position->distance;
                }
            }
        }

        // Fetch driver information
        $driverData = $this->getDriverData($device);
        
        // Get company, branch, and group information
        $companyName = $this->getCompanyName($device);
        $branchName = $this->getBranchName($device);
        $groupName = $this->getGroupName($device);
        
        // Create a single row with calculated data
        $row = [
            'row_number' => 1,
            'company' => $companyName,
            'branch' => $branchName,
            'group' => $groupName,
            'plate_number' => $device->plate_number ?: '-',
            'start_at' => $this->getDateFrom(),
            'end_at' => $this->getDateTo(),
            'distance' => round($totalDistance * 1000, 2), // Convert km to meters
            'driver' => $driverData['name'],
            'phone' => $driverData['phone'],
            'description' => $driverData['description'],
        ];
        
        Log::info('DistanceReport: Device ' . $device->id . ' - Successfully processed with company: ' . $companyName . ', distance: ' . $row['distance'] . ' meters');

        // Create a mock root group for compatibility with parent class
        $rootGroup = new \Tobuli\History\Group('root');
        if ($positions->count() > 0) {
            $rootGroup->setStartPosition($positions->first());
            $rootGroup->setEndPosition($positions->last());
        }

        return [
            'meta' => $this->getDeviceMeta($device),
            'table' => [
                'rows' => [$row],
                'totals' => [],
            ],
            'totals' => [],
            'root' => $rootGroup
        ];
    }

    /**
     * Override generate to ensure we always show devices
     */
    protected function generate()
    {
        // Eager load relationships to avoid N+1 queries
        $this->getDevicesQuery()
            ->with(['company', 'branch', 'users.deviceGroups', 'traccar'])
            ->chunk(1000, function ($devices) {
                foreach ($devices as $device) {
                    $data = $this->generateDevice($device);
                    
                    // Always add device data
                    $this->items[] = $data ?: [
                        'meta' => $this->getDeviceMeta($device),
                        'error' => trans('front.no_data')
                    ];
                }
            });
    }

    public function getItems()
    {
        if (empty($this->items))
            return [];

        return $this->items;
    }

    /**
     * Override PDF generation to use DomPDF
     */
    public function toPDF()
    {
        return Pdf::loadView($this->getView(), ['report' => $this])
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'Arial'
            ]);
    }

    protected function isEmptyResult($data)
    {
        return empty($data);
    }

    /**
     * Get company name from device
     */
    protected function getCompanyName($device)
    {
        if (!$device) {
            return '-';
        }

        try {
            // Try direct company relationship first
            if ($device->company_id && $device->company) {
                return $device->company->name ?: '-';
            }

            // Fallback: Get from first user's company
            $user = $device->users()->with('company')->first();
            if ($user && $user->company) {
                return $user->company->name ?: '-';
            }
        } catch (\Exception $e) {
            Log::warning('Failed to fetch company for device ' . $device->id . ': ' . $e->getMessage());
        }
        
        return '-';
    }

    /**
     * Get branch name from device
     */
    protected function getBranchName($device)
    {
        if (!$device) {
            return '-';
        }
        
        try {
            if ($device->branch_id && $device->branch) {
                return $device->branch->name ?: '-';
            }
        } catch (\Exception $e) {
            Log::warning('Failed to fetch branch for device ' . $device->id . ': ' . $e->getMessage());
        }
        
        return '-';
    }

    /**
     * Get device group name
     */
    protected function getGroupName($device)
    {
        if (!$device || !$device->group_id) {
            return '-';
        }
        
        try {
            $group = runCacheEntity(\Tobuli\Entities\DeviceGroup::class, $device->group_id)->first();
            return $group ? $group->title : '-';
        } catch (\Exception $e) {
            Log::warning('Failed to fetch device group for device ' . $device->id . ': ' . $e->getMessage());
            return '-';
        }
    }

    /**
     * Get driver data for a device
     */
    protected function getDriverData($device)
    {
        $defaultData = [
            'name' => '-',
            'phone' => '-',
            'description' => '-'
        ];

        if (!$device || !$device->current_driver_id) {
            return $defaultData;
        }

        try {
            $driver = runCacheEntity(UserDriver::class, $device->current_driver_id)->first();
            
            if (!$driver) {
                return $defaultData;
            }

            return [
                'name' => $driver->name ?: '-',
                'phone' => $driver->phone ?: '-',
                'description' => $driver->description ?: '-'
            ];
        } catch (\Exception $e) {
            Log::warning('Failed to fetch driver data for device ' . $device->id . ': ' . $e->getMessage());
            return $defaultData;
        }
    }
}

