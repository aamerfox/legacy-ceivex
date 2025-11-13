<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;

class DriverTemplateExport implements FromArray, WithHeadings, WithEvents, WithStyles, WithColumnWidths
{
    protected $vehicles;
    protected $companyId;

    public function __construct($vehicles = [], $companyId = null)
    {
        $this->vehicles = $vehicles;
        $this->companyId = $companyId;
    }

    public function array(): array
    {
        // Return empty array - headers only, no data rows
        return [];
    }

    public function headings(): array
    {
        return [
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
    }

    public function columnWidths(): array
    {
        return [
            'A' => 20,  // name
            'B' => 15,  // employee_number
            'C' => 15,  // rfid
            'D' => 15,  // phone
            'E' => 25,  // email
            'F' => 30,  // description
            'G' => 12,  // start_shift
            'H' => 12,  // end_shift
            'I' => 30,  // vehicle
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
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
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                
                // Set header row height
                $sheet->getRowDimension(1)->setRowHeight(25);
                
                // Add vehicle dropdown validation if vehicles exist
                if (!empty($this->vehicles) && is_array($this->vehicles) && count($this->vehicles) > 0) {
                    $this->addVehicleDropdown($sheet);
                }
            },
        ];
    }

    protected function addVehicleDropdown(Worksheet $sheet)
    {
        $vehicleColumn = 'I';
        $hiddenColumn = 'Z';
        
        // Format vehicles as "VehicleName (ID)" for display
        $vehicleList = [];
        foreach ($this->vehicles as $vehicle) {
            if (isset($vehicle['name']) && isset($vehicle['id'])) {
                $displayName = $vehicle['name'] . ' (' . $vehicle['id'] . ')';
                $vehicleList[] = $displayName;
            }
        }
        
        if (empty($vehicleList)) {
            return; // No vehicles to add
        }
        
        // Write vehicles to hidden column Z (starting from row 1)
        foreach ($vehicleList as $index => $vehicleName) {
            $rowNum = $index + 1;
            $sheet->setCellValueExplicit(
                $hiddenColumn . $rowNum, 
                $vehicleName, 
                \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
            );
        }
        
        // Hide column Z so users don't see it
        $sheet->getColumnDimension($hiddenColumn)->setVisible(false);
        
        // Create named range for vehicle list (more reliable)
        $spreadsheet = $sheet->getParent();
        $lastRow = count($vehicleList);
        $rangeName = 'VehicleList_' . uniqid();
        $rangeFormula = $sheet->getTitle() . '!$' . $hiddenColumn . '$1:$' . $hiddenColumn . '$' . $lastRow;
        
        try {
            $spreadsheet->addNamedRange(
                new NamedRange($rangeName, $sheet, $rangeFormula)
            );
            $formula = $rangeName;
        } catch (\Exception $e) {
            // Fallback to direct cell reference if named range fails
            $formula = '$' . $hiddenColumn . '$1:$' . $hiddenColumn . '$' . $lastRow;
        }
        
        // Create data validation object
        $validation = new DataValidation();
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_STOP);
        $validation->setAllowBlank(true);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setShowDropDown(true); // CRITICAL: Enable dropdown
        $validation->setErrorTitle('Invalid Vehicle');
        $validation->setError('The value you entered is not in the list. Please select from the dropdown.');
        $validation->setPromptTitle('Select Vehicle');
        $validation->setPrompt('Please select a vehicle from the dropdown list.');
        $validation->setFormula1($formula);
        
        // Apply validation to vehicle column rows 2-101 (100 rows for data entry)
        // Using range application is more efficient and reliable
        $validationRange = $vehicleColumn . '2:' . $vehicleColumn . '101';
        $sheet->setDataValidation($validationRange, $validation);
    }
}

