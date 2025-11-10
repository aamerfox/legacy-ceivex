<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use CustomFacades\Validators\BranchFormValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Tobuli\Entities\Branch;
use Tobuli\Entities\Company;
use Tobuli\Entities\DeviceGroup;

class BranchesController extends Controller
{
    public function table($companyId)
    {
        $company = Company::findOrFail($companyId);
        $items = Branch::where('company_id', $companyId)
            ->orderBy('name', 'asc')
            ->get();

        return View::make('admin::Branches.inline_table')->with(compact('items', 'company'));
    }
    public function index(Request $request, $companyId)
    {
        $company = Company::findOrFail($companyId);
        $input = $request->all();

        $sort = $input['sorting'] ?? ['sort_by' => 'name', 'sort' => 'asc'];

        $items = Branch::where('company_id', $companyId)
            ->search($input['search_phrase'] ?? null)
            ->filter($input)
            ->toPaginator($input['limit'] ?? 50, $sort['sort_by'], $sort['sort']);

        return $this->api
            ? $items
            : View::make('admin::Branches.' . ($request->ajax() ? 'table' : 'index'))
                ->with(compact('items', 'company'));
    }
    
    public function create($companyId)
    {
        $company = Company::findOrFail($companyId);
        $deviceGroups = DeviceGroup::orderBy('title', 'asc')
            ->pluck('title', 'id')
            ->all();
        
        return View::make('admin::Branches.create')->with(compact('company', 'deviceGroups'));
    }
    
    public function store(Request $request, $companyId)
    {
        $company = Company::findOrFail($companyId);
        $data = array_merge($request->all(), ['company_id' => $companyId]);
        
        BranchFormValidator::validate('create', $data);

        $branch = new Branch($data);
        $branch->save();

        // Attach device groups
        $deviceGroupIds = $request->input('device_groups', []);
        if (!empty($deviceGroupIds)) {
            DeviceGroup::whereIn('id', $deviceGroupIds)
                ->update(['branch_id' => $branch->id]);
        }
        
        return new JsonResponse(['status' => 1]);
    }
    
    public function show($companyId, $id)
    {
        return $this->getItem($companyId, $id);
    }

    public function edit($companyId, $id = null)
    {
        $item = $this->getItem($companyId, $id);
        $company = $item->company;
        $deviceGroups = DeviceGroup::orderBy('title', 'asc')
            ->pluck('title', 'id')
            ->all();
        $selectedDeviceGroups = $item->deviceGroups->pluck('id')->all();

        return View::make('admin::Branches.edit')->with(compact('item', 'company', 'deviceGroups', 'selectedDeviceGroups'));
    }
    
    public function update(Request $request, $companyId, $id = null)
    {
        $item = $this->getItem($companyId, $id ?: $request->get('id'));
        $data = array_merge($request->all(), ['company_id' => $companyId]);
        
        BranchFormValidator::validate('create', $data);

        $item->fill($data);
        $item->save();

        // Sync device groups
        $deviceGroupIds = $request->input('device_groups', []);
        
        // Detach groups that are no longer selected
        DeviceGroup::where('branch_id', $item->id)
            ->whereNotIn('id', $deviceGroupIds)
            ->update(['branch_id' => null]);
        
        // Attach newly selected groups
        if (!empty($deviceGroupIds)) {
            DeviceGroup::whereIn('id', $deviceGroupIds)
                ->update(['branch_id' => $item->id]);
        }

        return new JsonResponse(['status' => 1]);
    }
    
    public function destroy(Request $request, $companyId, $id = null)
    {
        $ids = (array)($id ?: $request->get('id'));
        
        foreach ($ids as $branchId) {
            $item = $this->getItem($companyId, $branchId);
            $item->delete();
        }

        return new JsonResponse(['status' => 1]);
    }

    public function byCompany($companyId)
    {
        $branches = Branch::where('company_id', $companyId)
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($branch) {
                return [
                    'id' => $branch->id,
                    'text' => $branch->name
                ];
            });

        return response()->json($branches);
    }

    private function getItem($companyId, $id)
    {
        return Branch::where('company_id', $companyId)->findOrFail($id);
    }
}
