<?php

namespace Tobuli\Importers\Driver;

use Tobuli\Importers\Importer;
use Tobuli\Importers\ImportManager;

class DriverImportManager extends ImportManager
{
    protected function getReadersList(): array
    {
        return [
            'xls' => Readers\DriverExcelReader::class,
            'xlsx' => Readers\DriverExcelReader::class,
            'csv' => Readers\DriverCsvReader::class,
        ];
    }

    public function getImporter(): Importer
    {
        return new DriverImporter();
    }
}

