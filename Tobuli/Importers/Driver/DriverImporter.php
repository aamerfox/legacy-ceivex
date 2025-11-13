<?php

namespace Tobuli\Importers\Driver;

use Illuminate\Support\Arr;
use Tobuli\Entities\UserDriver;
use Tobuli\Entities\Company;
use Tobuli\Entities\Branch;
use Tobuli\Entities\Device;
use Tobuli\Entities\User;
use Tobuli\Exceptions\ValidationException;
use Tobuli\Importers\Importer;

class DriverImporter extends Importer
{
    protected $defaults = [];

    public function setDefaults(array $defaults)
    {
        $this->defaults = $defaults;
        return $this;
    }

    protected function importItem($data, $additionals = [])
    {
        $data = $this->mergeDefaults($data);
        $data = $this->setUser($data, $additionals);
        
        // Normalize data types BEFORE validation (Excel reads numbers as integers/floats)
        $data = $this->normalizeDataTypes($data);
        
        $data = $this->resolveCompanyAndBranch($data);
        
        // Extract vehicle before validation (it's not a fillable field)
        $vehicleValue = Arr::pull($data, 'vehicle', null);

        if (!$this->validate($data)) {
            return;
        }

        $data = $this->normalize($data);

        if ($this->getDriver($data)) {
            return;
        }

        $driver = $this->create($data);
        
        // Assign vehicle if provided
        if ($vehicleValue && $driver) {
            $this->assignVehicle($driver, $vehicleValue, $data);
        }
    }

    private function normalizeDataTypes(array $data): array
    {
        // Convert numeric values to strings for string fields (Excel reads numbers as integers/floats)
        $stringFields = ['employee_number', 'rfid', 'phone', 'email', 'description'];
        foreach ($stringFields as $field) {
            if (isset($data[$field]) && !is_string($data[$field]) && is_numeric($data[$field])) {
                $data[$field] = (string)$data[$field];
            }
        }

        return $data;
    }

    private function resolveCompanyAndBranch($data)
    {
        // Handle company_id - can be ID or name
        if (isset($data['company_id']) && !empty($data['company_id'])) {
            if (!is_numeric($data['company_id'])) {
                // Try to find by name
                $company = Company::where('name', $data['company_id'])->first();
                if ($company) {
                    $data['company_id'] = $company->id;
                } else {
                    throw new ValidationException(['company_id' => trans('validation.exists', ['attribute' => 'company_id'])]);
                }
            }
        } else {
            $data['company_id'] = null;
        }

        // Handle branch_id - can be ID or name
        if (isset($data['branch_id']) && !empty($data['branch_id'])) {
            if (!is_numeric($data['branch_id'])) {
                // Try to find by name
                $branch = Branch::where('name', $data['branch_id'])->first();
                if ($branch) {
                    $data['branch_id'] = $branch->id;
                } else {
                    throw new ValidationException(['branch_id' => trans('validation.exists', ['attribute' => 'branch_id'])]);
                }
            }

            // Validate that branch belongs to company if both are provided
            if (!empty($data['company_id']) && !empty($data['branch_id'])) {
                $branch = Branch::find($data['branch_id']);
                if ($branch && $branch->company_id != $data['company_id']) {
                    throw new ValidationException(['branch_id' => trans('validation.branch_must_belong_to_selected_company', [], 'en') ?: 'Branch must belong to the selected company']);
                }
            }
        } else {
            $data['branch_id'] = null;
        }

        return $data;
    }

    private function normalize(array &$data): array
    {
        // Normalize time fields
        if (isset($data['start_shift']) && !empty($data['start_shift'])) {
            $data['start_shift'] = $this->normalizeTime($data['start_shift']);
        }

        if (isset($data['end_shift']) && !empty($data['end_shift'])) {
            $data['end_shift'] = $this->normalizeTime($data['end_shift']);
        }

        // Convert company_id and branch_id to integers if they're numeric strings
        if (isset($data['company_id']) && !empty($data['company_id']) && is_numeric($data['company_id'])) {
            $data['company_id'] = (int)$data['company_id'];
        }

        if (isset($data['branch_id']) && !empty($data['branch_id']) && is_numeric($data['branch_id'])) {
            $data['branch_id'] = (int)$data['branch_id'];
        }

        // Clean up empty strings to null
        foreach (['company_id', 'branch_id', 'employee_number', 'start_shift', 'end_shift', 'rfid', 'phone', 'email', 'description'] as $field) {
            if (isset($data[$field]) && $data[$field] === '') {
                $data[$field] = null;
            }
        }

        return $data;
    }

    private function normalizeTime($time)
    {
        // Handle Excel time format or string time format
        if (is_numeric($time)) {
            // Excel time format (fraction of day)
            try {
                $datetime = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($time);
                return $datetime->format('H:i:s');
            } catch (\Exception $e) {
                // If not Excel format, try parsing as string
            }
        }

        // Try to parse as time string
        try {
            $parsed = \Carbon\Carbon::parse($time);
            return $parsed->format('H:i:s');
        } catch (\Exception $e) {
            // If parsing fails, return as is (validation will catch it)
            return $time;
        }
    }

    private function getDriver($data)
    {
        // Check if driver with same name and user_id already exists
        return UserDriver::where('user_id', $data['user_id'])
            ->where('name', $data['name'])
            ->first();
    }

    private function create($data)
    {
        beginTransaction();
        try {
            $driver = UserDriver::create($data);
            commitTransaction();
            return $driver;
        } catch (\Exception $e) {
            rollbackTransaction();
            throw $e;
        }
    }
    
    private function resolveVehicle($vehicleValue, $user, $companyId = null)
    {
        if (empty($vehicleValue)) {
            return null;
        }
        
        // Extract vehicle ID from format: "VehicleName (ID)"
        // Format: "VehicleName (123)" where 123 is the vehicle ID
        $vehicleId = null;
        if (preg_match('/^(.+?)\s*\((\d+)\)$/', $vehicleValue, $matches)) {
            $vehicleName = trim($matches[1]);
            $vehicleId = (int)$matches[2];
            
            // Try to find by ID first (most reliable)
            $device = $user->devices()->find($vehicleId);
            if ($device) {
                // Validate company if provided
                if ($companyId && $device->company_id != $companyId) {
                    throw new ValidationException(['vehicle' => trans('validation.vehicle_must_belong_to_selected_company', [], 'en') ?: 'Vehicle must belong to the selected company']);
                }
                // Verify name matches (additional validation)
                if ($device->name !== $vehicleName) {
                    // Name doesn't match, but ID is correct - still allow it
                    // This handles cases where vehicle name changed but ID is still valid
                }
                return $device;
            }
        }
        
        // Try to find by ID if numeric (direct ID input)
        if (is_numeric($vehicleValue)) {
            $device = $user->devices()->find((int)$vehicleValue);
            if ($device) {
                // Validate company if provided
                if ($companyId && $device->company_id != $companyId) {
                    throw new ValidationException(['vehicle' => trans('validation.vehicle_must_belong_to_selected_company', [], 'en') ?: 'Vehicle must belong to the selected company']);
                }
                return $device;
            }
        }
        
        // Try to find by name or plate_number (fallback)
        // Remove ID part if present: "VehicleName (123)" -> "VehicleName"
        $searchValue = preg_replace('/\s*\(\d+\)$/', '', $vehicleValue);
        
        $query = $user->devices()
            ->where(function($q) use ($searchValue) {
                $q->where('devices.name', $searchValue)
                  ->orWhere('devices.plate_number', $searchValue);
            })
            ->where('devices.deleted', 0);
        
        // If vehicle value contains parentheses, extract name and plate
        if (preg_match('/^(.+?)\s*\(([^)]+)\)$/', $searchValue, $matches)) {
            $name = trim($matches[1]);
            $plateNumber = trim($matches[2]);
            // Only use this if plate_number is not numeric (to avoid confusion with ID)
            if (!is_numeric($plateNumber)) {
                $query = $user->devices()
                    ->where(function($q) use ($name, $plateNumber) {
                        $q->where(function($q2) use ($name, $plateNumber) {
                            $q2->where('devices.name', $name)
                               ->where('devices.plate_number', $plateNumber);
                        })
                        ->orWhere('devices.name', $name)
                        ->orWhere('devices.plate_number', $plateNumber);
                    })
                    ->where('devices.deleted', 0);
            }
        }
        
        // Filter by company if provided
        if ($companyId) {
            $query->where('devices.company_id', $companyId);
        }
        
        $device = $query->first();
        
        if (!$device) {
            throw new ValidationException(['vehicle' => trans('validation.vehicle_not_found', ['value' => $vehicleValue], 'en') ?: "Vehicle '{$vehicleValue}' not found"]);
        }
        
        return $device;
    }
    
    private function assignVehicle($driver, $vehicleValue, $data)
    {
        $user = User::find($data['user_id']);
        if (!$user) {
            return;
        }
        
        try {
            $device = $this->resolveVehicle($vehicleValue, $user, $data['company_id'] ?? null);
            
            if ($device) {
                // Assign vehicle using device_id (current device)
                $driver->device_id = $device->id;
                $driver->save();
                
                // Also sync to many-to-many relationship
                $driver->devices()->sync([$device->id]);
            }
        } catch (ValidationException $e) {
            // Re-throw validation exceptions
            throw $e;
        } catch (\Exception $e) {
            // Log other exceptions but don't fail the import
            \Log::warning('Failed to assign vehicle to driver during import', [
                'driver_id' => $driver->id,
                'vehicle_value' => $vehicleValue,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function getValidationBaseRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'company_id' => 'nullable|exists:companies,id',
            'branch_id' => 'nullable|exists:branches,id',
            'employee_number' => 'nullable|string|max:255',
            'rfid' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'description' => 'nullable|string',
            'start_shift' => 'nullable|date_format:H:i',
            'end_shift' => 'nullable|date_format:H:i',
            'vehicle' => 'nullable|string|max:255',
        ];
    }

    protected function getDefaults()
    {
        return $this->defaults;
    }
}

