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

        return view('front::UserDrivers.import');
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

        $importManager->import(request()->file('file'));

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
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Define headers with original field names (not translated) for import compatibility
        // The asterisk indicates mandatory field
        $headers = [
            'name*',
            'company_id',
            'branch_id',
            'employee_number',
            'rfid',
            'phone',
            'email',
            'description',
            'start_shift',
            'end_shift',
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

        // Add sample data rows
        $sampleData = [
            [
                'John Doe',
                '1',
                '1',
                'EMP001',
                'RFID001',
                '+1234567890',
                'john.doe@example.com',
                'Driver description',
                '09:00',
                '17:00',
            ],
            [
                'Jane Smith',
                '1',
                '2',
                'EMP002',
                'RFID002',
                '+1234567891',
                'jane.smith@example.com',
                '',
                '08:00',
                '16:00',
            ],
            [
                'Bob Johnson',
                '',
                '',
                'EMP003',
                '',
                '+1234567892',
                'bob.johnson@example.com',
                'Independent driver',
                '10:00',
                '18:00',
            ],
        ];

        $row = 2;
        foreach ($sampleData as $dataRow) {
            foreach ($dataRow as $col => $value) {
                $sheet->setCellValueByColumnAndRow($col + 1, $row, $value);
            }
            $row++;
        }

        // Auto-size columns
        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Set header row height
        $sheet->getRowDimension(1)->setRowHeight(25);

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
            'company_id',
            'branch_id',
            'employee_number',
            'rfid',
            'phone',
            'email',
            'description',
            'start_shift',
            'end_shift',
        ];

        // Sample data rows
        $sampleData = [
            [
                'John Doe',
                '1',
                '1',
                'EMP001',
                'RFID001',
                '+1234567890',
                'john.doe@example.com',
                'Driver description',
                '09:00',
                '17:00',
            ],
            [
                'Jane Smith',
                '1',
                '2',
                'EMP002',
                'RFID002',
                '+1234567891',
                'jane.smith@example.com',
                '',
                '08:00',
                '16:00',
            ],
            [
                'Bob Johnson',
                '',
                '',
                'EMP003',
                '',
                '+1234567892',
                'bob.johnson@example.com',
                'Independent driver',
                '10:00',
                '18:00',
            ],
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
        
        // Write sample data
        foreach ($sampleData as $row) {
            fputcsv($file, $row, ';');
        }
        
        fclose($file);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }
}
