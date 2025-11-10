<?php

namespace Tobuli\Importers\Driver;

use Illuminate\Support\Arr;
use Tobuli\Entities\UserDriver;
use Tobuli\Entities\Company;
use Tobuli\Entities\Branch;
use Tobuli\Exceptions\ValidationException;
use Tobuli\Importers\Importer;

class DriverImporter extends Importer
{
    protected $defaults = [];

    protected function importItem($data, $additionals = [])
    {
        $data = $this->mergeDefaults($data);
        $data = $this->setUser($data, $additionals);
        
        // Normalize data types BEFORE validation (Excel reads numbers as integers/floats)
        $data = $this->normalizeDataTypes($data);
        
        $data = $this->resolveCompanyAndBranch($data);

        if (!$this->validate($data)) {
            return;
        }

        $data = $this->normalize($data);

        if ($this->getDriver($data)) {
            return;
        }

        $this->create($data);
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
            UserDriver::create($data);
        } catch (\Exception $e) {
            rollbackTransaction();
            throw $e;
        }
        commitTransaction();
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
        ];
    }

    protected function getDefaults()
    {
        return $this->defaults;
    }
}

