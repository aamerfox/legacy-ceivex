<?php

namespace Tobuli\Importers\Driver\Readers;

use Tobuli\Importers\Readers\CsvReader;

class DriverCsvReader extends CsvReader
{
    public function __construct()
    {
        $this->requiredFieldRules = [
            'name' => 'required',
        ];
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
}

