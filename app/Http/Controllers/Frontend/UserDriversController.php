<?php namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use CustomFacades\ModalHelpers\UserDriverModalHelper;
use Tobuli\Entities\Report;
use Tobuli\Entities\UserDriver;
use Tobuli\Services\EntityLoader\UserDevicesGroupLoader;
use Tobuli\Importers\Driver\DriverImportManager;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Tobuli\Exceptions\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class UserDriversController extends Controller
{
    public function index() {
        $data = UserDriverModalHelper::get();

        if ($this->api)
            return ['items' => $data];

        return view('front::UserDrivers.index')->with($data);
    }

    public function table() {
        $data = UserDriverModalHelper::get();

        return view('front::UserDrivers.table')->with($data);
    }

    public function activityLog($id, $table = null)
    {
        $data = UserDriverModalHelper::activityLog($id);

        $table = $table ? 'Table' : '';

        return view('front::UserDrivers.activityLog' . $table)->with($data);
    }

    public function create()
    {
        $data = UserDriverModalHelper::createData();

        return !$this->api ? view('front::UserDrivers.create')->with($data) : $data;
    }

    public function store()
    {
        return UserDriverModalHelper::create();
    }

    public function edit()
    {
        $data = UserDriverModalHelper::editData();

        return is_array($data) && !$this->api ? view('front::UserDrivers.edit')->with($data) : $data;
    }

    public function update()
    {
        return UserDriverModalHelper::edit();
    }

    public function doDestroy($id)
    {
        $data = UserDriverModalHelper::doDestroy($id);

        return is_array($data) ? view('front::UserDrivers.destroy')->with($data) : $data;
    }

    public function destroy()
    {
        return UserDriverModalHelper::destroy();
    }

    public function doUpdate( $id ) {
        return UserDriverModalHelper::editField($id);
    }

    public function devices($id = null)
    {
        $userDevicesLoader = new UserDevicesGroupLoader($this->user);
        $userDevicesLoader->setRequestKey('devices');

        if ($id && $driver = UserDriver::find($id)) {
            $this->checkException('drivers', 'update', $driver);

            $userDevicesLoader->setOrderStored(true);
            $userDevicesLoader->setQueryStored($driver->devices());
        }

        return response()->json($userDevicesLoader->get());
    }

    public function import()
    {
        $this->checkException('drivers', 'create');

        $data = [];
        
        // Load companies and branches for admin/manager users
        $companies = [];
        $branchesByCompany = [];
        
        if (isAdmin() || isManager()) {
            $companies = \Tobuli\Entities\Company::userAccessible($this->user)
                ->orderBy('name', 'asc')
                ->pluck('name', 'id')
                ->prepend(trans('front.none'), '')
                ->all();
            
            // Load all branches grouped by company_id
            $allBranches = \Tobuli\Entities\Branch::userAccessible($this->user)
                ->orderBy('name', 'asc')
                ->get();
            
            $branchesByCompany = [];
            foreach ($allBranches as $branch) {
                $companyId = $branch->company_id;
                // Ensure company_id is used as string key for consistency with JavaScript
                $companyKey = $companyId !== null ? (string)$companyId : 'null';
                if (!isset($branchesByCompany[$companyKey])) {
                    $branchesByCompany[$companyKey] = [];
                }
                $branchesByCompany[$companyKey][$branch->id] = $branch->name;
            }
        }
        $data['companies'] = $companies;
        $data['branchesByCompany'] = $branchesByCompany;

        return view('front::UserDrivers.import')->with($data);
    }

    public function importSet(DriverImportManager $importManager)
    {
        $this->checkException('drivers', 'store');

        $validator = Validator::make(request()->all(), [
            'file' => 'required|file',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator->errors());
        }

        // Prepare additionals with company_id and branch_id for default values
        $additionals = [];
        
        if (request()->has('company_id') && request()->get('company_id') !== '' && request()->get('company_id') !== '0') {
            $additionals['company_id'] = request()->get('company_id');
        }
        
        if (request()->has('branch_id') && request()->get('branch_id') !== '' && request()->get('branch_id') !== '0') {
            $additionals['branch_id'] = request()->get('branch_id');
        }

        $importManager->import(request()->file('file'), $additionals);

        return Response::json([
            'status' => 1,
            'message' => trans('front.successfully_imported')
        ]);
    }

    public function downloadExample($format)
    {
        $this->checkException('drivers', 'view');

        $format = strtolower($format);
        
        if (!in_array($format, ['xlsx', 'csv'])) {
            abort(404);
        }

        if ($format === 'xlsx') {
            return $this->downloadExampleXlsx();
        } else {
            return $this->downloadExampleCsv();
        }
    }

    private function downloadExampleXlsx()
    {
        $companyId = request()->get('company_id');
        $branchId = request()->get('branch_id');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Drivers');

        // Define headers with original field names (not translated) for import compatibility
        // The asterisk indicates mandatory field
        $headers = [
            'name*',
            'employee_number',
            'rfid',
            'phone*',
            'email',
            'description',
            'start_shift',
            'end_shift',
            'vehicle',
        ];

        // Set headers
        $row = 1;
        foreach ($headers as $col => $header) {
            $cell = $sheet->getCellByColumnAndRow($col + 1, $row);
            $cell->setValue($header);
            
            // Style header row
            $sheet->getStyle($cell->getCoordinate())->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
        }

        // Get vehicles filtered by company and branch
        $vehicles = [];
        if ($companyId && $companyId !== '' && $companyId !== '0') {
            $query = $this->user->devices()->where('deleted', 0);
            $query->where('company_id', $companyId);
            
            if ($branchId && $branchId !== '' && $branchId !== '0') {
                $query->where('branch_id', $branchId);
            }
            
            $devices = $query->orderBy('name', 'asc')->get();
            foreach ($devices as $device) {
                $vehicles[] = $device->name . ' (' . $device->id . ')';
            }
        }

        // Add Vehicles sheet if we have vehicles
        if (!empty($vehicles)) {
            // Create Vehicles sheet first
            $vehiclesSheet = $spreadsheet->createSheet();
            $vehiclesSheet->setTitle('Vehicles');
            
            // Add vehicles to the Vehicles sheet
            $vehicleRow = 1;
            foreach ($vehicles as $vehicle) {
                $vehiclesSheet->setCellValue('A' . $vehicleRow, $vehicle);
                $vehicleRow++;
            }
            
            // Switch back to Drivers sheet (index 0)
            $spreadsheet->setActiveSheetIndex(0);
            $sheet = $spreadsheet->getActiveSheet();
            
            // Create formula reference to Vehicles sheet
            // Use single quotes around sheet name to handle any special characters
            $vehiclesCount = count($vehicles);
            $vehiclesRange = "'Vehicles'!\$A\$1:\$A\$" . $vehiclesCount;
            
            // Add data validation to the vehicle column (column I)
            // We'll add it for rows 2-1000
            for ($i = 2; $i <= 1000; $i++) {
                $cell = $sheet->getCell('I' . $i);
                $validation = $cell->getDataValidation();
                $validation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
                $validation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
                $validation->setAllowBlank(true);
                $validation->setShowInputMessage(true);
                $validation->setShowErrorMessage(true);
                $validation->setShowDropDown(true);
                $validation->setErrorTitle('Invalid Vehicle');
                $validation->setError('Please select a vehicle from the list');
                $validation->setPromptTitle('Select Vehicle');
                $validation->setPrompt('Choose a vehicle from the dropdown list');
                $validation->setFormula1($vehiclesRange);
            }
        }

        // Auto-size columns
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Set header row height
        $sheet->getRowDimension(1)->setRowHeight(25);

        // Set active sheet back to Drivers
        $spreadsheet->setActiveSheetIndex(0);

        // Create temporary file
        $filename = 'import_drivers_example.xlsx';
        $tempPath = storage_path('app/temp/' . $filename);
        
        if (!file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function downloadExampleCsv()
    {
        // Define headers with original field names (not translated) for import compatibility
        // The asterisk indicates mandatory field
        $headers = [
            'name*',
            'employee_number',
            'rfid',
            'phone*',
            'email',
            'description',
            'start_shift',
            'end_shift',
            'vehicle',
        ];

        // Create temporary file
        $filename = 'import_drivers_example.csv';
        $tempPath = storage_path('app/temp/' . $filename);
        
        if (!file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        $file = fopen($tempPath, 'w');
        
        // Add UTF-8 BOM for Excel compatibility
        fwrite($file, "\xEF\xBB\xBF");
        
        // Write headers
        fputcsv($file, $headers, ';');
        
        fclose($file);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    public function vehiclesByCompany()
    {
        $this->checkException('drivers', 'view');

        $companyId = request()->get('company_id');
        $branchId = request()->get('branch_id');

        // Get user's devices
        $query = $this->user->devices()->where('deleted', 0);

        // Filter by company if provided
        if ($companyId && $companyId !== '' && $companyId !== '0') {
            $query->where('company_id', $companyId);
        }

        // Filter by branch if provided
        if ($branchId && $branchId !== '' && $branchId !== '0') {
            $query->where('branch_id', $branchId);
        }

        $devices = $query->orderBy('name', 'asc')->get();

        // Format vehicles for the response
        $vehicles = $devices->map(function($device) {
            return [
                'id' => $device->id,
                'name' => $device->name,
                'plate_number' => $device->plate_number,
                'formatted' => $device->name . ' (' . $device->id . ')',
            ];
        })->toArray();

        return Response::json([
            'status' => 1,
            'vehicles' => $vehicles
        ]);
    }

    public function branchesByCompany()
    {
        $this->checkException('drivers', 'view');

        $companyId = request()->get('company_id');

        // Get user's accessible branches
        $query = \Tobuli\Entities\Branch::userAccessible($this->user);

        // Filter by company if provided
        if ($companyId && $companyId !== '' && $companyId !== '0') {
            $query->where('company_id', $companyId);
        }

        $branches = $query->orderBy('name', 'asc')->get();

        // Format branches for the response as {id: name} object
        $branchesFormatted = [];
        foreach ($branches as $branch) {
            $branchesFormatted[$branch->id] = $branch->name;
        }

        return Response::json($branchesFormatted);
    }

    public function getBranchesByCompany($companyId)
    {
        $this->checkException('drivers', 'view');

        // Validate company ID
        if (!$companyId || $companyId === '' || $companyId === '0') {
            return Response::json([], 200);
        }

        // Get user's accessible branches filtered by company
        $branches = \Tobuli\Entities\Branch::userAccessible($this->user)
            ->where('company_id', $companyId)
            ->orderBy('name', 'asc')
            ->get();

        // Format branches as {id: name} object for Form::select compatibility
        $branchesFormatted = [];
        foreach ($branches as $branch) {
            $branchesFormatted[$branch->id] = $branch->name;
        }

        return Response::json($branchesFormatted);
    }
}
