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
}

