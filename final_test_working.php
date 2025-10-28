<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== FINAL SPEED REPORT TEST ===\n";

$user = \Tobuli\Entities\User::find(1);
$device = $user->devices()->where('id', 1)->first();

echo "User: {$user->email}\n";
echo "Device: {$device->name}\n";

// Test with a small range
$testDateFrom = '2025-09-27 07:11:00';
$testDateTo = '2025-09-27 07:15:00';

echo "Testing with range: {$testDateFrom} to {$testDateTo}\n";

try {
    // Test Speed Report
    $report = new \Tobuli\Reports\Reports\SpeedReport();
    $report->setUser($user);
    $report->setFormat('html');
    $report->setRange($testDateFrom, $testDateTo);
    $report->setDevicesQuery($user->devices()->where('id', 1));
    
    echo "Speed Report configured\n";
    
    // Test getItems directly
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
        
        echo "\n✓ SPEED REPORT IS NOW WORKING!\n";
        
    } else {
        echo "✗ Speed Report still not working\n";
        
        // Check if the issue is with the parent generate method
        echo "\nChecking parent generate method...\n";
        
        $reflection = new ReflectionClass($report);
        $method = $reflection->getMethod('generate');
        $method->setAccessible(true);
        
        $generateResult = $method->invoke($report);
        echo "Generate result type: " . gettype($generateResult) . "\n";
        
        if (is_array($generateResult)) {
            echo "Generate result count: " . count($generateResult) . "\n";
        }
        
        // Check if items are being set
        $itemsProperty = $reflection->getProperty('items');
        $itemsProperty->setAccessible(true);
        $items = $itemsProperty->getValue($report);
        echo "Items property: " . count($items) . "\n";
        
        if (count($items) > 0) {
            echo "Items are being set but getItems() is not returning them\n";
        }
    }
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n=== TESTING WITH FULL DATE RANGE ===\n";

// Test with the full date range from seeded data
$fullDateFrom = '2025-09-27 07:11:46';
$fullDateTo = '2025-10-27 06:18:11';

echo "Testing with full range: {$fullDateFrom} to {$fullDateTo}\n";

try {
    $report = new \Tobuli\Reports\Reports\SpeedReport();
    $report->setUser($user);
    $report->setFormat('html');
    $report->setRange($fullDateFrom, $fullDateTo);
    $report->setDevicesQuery($user->devices()->where('id', 1));
    
    $items = $report->getItems();
    echo "Speed Report items with full range: " . count($items) . "\n";
    
    if (count($items) > 0) {
        echo "✓ SUCCESS! Speed Report works with full range\n";
        
        $firstItem = $items[0];
        $totalRows = count($firstItem['table']['rows']);
        echo "Total rows in first item: {$totalRows}\n";
        
        if ($totalRows > 0) {
            $firstRow = $firstItem['table']['rows'][0];
            echo "Sample data:\n";
            echo "  - Site: {$firstRow['site']}\n";
            echo "  - Category: {$firstRow['category']}\n";
            echo "  - Plate: {$firstRow['plate_number']}\n";
            echo "  - Date From: {$firstRow['start_at']}\n";
            echo "  - Date To: {$firstRow['end_at']}\n";
            echo "  - Max Speed: {$firstRow['speed_max']} km/h\n";
            echo "  - Avg Speed: {$firstRow['speed_avg']} km/h\n";
        }
        
        echo "\n✓ SPEED REPORT IS FULLY FUNCTIONAL!\n";
    }
    
} catch (Exception $e) {
    echo "✗ Error with full range: " . $e->getMessage() . "\n";
}

echo "\n=== TEST COMPLETE ===\n";


