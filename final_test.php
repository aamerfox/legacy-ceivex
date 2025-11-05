<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== FINAL SPEED REPORT TEST ===\n";

$user = \Tobuli\Entities\User::find(1);
$device = $user->devices()->where('id', 1)->first();

echo "User: {$user->email}\n";
echo "Device: {$device->name}\n";

// Test with a larger range to get more data
$testDateFrom = '2025-09-27 07:00:00';
$testDateTo = '2025-09-27 08:00:00';

echo "Testing with range: {$testDateFrom} to {$testDateTo}\n";

// Check positions in this range
$positions = DB::connection('traccar_mysql')
    ->table('positions_1')
    ->whereBetween('time', [$testDateFrom, $testDateTo])
    ->count();

echo "Positions in range: {$positions}\n";

try {
    // Test Speed Report
    $report = new \Tobuli\Reports\Reports\SpeedReport();
    $report->setUser($user);
    $report->setFormat('html');
    $report->setRange($testDateFrom, $testDateTo);
    $report->setDevicesQuery($user->devices()->where('id', 1));
    
    echo "Speed Report configured\n";
    
    $items = $report->getItems();
    echo "Speed Report items: " . count($items) . "\n";
    
    if (count($items) > 0) {
        echo "✓ SUCCESS! Speed Report is working\n";
        
        $firstItem = $items[0];
        echo "First item structure:\n";
        echo "- Meta keys: " . implode(', ', array_keys($firstItem['meta'])) . "\n";
        echo "- Table rows: " . count($firstItem['table']['rows']) . "\n";
        
        if (count($firstItem['table']['rows']) > 0) {
            $firstRow = $firstItem['table']['rows'][0];
            echo "First row data:\n";
            foreach ($firstRow as $key => $value) {
                echo "  - {$key}: " . (is_string($value) ? $value : json_encode($value)) . "\n";
            }
        }
        
        // Show summary
        echo "\nReport summary:\n";
        echo "- Total items: " . count($items) . "\n";
        $totalRows = 0;
        foreach ($items as $item) {
            $totalRows += count($item['table']['rows']);
        }
        echo "- Total rows: {$totalRows}\n";
        
    } else {
        echo "✗ Speed Report still not working\n";
        
        // Debug DeviceHistory directly
        echo "\nDebugging DeviceHistory...\n";
        
        $history = new \Tobuli\History\DeviceHistory($device, [
            'date_from' => $testDateFrom,
            'date_to' => $testDateTo,
            'actions' => [
                \Tobuli\History\Actions\GroupDrive::class,
                \Tobuli\History\Actions\GroupStop::class,
                \Tobuli\History\Actions\Speed::class,
                \Tobuli\History\Actions\Duration::class,
                \Tobuli\History\Actions\Distance::class,
            ]
        ]);
        
        $data = $history->get();
        
        if (isset($data['groups'])) {
            $groupsArray = $data['groups']->all();
            echo "DeviceHistory groups: " . count($groupsArray) . "\n";
            
            if (count($groupsArray) > 0) {
                echo "✓ DeviceHistory is creating groups\n";
                $firstGroup = $groupsArray[0];
                echo "First group: {$firstGroup->type} from {$firstGroup->getStartAt()} to {$firstGroup->getEndAt()}\n";
            } else {
                echo "✗ DeviceHistory not creating groups\n";
            }
        }
    }
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n=== TEST COMPLETE ===\n";


