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
        $positions = DB::connection('traccar_mysql')
            ->table('positions_' . $device->traccar_device_id)
            ->whereBetween('time', [$this->getDateFrom(), $this->getDateTo()])
            ->orderBy('time')
            ->get();
            
        Log::info('SpeedReport: Device ' . $device->id . ' - Found ' . $positions->count() . ' positions between ' . $this->getDateFrom() . ' and ' . $this->getDateTo());

        if ($positions->count() == 0) {
            // Return a structure with a default row showing '-' for all fields
            $row = [
                'row_number' => 1,
                'site' => '-',
                'category' => $this->getDeviceCategory($device),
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
        
        // Fetch driver information
        $driverData = $this->getDriverData($device);
        
        // Get site from first position in the time range
        $firstPosition = $positions->first();
        $site = $this->getSiteFromPosition($firstPosition, $device);
        
        // Create a single row with calculated data - normalize all fields to '-'
        $row = [
            'row_number' => 1,
            'site' => $site,
            'category' => $this->getDeviceCategory($device),
            'plate_number' => $device->plate_number ?: '-',
            'start_at' => $this->getDateFrom(),
            'end_at' => $this->getDateTo(),
            'speed_max' => $maxSpeed,
            'speed_avg' => round($avgSpeed, 2),
            'driver' => $driverData['name'],
            'phone' => $driverData['phone'],
            'description' => $driverData['description'],
        ];
        
        Log::info('SpeedReport: Device ' . $device->id . ' - Successfully processed with site: ' . $site . ', max speed: ' . $maxSpeed . ', avg speed: ' . $avgSpeed);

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
     * Get site information from position data using geofence lookup
     */
    protected function getSiteFromPosition($position, $device)
    {
        // Check if position has valid coordinates
        if (!$position || !$position->latitude || !$position->longitude) {
            return '-';
        }

        try {
            // Get user from device's users relationship
            $user = $device->users()->first();
            if (!$user) {
                return '-';
            }
            
            // Use DB-accelerated geofence containment
            $geofence = DB::table('geofences')
                ->where('user_id', $user->id)
                ->where('active', 1)
                ->where(function($query) use ($position) {
                    $query->where(function($q) use ($position) {
                        $q->where('type', 'polygon')
                          ->whereRaw("ST_CONTAINS(polygon, POINT(?, ?))", [$position->longitude, $position->latitude]);
                    })->orWhere(function($q) use ($position) {
                        $q->where('type', 'circle')
                          ->whereRaw("ST_DISTANCE_SPHERE_2D(?, ?, 
                            SUBSTRING_INDEX(SUBSTRING_INDEX(center, 'lat\":', -1), ',', 1),
                            SUBSTRING_INDEX(SUBSTRING_INDEX(center, 'lng\":', -1), '}', 1)
                          ) <= radius", [$position->latitude, $position->longitude]);
                    });
                })
                ->first();
                
            if ($geofence) {
                return $geofence->name;
            }
            
            // Fallback to address resolution if no geofence found
            return $this->getAddressFromPosition($position, $user);
            
        } catch (\Exception $e) {
            // Log error but don't break the report
            Log::warning('Failed to fetch site for device ' . $device->id . ': ' . $e->getMessage());
        }
        
        return '-';
    }

    /**
     * Get address from position as fallback when no geofence found
     */
    protected function getAddressFromPosition($position, $user)
    {
        try {
            // Use GeoLocation service to resolve address
            $geoLocation = new \Tobuli\Helpers\GeoLocation\GeoLocation();
            $address = $geoLocation->resolveLocationHandled($user, $position->latitude, $position->longitude);
            
            return $address ?: '-';
        } catch (\Exception $e) {
            Log::warning('Failed to resolve address for position: ' . $e->getMessage());
            return '-';
        }
    }


    /**
     * Get device category/group name
     */
    protected function getDeviceCategory($device)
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
