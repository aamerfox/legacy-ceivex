<?php

namespace Tobuli\Importers\Driver;

use Tobuli\Importers\Importer;
use Tobuli\Importers\ImportManager;

class DriverImportManager extends ImportManager
{
    protected $defaults = [];

    protected function getReadersList(): array
    {
        return [
            'xls' => Readers\DriverExcelReader::class,
            'xlsx' => Readers\DriverExcelReader::class,
        ];
    }

    public function getImporter(): Importer
    {
        $importer = new DriverImporter();
        
        // Set defaults from additionals if available
        if (!empty($this->defaults)) {
            $importer->setDefaults($this->defaults);
        }
        
        return $importer;
    }

    public function import($file, array $additionals = [])
    {
        // Store defaults for use in getImporter
        if (isset($additionals['company_id'])) {
            $this->defaults['company_id'] = $additionals['company_id'];
        }
        
        if (isset($additionals['branch_id'])) {
            $this->defaults['branch_id'] = $additionals['branch_id'];
        }
        
        return parent::import($file, $additionals);
    }
}

