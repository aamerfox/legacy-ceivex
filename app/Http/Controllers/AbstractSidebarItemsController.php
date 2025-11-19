<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Tobuli\Entities\AbstractGroup;
use Tobuli\Entities\Company;
use Illuminate\Database\Query\Builder as QB;
use Tobuli\Entities\Device;


abstract class AbstractSidebarItemsController extends Controller
{
    const LOAD_LIMIT = 100;

    protected string $repo;
    protected string $viewDir;
    protected string $nextRoute;
    protected string $groupClass;

    protected AbstractGroup $groupModel;
    protected Model $itemModel;

    public function __construct()
    {
        parent::__construct();

        $this->groupModel   = new $this->groupClass();
        $this->companyModel = new Company();
        $this->deviceModel  = new Device();
        $this->itemModel    = $this->groupModel->items()->getModel();
    }

    public function index()
    {
        return request()->filled('oPage') ? $this->items() : $this->companies();
    }

    public function groups()
    {
        $this->checkException($this->repo, 'view');
        $groups = $this->getGroups();

        return view("$this->viewDir.companies")->with(compact('groups'));
    }

    public function companies()
    {
        $this->checkException($this->repo, 'view');
        $companies = $this->getCompanies();
        return view("$this->viewDir.companies")->with(compact('companies'));

    }

    public function items()
    {
        $this->checkException($this->repo, 'view');

        $items = $this->getGroupItems(
            request()->group_id,
            request()->s,
            request()->filters,
        );

        return view("$this->viewDir.items")->with(['items' => $items]);
    }

    /**
     * Small helper to mimic a paginator for closed groups.
     */
    private function emptyDevicesPaginator(): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], 0, 1, 1, [
            'path'     => route($this->nextRoute),
            'pageName' => 'oPage',
        ]);
    }

    protected function getGroups()
    {
        $search = request()->get('s');
        $filters = request()->get('filters');

        $groups = $this->groupModel->userOwned($this->user)
            ->whereHas('items', function (Builder $q) use ($search, $filters) {
                $q->when($search, function ($q) use ($search) {
                    $q->search($search);
                });
                $q->when($filters, function ($q) use ($filters) {
                    $q->filter($filters);
                });
                $q->limit(1);
            })
            ->orderBy('title')
            ->paginate();

        $groups->loadCount(['items', 'itemsVisible']);
        if ($search || $filters) {
            $groups->loadCount(['items as items_filter_count' => function($q) use ($search, $filters) {
                $q->search($search);
                $q->filter($filters);
            }]);
        }

        if (request()->get('page', 1) <= 1) {
            $ungrouped = $this->groupModel->makeUngroupedWithCount($this->user);

            if ($ungrouped->items_count) {
                $groups->prepend($ungrouped);

                if ($search || $filters) {
                    $ungrouped->items_filter_count = $ungrouped->items()->search($search)->filter($filters)->count();
                }
            }
        }

        $groups->setCollection($groups->getCollection()->transform(function(AbstractGroup $group) use ($search, $filters) {
            $open = $group->open || $search;

            $items = $open ? $this->getGroupItems($group->id, $search, $filters) : collect()->paginate(1);

            return [
                'id'        => $group->id,
                'title'     => $group->title,
                'open'      => $open,
                'count'     => $open ? $items->total() : ($group->items_filter_count ?? $group->items_count),
                'active'    => $group->items_count === $group->items_visible_count,
                'next'      => route($this->nextRoute, [
                    'group_id'  => $group->id,
                    's'         => $search,
                    'filters'   => $filters,
                    'oPage'     => 1,
                ]),
                'items'     => $items
            ];
        })->filter(function($group) {
            return $group['count'];
        }));

        return $groups;
    }


    public function getCompanies()
    {
        // Inputs from your form
        $search        = trim((string)(request()->get('search') ?? request()->get('s') ?? '')); // support both
        $companyId     = request()->get('company_id');
        $branchId      = request()->get('branch_id');
        $deviceGroupId = request()->get('device_group_id');
        $deviceId      = request()->get('device_id');
        $filters       = request()->get('filters');

        $user = auth()->user();

        // Only restrict by user-device pivot for non-privileged users
        $restrictToUserDevices = !($user->isAdmin() || $user->isSupervisor() || $user->isManager());
        $like                  = fn(string $s) => '%' . str_replace(['%', '_'], ['\%', '\_'], $s) . '%';

        $companies = $this->companyModel
            ->userAccessible($user)
            ->select(['companies.id', 'companies.name'])

            // Filter by chosen company
            ->when($companyId, fn($q) => $q->whereKey($companyId))

            // Hard filters (branch/group/device and visibility)
            ->when(
                $branchId || $deviceGroupId || $deviceId || $restrictToUserDevices,
                function ($q) use ($branchId, $deviceGroupId, $deviceId, $restrictToUserDevices, $user) {
                    $q->whereExists(function (QB $b) use ($branchId, $deviceGroupId, $deviceId, $restrictToUserDevices, $user) {
                        $b->selectRaw(1)
                            ->from('branches')
                            ->whereColumn('branches.company_id', 'companies.id')
                            ->when($branchId, fn(QB $x) => $x->where('branches.id', $branchId))
                            ->whereExists(function (QB $g) use ($deviceGroupId, $deviceId, $restrictToUserDevices, $user) {
                                $g->selectRaw(1)
                                    ->from('device_groups')
                                    ->whereColumn('device_groups.branch_id', 'branches.id')
                                    ->when($deviceGroupId, fn(QB $x) => $x->where('device_groups.id', $deviceGroupId))
                                    ->whereExists(function (QB $p) use ($deviceId, $restrictToUserDevices, $user) {
                                        if ($restrictToUserDevices || $deviceId) {
                                            // Always use user_device_pivot when device_id is provided or for non-privileged users
                                            $p->selectRaw(1)
                                                ->from('user_device_pivot as udp')
                                                ->whereColumn('udp.group_id', 'device_groups.id')
                                                ->where('udp.user_id', $user->id)
                                                ->when($deviceId, fn(QB $x) => $x->where('udp.device_id', $deviceId));
                                        }
                                    });
                            });
                    });
                }
            )

            // 🔎 Global search across company / branch / group / device
            ->when($search !== '', function ($q) use ($like, $search, $restrictToUserDevices) {
                $q->where(function ($w) use ($like, $search, $restrictToUserDevices) {
                    $w->where('companies.name', 'like', $like($search))
                        // Branch name
                        ->orWhereExists(function (QB $b) use ($like, $search) {
                            $b->selectRaw(1)
                                ->from('branches')
                                ->whereColumn('branches.company_id', 'companies.id')
                                ->where('branches.name', 'like', $like($search));
                        })
                        // Group title
                        ->orWhereExists(function (QB $g) use ($like, $search) {
                            $g->selectRaw(1)
                                ->from('device_groups')
                                ->join('branches', 'device_groups.branch_id', '=', 'branches.id')
                                ->whereColumn('branches.company_id', 'companies.id')
                                ->where('device_groups.title', 'like', $like($search));
                        })
                        // Device name/imei/etc.
                        ->orWhereExists(function (QB $d) use ($like, $search, $restrictToUserDevices) {
                            $d->selectRaw(1);
                            if ($restrictToUserDevices) {
                                $d->from('user_device_pivot as udp')
                                    ->join('device_groups', 'udp.group_id', '=', 'device_groups.id')
                                    ->join('branches', 'device_groups.branch_id', '=', 'branches.id')
                                    ->join('devices', 'devices.id', '=', 'udp.device_id')
                                    ->whereColumn('branches.company_id', '=', 'companies.id')
                                    ->where('devices.name', 'like', $like($search));
                            }
                        });
                });
            })

            // Eager load narrowed relations (respect chosen IDs + search)
            ->with([
                'branches' => function ($b) use ($branchId, $deviceId, $search, $like) {
                    $b->select(['branches.id', 'branches.company_id', 'branches.name'])
                        ->when($branchId, fn($x) => $x->whereKey($branchId))
                        ->when($search !== '', fn($x) => $x->where('branches.name', 'like', $like($search)))
                        // Only filter by device matches if no specific branch is selected
                        // When branchId is provided, always show that branch even if it has no matching devices
                        ->when(!$branchId, function ($x) use ($deviceId, $search, $like) {
                            $x->whereHas('deviceGroups.devices', function ($d) use ($deviceId, $search, $like) {
                                $d->when($deviceId, fn($dx) => $dx->where('devices.id', $deviceId))
                                    ->when($search !== '', fn($dx) => $dx->where('devices.name', 'like', $like($search)));
                            });
                        });
                },
                'branches.deviceGroups' => function ($g) use ($branchId, $deviceGroupId, $deviceId, $search, $like) {
                    $g->select(['device_groups.id', 'device_groups.branch_id', 'device_groups.title'])
                        ->when($deviceGroupId, fn($x) => $x->whereKey($deviceGroupId))
                        ->when($search !== '', fn($x) => $x->where('device_groups.title', 'like', $like($search)))
                        // Only filter by device matches if no specific branch or device group is selected
                        // When branchId or deviceGroupId is provided, always show those groups even if they have no matching devices
                        ->when(!$branchId && !$deviceGroupId, function ($x) use ($deviceId, $search, $like) {
                            $x->whereHas('devices', function ($d) use ($deviceId, $search, $like) {
                                $d->when($deviceId, fn($dx) => $dx->where('devices.id', $deviceId))
                                    ->when($search !== '', fn($dx) => $dx->where('devices.name', 'like', $like($search)));
                            });
                        });
                },
            ])
            ->orderBy('companies.name')
            ->paginate()
            ->appends(request()->only(['company_id', 'branch_id', 'device_group_id', 'device_id', 'search', 's']));

        // Count devices (respecting search + custom $filters if your Device scopes exist)
        $companies->getCollection()->load([
            'branches.deviceGroups' => function ($q) use ($search, $filters, $like) {
                $q->withCount([
                    'devices as devices_count',
                    'devices as devices_filter_count' => function ($d) use ($search, $filters, $like) {
                        if ($search !== '') $d->where('devices.name', 'like', $like($search));
                        if ($filters) $d->filter($filters); // your custom scope
                    },
                ]);
            },
        ]);

        // Get filter parameters for transform
        $deviceGroupId = request()->get('device_group_id');
        $deviceId = request()->get('device_id');
        $branchId = request()->get('branch_id');
        $companyId = request()->get('company_id');

        // Get all ungrouped devices (top-level, before companies)
        // Always show ungrouped devices at top level, but respect search and filter parameters
        // Only hide if a specific company/branch/group filter is applied (those filters exclude ungrouped)
        $showUngrouped = !$companyId && !$branchId && !$deviceGroupId;
        $ungroupedDevices = null;
        $ungroupedEntry = null;
        
        if ($showUngrouped) {
            $ungroupedDevices = $this->getAllUngroupedDevices($search, $filters);
            // Always show ungrouped entry if there are any ungrouped devices (even if count is 0 after filters)
            // But only add to collection if there are actually devices to show
            if ($ungroupedDevices->total() > 0) {
                $ungroupedEntry = [
                    'id'       => 'ungrouped',
                    'title'    => trans('front.ungrouped'),
                    'open'     => true,
                    'count'    => $ungroupedDevices->total(),
                    'active'   => false,
                    'next'     => null,
                    'items'    => $ungroupedDevices,
                    'branches' => [], // No branches for ungrouped
                ];
            }
        }

        // Keep your transform and open= true behavior
        $companies->setCollection(
            $companies->getCollection()->transform(function ($company) use ($search, $filters, $deviceGroupId, $deviceId, $branchId, $companyId) {

                $branches = collect($company->branches ?? [])
                    ->map(function ($branch) use ($search, $filters, $deviceGroupId, $deviceId, $branchId, $companyId) {

                        $groups = collect($branch->deviceGroups ?? [])
                            ->map(function ($dg) use ($search, $filters) {
                                $devices = $this->getDeviceGroupDevices($dg->id, $search, $filters); // paginator
                                return [
                                    'id'     => $dg->id,
                                    'title'  => $dg->title,
                                    'open'   => true,
                                    // Group count: Show device count
                                    'count'  => $devices->total() ?? ($dg->devices_filter_count ?? $dg->devices_count ?? 0),
                                    'active' => false,
                                    'next'   => route($this->nextRoute, [
                                        'group_id' => $dg->id,
                                        's'        => $search,
                                        'filters'  => $filters,
                                        'oPage'    => 1,
                                    ]),
                                    'items'  => $devices,
                                ];
                            })
                            ->filter(fn($g) => !empty($g) && !empty($g['id']) && isset($g['title']))
                            ->values();

                        // Add ungrouped vehicles as a group option
                        $ungroupedDevices = $this->getUngroupedDevicesForBranch($branch->id ?? null, $search, $filters);
                        if ($ungroupedDevices->total() > 0) {
                            $ungroupedGroup = [
                                'id'     => null, // null represents ungrouped
                                'title'  => trans('front.ungrouped'),
                                'open'   => true,
                                'count'  => $ungroupedDevices->total(),
                                'active' => false,
                                'next'   => route($this->nextRoute, [
                                    'group_id' => null,
                                    's'        => $search,
                                    'filters'  => $filters,
                                    'oPage'    => 1,
                                ]),
                                'items'  => $ungroupedDevices,
                            ];
                            $groups->push($ungroupedGroup);
                        }

                        return [
                            'id'     => $branch->id ?? null,
                            'title'  => $branch->name ?? '',
                            'open'   => true,
                            // Branch count: Show group count (not sum of group counts)
                            'count'  => $groups->count(),
                            'active' => false,
                            'next'   => null,
                            'groups' => $groups,
                        ];
                    })
                    ->filter(fn($b) => !empty($b) && !empty($b['id']) && isset($b['title']))
                    ->values();

                return [
                    'id'       => $company->id,
                    'title'    => $company->name,
                    'open'     => true,
                    // Company count: Show branch count (not sum of branch counts)
                    'count'    => $branches->count(),
                    'active'   => false,
                    'next'     => null,
                    'branches' => $branches,
                ];
            })
        );

        // Prepend ungrouped entry before companies if it exists
        if ($ungroupedEntry) {
            $companies->getCollection()->prepend($ungroupedEntry);
        }

        return $companies;
    }

    /**
     * @return Builder|Relation
     */
    protected function getGroupItemsQuery($groupId, $search, $filters)
    {
        $query = $this->itemModel->userOwned($this->user);

        $query->orderBy('name');

        if ($search) {
            $query->search($search);
        }

        if ($filters) {
            $query->filter($filters);
        }

        if ($groupId === null) {
            return $query;
        }

        if ($groupId) {
            return $query->where('group_id', $groupId);
        }

        return $query->whereNull('group_id');
    }

    protected function getGroupItems($groupId, $search, $filters)
    {
        return $this->getGroupItemsQuery($groupId, $search, $filters)
            ->paginate(self::LOAD_LIMIT, ['*'], 'oPage')
            ->setPath(route($this->nextRoute))
            ->appends([
                'group_id' => $groupId,
                's' => $search,
                'filters' => $filters
            ]);
    }

    // Devices pagination (exact analogue of your getGroupItems / oPage handling)
    protected function getDeviceGroupDevices(int $deviceGroupId, $search, $filters)
    {
        return $this->getDeviceGroupDevicesQuery($deviceGroupId, $search, $filters)
            ->orderBy('devices.name')
            ->paginate(self::LOAD_LIMIT, ['*'], 'oPage')
            ->setPath(route($this->nextRoute))
            ->appends([
                'group_id' => $deviceGroupId,
                's'        => $search,
                'filters'  => $filters,
            ]);
    }

    protected function getDeviceGroupDevicesQuery(int $deviceGroupId, $search, $filters)
    {
        $q = $this->deviceModel
            ->select('devices.id', 'devices.name')
            ->join('user_device_pivot as udp', 'udp.device_id', '=', 'devices.id')
            ->where('udp.group_id', $deviceGroupId)
            ->where('udp.user_id', $this->user->id);

        if ($search)  $q->search($search);
        if ($filters) $q->filter($filters);

        return $q;
    }

    /**
     * Get ungrouped devices for a specific branch
     * Ungrouped devices are those with group_id = 0 or null in user_device_pivot
     */
    protected function getUngroupedDevicesForBranch($branchId, $search, $filters)
    {
        $q = $this->deviceModel
            ->select('devices.id', 'devices.name')
            ->join('user_device_pivot as udp', 'udp.device_id', '=', 'devices.id')
            ->where('udp.user_id', $this->user->id)
            ->where(function($query) {
                $query->whereNull('udp.group_id')
                      ->orWhere('udp.group_id', 0);
            });

        // Filter by branch if provided - ungrouped devices can belong to a branch directly
        if ($branchId) {
            // Check if devices table has branch_id column
            if (Schema::hasColumn('devices', 'branch_id')) {
                $q->where('devices.branch_id', $branchId);
            }
        }

        if ($search)  $q->search($search);
        if ($filters) $q->filter($filters);

        return $q->orderBy('devices.name')
            ->paginate(self::LOAD_LIMIT, ['*'], 'oPage')
            ->setPath(route($this->nextRoute))
            ->appends([
                'group_id' => null,
                's'        => $search,
                'filters'  => $filters,
            ]);
    }

    /**
     * Get all ungrouped devices for the current user
     * Ungrouped devices are those with group_id = 0 or null in user_device_pivot
     * AND not related to any company or branch (company_id and branch_id must be null)
     */
    protected function getAllUngroupedDevices($search, $filters)
    {
        $q = $this->deviceModel
            ->select('devices.id', 'devices.name')
            ->join('user_device_pivot as udp', 'udp.device_id', '=', 'devices.id')
            ->where('udp.user_id', $this->user->id)
            ->where(function($query) {
                $query->whereNull('udp.group_id')
                      ->orWhere('udp.group_id', 0);
            });

        // Exclude devices that are related to a company
        if (Schema::hasColumn('devices', 'company_id')) {
            $q->whereNull('devices.company_id');
        }

        // Exclude devices that are related to a branch
        if (Schema::hasColumn('devices', 'branch_id')) {
            $q->whereNull('devices.branch_id');
        }

        if ($search)  $q->search($search);
        if ($filters) $q->filter($filters);

        return $q->orderBy('devices.name')
            ->paginate(self::LOAD_LIMIT, ['*'], 'oPage')
            ->setPath(route($this->nextRoute))
            ->appends([
                'group_id' => null,
                's'        => $search,
                'filters'  => $filters,
            ]);
    }

}
