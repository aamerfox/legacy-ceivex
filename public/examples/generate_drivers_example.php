<?php

require __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Headers
$headers = ['name', 'company_id', 'branch_id', 'employee_number', 'rfid', 'phone', 'email', 'description', 'start_shift', 'end_shift'];
$row = 1;
foreach ($headers as $col => $header) {
    $sheet->setCellValueByColumnAndRow($col + 1, $row, $header);
}

// Sample data rows
$sampleData = [
    ['John Doe', '1', '1', 'EMP001', 'RFID001', '+1234567890', 'john.doe@example.com', 'Driver description', '09:00', '17:00'],
    ['Jane Smith', '1', '2', 'EMP002', 'RFID002', '+1234567891', 'jane.smith@example.com', '', '08:00', '16:00'],
    ['Bob Johnson', '', '', 'EMP003', '', '+1234567892', 'bob.johnson@example.com', 'Independent driver', '10:00', '18:00'],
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

$writer = new Xlsx($spreadsheet);
$writer->save(__DIR__ . '/import_drivers.xlsx');

echo "Excel file created successfully at: " . __DIR__ . '/import_drivers.xlsx' . "\n";

