<?php

namespace Tobuli\Reports\Reports;

use Tobuli\History\Actions\Distance;
use Tobuli\History\Actions\GroupDailySplit;
use Tobuli\History\Group;
use Tobuli\Reports\DeviceHistoryReport;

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
        return [
            Distance::class,
            GroupDailySplit::class,
        ];
    }

    protected $allDeviceData = [];

    protected function generate()
    {
        $this->group = new Group('report');
        $this->allDeviceData = [];

        // Load devices with users and their companies
        $this->getDevicesQuery()->with(['users.company'])->chunk(1000, function ($devices) {
            foreach ($devices as $device) {
                $deviceData = $this->generateDevice($device);
                if ($deviceData) {
                    $this->allDeviceData[] = $deviceData;
                }
            }
        });
    }

    protected function generateDevice($device)
    {
        $data = $this->getDeviceHistoryData($device);

        if ($this->isEmptyResult($data)) {
            return null;
        }

        $meta = $this->getDeviceMeta($device);
        dd($device->users()->with('company')->first());
        // Get company name from first user's company
        $companyName = '-';
        if ($device->users && $device->users->count() > 0) {
            $firstUser = $device->users->first();
            if ($firstUser && $firstUser->company) {
                $companyName = $firstUser->company->name;
            }
        }

        // Calculate days in the selected month - use the actual date range
        $startDate = \Carbon\Carbon::parse($this->date_from);
        $endDate = \Carbon\Carbon::parse($this->date_to);
        $daysInMonth = $startDate->daysInMonth;
        
        // Initialize daily distances array
        $dailyDistances = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dailyDistances[$day] = 0;
        }

        $totalDistance = 0;

        /** @var Group $group */
        foreach ($data['groups']->all() as $group) {
            if (!$group->stats()->has('distance')) {
                continue;
            }

            $distance = $group->stats()->get('distance');
            $distanceValue = $distance->value();
            
            // Get the date from the group
            $startPosition = $group->getStartPosition();
            if (!$startPosition) {
                continue;
            }
            
            $date = $startPosition->date;
            
            // Get the day of the month
            $dayOfMonth = (int) \Carbon\Carbon::parse($date)->format('j');
            
            // Add distance to the specific day
            if ($dayOfMonth >= 1 && $dayOfMonth <= $daysInMonth) {
                $dailyDistances[$dayOfMonth] += $distanceValue;
                $totalDistance += $distanceValue;
            }
        }

        // Build the row for this device
        $row = [
            'company_name' => $companyName,
            'branch' => '-', // Placeholder for future implementation
            'vehicle' => $device->name,
            'type' => $device->vehicle_type ?? '-',
            'brand' => $device->vehicle_brand ?? '-',
            'model' => $device->vehicle_model ?? '-',
            'total_distance' => $totalDistance,
        ];

        // Add daily distance columns
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dayKey = 'day_' . $day;
            $row[$dayKey] = $dailyDistances[$day];
        }

        return [
            'meta' => $meta,
            'table' => [
                'rows' => [$row],
                'days_in_month' => $daysInMonth,
            ],
        ];
    }

    protected function afterGenerate()
    {
        if (empty($this->allDeviceData)) {
            return;
        }

        // Combine all device data into a single table
        $allRows = [];
        $totals = [
            'total_distance' => 0,
            'daily_totals' => []
        ];
        $daysInMonth = $this->allDeviceData[0]['table']['days_in_month'];

        foreach ($this->allDeviceData as $deviceData) {
            $row = $deviceData['table']['rows'][0];
            $allRows[] = $row;

            // Calculate totals
            $totals['total_distance'] += $row['total_distance'];
            
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $dayKey = 'day_' . $day;
                if (!isset($totals['daily_totals'][$day])) {
                    $totals['daily_totals'][$day] = 0;
                }
                $totals['daily_totals'][$day] += $row[$dayKey];
            }
        }

        // Create a single item with all rows combined
        $this->items[] = [
            'meta' => $this->allDeviceData[0]['meta'],
            'table' => [
                'rows' => $allRows,
                'totals' => $totals,
                'days_in_month' => $daysInMonth,
            ],
        ];
    }
}
