<?php

namespace Tobuli\Importers\Driver\Readers;

use Tobuli\Importers\Readers\ExcelReader;

class DriverExcelReader extends ExcelReader
{
    public function __construct()
    {
        $this->requiredFieldRules = [
            'name' => 'required',
        ];
    }

    public function isValidFormat($file)
    {
        if (!parent::isValidFormat($file)) {
            return false;
        }

        try {
            $headerRow = $this->getHeaders($file);
        } catch (\Exception $e) {
            return false;
        }

        if (!$headerRow) {
            return false;
        }

        if (!is_array($headerRow) || !array_filter($headerRow)) {
            return false;
        }

        return true;
    }

    public function remapHeaders(array &$headers)
    {
        // Normalize headers: remove asterisks, trim whitespace, convert to lowercase
        foreach ($headers as &$header) {
            $header = trim($header);
            // Remove asterisk if present
            $header = rtrim($header, '*');
            // Convert to lowercase for matching
            $header = strtolower($header);
        }

        // Call parent remapHeaders for any field mapping
        parent::remapHeaders($headers);
    }

    protected function parseRow($row, $headers = [])
    {
        $row = parent::parseRow($row, $headers);

        // Handle time fields - Excel stores times as fractions of a day
        $timeFields = ['start_shift', 'end_shift'];

        foreach ($timeFields as $timeField) {
            if (!array_key_exists($timeField, $row) || empty($row[$timeField])) {
                continue;
            }

            // If it's numeric, it might be Excel time format
            if (is_numeric($row[$timeField])) {
                try {
                    $datetime = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($row[$timeField]);
                    $row[$timeField] = $datetime->format('H:i');
                } catch (\Exception $e) {
                    // If conversion fails, keep original value
                }
            } else {
                // Try to parse as time string
                try {
                    $parsed = \Carbon\Carbon::parse($row[$timeField]);
                    $row[$timeField] = $parsed->format('H:i');
                } catch (\Exception $e) {
                    // If parsing fails, keep original value
                }
            }
        }

        return $row;
    }
}

