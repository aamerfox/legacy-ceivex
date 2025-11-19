<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\AbstractSidebarItemsController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Tobuli\Entities\Device;
use Tobuli\Entities\DeviceGroup;
use Tobuli\Entities\Company;
use Tobuli\Sensors\Types\Blocked;

/**
 * @property Device $itemModel
 */
class DevicesSidebarController extends AbstractSidebarItemsController
{
    protected string $repo = 'devices';
    protected string $viewDir = 'front::Objects';
    protected string $nextRoute = 'objects.sidebar';
    protected string $groupClass = DeviceGroup::class;
    protected string $company = Company::class;

    private bool $filterAll = false;

    public function items()
    {
        $this->filterAll = true;

        return parent::items();
    }

    protected function getGroupItemsQuery($groupId, $search, $filters)
    {
        $query = $this->user
            ->devices()
            ->with(['traccar', 'sensors' => function (HasMany $query) {
                $types = ['speed'];

                if (Blocked::isEnabled()) {
                    $types[] = Device::STATUS_BLOCKED;
                }

                $query->whereIn('type', $types);
            }]);

        if ($search) {
            $query->search($search);
        }

        if ($filters) {
            // Remove 'all' from status filter if present (safety check)
            if (isset($filters['status']) && is_array($filters['status'])) {
                $filters['status'] = array_filter($filters['status'], function($status) {
                    return $status !== 'all';
                });
                // If status array is empty after filtering, remove it
                if (empty($filters['status'])) {
                    unset($filters['status']);
                }
            }
            $query->filter($filters);
        }

        //optimization form db index
        if (config('tobuli.device_sidebar_query')) {
            $query->whereIn('devices.id', function ($q) use ($groupId) {
                $q->select('device_id')->from('user_device_pivot')->where('user_id', $this->user->id);

                if (!$this->filterAll) {
                    // Handle ungrouped devices (group_id is null)
                    if ($groupId === null) {
                        $q->where(function($subQuery) {
                            $subQuery->whereNull('group_id')
                                     ->orWhere('group_id', 0);
                        });
                    } else {
                        $q->where('group_id', $groupId);
                    }
                }
            });
        }

        // Handle ungrouped devices (group_id is null)
        if ($this->filterAll) {
            return $query->filter(request()->all());
        } else {
            if ($groupId === null) {
                // Filter for ungrouped devices (group_id is null or 0 in user_device_pivot)
                return $query->whereExists(function ($q) {
                    $q->selectRaw(1)
                        ->from('user_device_pivot as udp')
                        ->whereColumn('udp.device_id', 'devices.id')
                        ->where('udp.user_id', $this->user->id)
                        ->where(function($subQuery) {
                            $subQuery->whereNull('udp.group_id')
                                     ->orWhere('udp.group_id', 0);
                        });
                });
            } else {
                return $query->filterGroupId($groupId);
            }
        }
    }

    /**
     * Get available device statuses for filtering
     * Statuses: All, Moving (Green), Idle (Yellow), Stop (Red), Inactive (Blue), Never Connected (Gray)
     */
    protected function getStatuses()
    {
        $statuses = [
            'all'                          => trans('front.all'),
            Device::STATUS_MOVE            => trans('front.moving'),
            Device::STATUS_IDLE            => trans('front.idle'),
            Device::STATUS_STOP            => trans('front.stop'),
            Device::STATUS_INACTIVE         => trans('front.inactive'),
            Device::STATUS_NEVER_CONNECTED  => trans('front.never_connected'),
        ];

        return $statuses;
    }

    public function showFilters(Request $request)
    {
        $input = $request->input();

        $statuses = $this->getStatuses();

        if (empty($input['filter_sidebar']) && empty($input['filter_map'])) {
            $input['filter_sidebar'] = true;
            $input['filter_map'] = true;
        }

        return view('front::Objects.filters')->with(
            compact('input', 'statuses')
        );
    }

    /**
     * Get status counts for filtered devices
     * Returns counts for each vehicle status with their colors
     */
    public function statusCounts()
    {
        $query = $this->getFilteredDevicesQuery();
        
        // Get total count for "all" status
        $totalCount = (clone $query)->count();
        
        $statusCounts = [
            [
                'status' => 'all',
                'label' => trans('front.all'),
                'count' => $totalCount,
                'color' => '#337ab7', // Blue (primary color for "all")
                'icon' => 'fa-list',
            ],
            [
                'status' => Device::STATUS_MOVE,
                'label' => trans('front.moving'),
                'count' => (clone $query)->move()->count(),
                'color' => '#5cb85c', // Green
                'icon' => 'fa-car',
            ],
            [
                'status' => Device::STATUS_IDLE,
                'label' => trans('front.idle'),
                'count' => (clone $query)->idle()->count(),
                'color' => '#f0ad4e', // Yellow
                'icon' => 'fa-pause-circle',
            ],
            [
                'status' => Device::STATUS_STOP,
                'label' => trans('front.stop'),
                'count' => (clone $query)->park()->count(),
                'color' => '#d9534f', // Red
                'icon' => 'fa-stop-circle',
            ],
            [
                'status' => Device::STATUS_OFFLINE,
                'label' => trans('front.offline'),
                'count' => (clone $query)->offline()->count(),
                'color' => '#808080', // Gray
                'icon' => 'fa-wifi',
            ],
            [
                'status' => Device::STATUS_INACTIVE,
                'label' => trans('front.inactive'),
                'count' => (clone $query)->inactive()->count(),
                'color' => '#5bc0de', // Blue
                'icon' => 'fa-power-off',
            ],
            [
                'status' => Device::STATUS_NEVER_CONNECTED,
                'label' => trans('front.never_connected'),
                'count' => (clone $query)->neverConnected()->count(),
                'color' => '#999', // Gray
                'icon' => 'fa-unlink',
            ],
        ];

        return view('front::Objects.status-counters')->with(compact('statusCounts'));
    }

    /**
     * Get filtered devices query based on current request parameters
     * Applies the same filters as the sidebar content
     */
    protected function getFilteredDevicesQuery()
    {
        $search = trim((string)(request()->get('search') ?? request()->get('s') ?? ''));
        $companyId = request()->get('company_id');
        $branchId = request()->get('branch_id');
        $deviceGroupId = request()->get('device_group_id');
        $deviceId = request()->get('device_id');
        $filters = request()->get('filters');

        $query = $this->user->devices();

        // Apply search filter
        if ($search) {
            $query->search($search);
        }

        // Apply status filters (if any) - but exclude status filter from filters array
        // since we're counting by status
        if ($filters && isset($filters['status'])) {
            // Remove 'all' from status filter if present (safety check)
            if (is_array($filters['status'])) {
                $filters['status'] = array_filter($filters['status'], function($status) {
                    return $status !== 'all';
                });
            }
            // Remove status filter as we want to count all statuses
            $filtersWithoutStatus = $filters;
            unset($filtersWithoutStatus['status']);
            if (!empty($filtersWithoutStatus)) {
                $query->filter($filtersWithoutStatus);
            }
        } elseif ($filters) {
            // Remove 'all' from status filter if present (safety check)
            if (isset($filters['status']) && is_array($filters['status'])) {
                $filters['status'] = array_filter($filters['status'], function($status) {
                    return $status !== 'all';
                });
                // If status array is empty after filtering, remove it
                if (empty($filters['status'])) {
                    unset($filters['status']);
                }
            }
            $query->filter($filters);
        }

        // Apply company filter via user_device_pivot -> device_groups -> branches -> companies
        if ($companyId) {
            $query->whereExists(function ($q) use ($companyId) {
                $q->selectRaw(1)
                    ->from('user_device_pivot as udp')
                    ->join('device_groups', 'udp.group_id', '=', 'device_groups.id')
                    ->join('branches', 'device_groups.branch_id', '=', 'branches.id')
                    ->whereColumn('udp.device_id', 'devices.id')
                    ->where('udp.user_id', $this->user->id)
                    ->where('branches.company_id', $companyId);
            });
        }

        // Apply branch filter
        if ($branchId) {
            $query->whereExists(function ($q) use ($branchId) {
                $q->selectRaw(1)
                    ->from('user_device_pivot as udp')
                    ->join('device_groups', 'udp.group_id', '=', 'device_groups.id')
                    ->whereColumn('udp.device_id', 'devices.id')
                    ->where('udp.user_id', $this->user->id)
                    ->where('device_groups.branch_id', $branchId);
            });
        }

        // Apply device group filter
        if ($deviceGroupId) {
            $query->whereExists(function ($q) use ($deviceGroupId) {
                $q->selectRaw(1)
                    ->from('user_device_pivot as udp')
                    ->whereColumn('udp.device_id', 'devices.id')
                    ->where('udp.user_id', $this->user->id)
                    ->where('udp.group_id', $deviceGroupId);
            });
        }

        // Apply device filter
        if ($deviceId) {
            $query->where('devices.id', $deviceId);
        }

        // If no company/branch/group filter is applied, include ungrouped devices in status counts
        // Ungrouped devices are those with group_id = null or 0 in user_device_pivot
        if (!$companyId && !$branchId && !$deviceGroupId) {
            // The query already includes all user devices, so ungrouped devices are included
            // No additional filtering needed - ungrouped devices are part of the user's devices
        } else {
            // When company/branch/group filters are applied, they exclude ungrouped devices
            // This is correct behavior - ungrouped devices don't belong to any group
        }

        return $query;
    }
}
