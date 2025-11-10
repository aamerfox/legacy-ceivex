<?php

namespace Tobuli\Reports\Reports;

use Tobuli\History\Actions\Distance;
use Tobuli\History\Actions\Duration;
use Tobuli\History\Actions\GroupOverspeed;
use Tobuli\History\Actions\OverspeedStatic;
use Tobuli\History\Actions\Speed;
use Tobuli\History\Actions\Drivers;
use Tobuli\History\Actions\GroupDrive;
use Tobuli\History\Actions\GroupStop;
use Tobuli\Reports\DeviceHistoryReport;
use Tobuli\Entities\UserDriver;
use Tobuli\Entities\Geofence;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;
use Barryvdh\DomPDF\Facade\Pdf;

class SpeedReport extends DeviceHistoryReport
{
    const TYPE_ID = 45;

    public function typeID()
    {
        return self::TYPE_ID;
    }

    public function title()
    {
        return trans('front.speed_report');
    }

    protected function getActionsList()
    {
        return [
            Duration::class,
            Distance::class,
            Speed::class,
            OverspeedStatic::class,
            Drivers::class,
            // Group-creating actions - these are essential for creating groups
            GroupDrive::class,
            GroupStop::class,
            GroupOverspeed::class,
        ];
    }

    protected function generateDevice($device)
    {
        if ($error = $this->precheckError($device))
            return [
                'meta' => $this->getDeviceMeta($device),
                'error' => $error
            ];

        // Get positions directly from database since DeviceHistory is not working
        $tableName = 'positions_' . $device->traccar_device_id;
        
        // Get the correct database connection from the device's positions relationship
        $connection = $device->positions()->getRelated()->getConnectionName();
        $positions = collect();
        
        try {
            $positions = DB::connection($connection)
                ->table($tableName)
                ->whereBetween('time', [$this->getDateFrom(), $this->getDateTo()])
                ->orderBy('time')
                ->get();
                
            Log::info('SpeedReport: Device ' . $device->id . ' - Found ' . $positions->count() . ' positions between ' . $this->getDateFrom() . ' and ' . $this->getDateTo());
        } catch (QueryException $e) {
            // Handle table doesn't exist error (SQLSTATE[42S02])
            if ($e->getCode() == '42S02' || str_contains($e->getMessage(), 'doesn\'t exist') || str_contains($e->getMessage(), 'Base table or view not found')) {
                Log::warning('SpeedReport: Table ' . $tableName . ' does not exist for device ' . $device->id);
                
                // Try to create the table if it doesn't exist
                try {
                    $device->createPositionsTable();
                    Log::info('SpeedReport: Created table ' . $tableName . ' for device ' . $device->id);
                    
                    // Retry the query after creating the table (table will be empty, but that's OK)
                    $positions = DB::connection($connection)
                        ->table($tableName)
                        ->whereBetween('time', [$this->getDateFrom(), $this->getDateTo()])
                        ->orderBy('time')
                        ->get();
                } catch (\Exception $createException) {
                    // If table creation fails or table already exists, just return empty result
                    Log::warning('SpeedReport: Could not create table ' . $tableName . ' for device ' . $device->id . ': ' . $createException->getMessage());
                    $positions = collect();
                }
            } else {
                // Re-throw other database errors
                throw $e;
            }
        }

        // Fetch driver information
        $driverData = $this->getDriverData($device);
        
        // Get company, branch, and group names
        $companyName = $this->getCompanyName($device);
        $branchName = $this->getBranchName($device);
        $groupName = $this->getGroupName($device);
        
        if ($positions->count() == 0) {
            // Return a structure with a default row showing '-' for all fields
            $row = [
                'row_number' => 1,
                'company' => $companyName,
                'branch' => $branchName,
                'group' => $groupName,
                'plate_number' => $device->plate_number ?: '-',
                'start_at' => $this->getDateFrom(),
                'end_at' => $this->getDateTo(),
                'speed_max' => 0,
                'speed_avg' => 0,
                'driver' => '-',
                'phone' => '-',
                'description' => '-',
            ];
            
            return [
                'meta' => $this->getDeviceMeta($device),
                'table' => [
                    'rows' => [$row],
                    'totals' => [],
                ],
                'totals' => [],
                'note' => trans('front.no_data')
            ];
        }

        // Calculate stats manually
        $speeds = $positions->pluck('speed')->filter(function($speed) {
            return $speed > 0;
        });
        
        $maxSpeed = $speeds->max() ?: 0;
        $avgSpeed = $speeds->avg() ?: 0;
        
        // Create a single row with calculated data
        $row = [
            'row_number' => 1,
            'company' => $companyName,
            'branch' => $branchName,
            'group' => $groupName,
            'plate_number' => $device->plate_number ?: '-',
            'start_at' => $this->getDateFrom(),
            'end_at' => $this->getDateTo(),
            'speed_max' => $maxSpeed,
            'speed_avg' => round($avgSpeed, 2),
            'driver' => $driverData['name'],
            'phone' => $driverData['phone'],
            'description' => $driverData['description'],
        ];
        
        Log::info('SpeedReport: Device ' . $device->id . ' - Successfully processed with company: ' . $companyName . ', branch: ' . $branchName . ', group: ' . $groupName . ', max speed: ' . $maxSpeed . ', avg speed: ' . $avgSpeed);

        // Create a mock root group for compatibility with parent class
        $rootGroup = new \Tobuli\History\Group('root');
        $rootGroup->setStartPosition($positions->first());
        $rootGroup->setEndPosition($positions->last());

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
        $this->getDevicesQuery()->chunk(1000, function ($devices) {
            foreach ($devices as $device) {
                $data = $this->generateDevice($device);
                
                // Always add device data, even if no positions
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
     * Override PDF generation to use DomPDF instead of wkhtmltopdf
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
        // Only return true if data is completely empty
        // Don't check root since we handle no-positions case differently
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
            // Log error but don't break the report
            Log::warning('Failed to fetch driver data for device ' . $device->id . ': ' . $e->getMessage());
            return $defaultData;
        }
    }
}
