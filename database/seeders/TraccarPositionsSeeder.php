<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Tobuli\Entities\Device;
use Tobuli\Entities\TraccarDevice;

class TraccarPositionsSeeder extends Seeder
{
    // Configuration
    private $totalPositions = 1000000;
    private $devicesCount = 10;
    private $batchSize = 5000;
    
    // Saudi Arabia coordinates (Riyadh area)
    private $baseLatitude = 24.7136;
    private $baseLongitude = 46.6753;
    
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->command->info('Starting Traccar Positions Seeder...');
        $this->command->info("Target: {$this->totalPositions} positions across {$this->devicesCount} devices");
        
        // Disable query logging for performance
        DB::connection('traccar_mysql')->disableQueryLog();
        
        // Get or create devices
        $devices = $this->getDevices();
        
        if ($devices->isEmpty()) {
            $this->command->error('No devices found! Please create devices first.');
            return;
        }
        
        $this->command->info("Found {$devices->count()} devices");
        
        // Calculate positions per device
        $positionsPerDevice = intval($this->totalPositions / $devices->count());
        
        $totalInserted = 0;
        
        foreach ($devices as $device) {
            $this->command->info("\nGenerating positions for Device: {$device->name} (ID: {$device->id})");
            
            $inserted = $this->generatePositionsForDevice($device, $positionsPerDevice);
            $totalInserted += $inserted;
            
            $this->command->info("Inserted {$inserted} positions for device {$device->id}");
        }
        
        $this->command->info("\n✓ Seeding completed!");
        $this->command->info("Total positions inserted: {$totalInserted}");
    }
    
    /**
     * Get existing devices from database
     */
    private function getDevices()
    {
        return Device::with('traccar')
            ->limit($this->devicesCount)
            ->get();
    }
    
    /**
     * Generate positions for a single device
     */
    private function generatePositionsForDevice($device, $count)
    {
        $traccarDevice = $device->traccar;
        $tableName = "positions_{$traccarDevice->id}";
        
        // Ensure table exists
        $this->ensurePositionsTable($tableName);
        
        // Generate realistic routes
        $positions = $this->generateRealisticRoute($device, $count);
        
        // Insert in batches
        $totalInserted = 0;
        $chunks = array_chunk($positions, $this->batchSize);
        
        $progressBar = $this->command->getOutput()->createProgressBar(count($chunks));
        $progressBar->start();
        
        foreach ($chunks as $batch) {
            $this->insertBatch($tableName, $batch);
            $totalInserted += count($batch);
            $progressBar->advance();
        }
        
        $progressBar->finish();
        $this->command->line('');
        
        return $totalInserted;
    }
    
    /**
     * Ensure positions table exists for device
     */
    private function ensurePositionsTable($tableName)
    {
        // Table should already exist, just verify
        $connection = DB::connection('traccar_mysql');
        
        if (!$connection->getSchemaBuilder()->hasTable($tableName)) {
            $this->command->error("Table {$tableName} does not exist!");
            throw new \Exception("Table {$tableName} does not exist!");
        }
    }
    
    /**
     * Generate realistic GPS route with movement patterns
     */
    private function generateRealisticRoute($device, $count)
    {
        $positions = [];
        $startTime = Carbon::now()->subDays(30);
        
        // Start position (near Riyadh)
        $currentLat = $this->baseLatitude + (rand(-100, 100) / 1000);
        $currentLon = $this->baseLongitude + (rand(-100, 100) / 1000);
        
        // Generate multiple trips
        $tripsCount = intval($count / 500); // ~500 positions per trip
        $positionsPerTrip = intval($count / $tripsCount);
        
        for ($trip = 0; $trip < $tripsCount; $trip++) {
            // Random time for this trip (between 6 AM and 10 PM)
            $tripStartTime = $startTime->copy()->addDays($trip % 30)->setHour(rand(6, 22))->setMinute(rand(0, 59));
            
            // Trip parameters
            $tripType = rand(1, 3); // 1: urban, 2: highway, 3: mixed
            
            for ($i = 0; $i < $positionsPerTrip; $i++) {
                // Time progression (10-60 seconds between positions)
                $timestamp = $tripStartTime->copy()->addSeconds($i * rand(10, 60));
                
                // Speed based on trip type and position in trip
                $speed = $this->calculateRealisticSpeed($tripType, $i, $positionsPerTrip);
                
                // Movement calculation
                if ($speed > 5) { // Moving
                    $course = rand(0, 359);
                    // Calculate new position based on speed and time
                    $distance = ($speed * 0.514444 * 30) / 111320; // Convert knots to degrees
                    $currentLat += cos(deg2rad($course)) * $distance + (rand(-10, 10) / 10000);
                    $currentLon += sin(deg2rad($course)) * $distance + (rand(-10, 10) / 10000);
                } else { // Stopped
                    $course = 0;
                    // Small GPS drift
                    $currentLat += (rand(-1, 1) / 100000);
                    $currentLon += (rand(-1, 1) / 100000);
                }
                
                $positions[] = [
                    'protocol' => 'gt06',
                    'latitude' => round($currentLat, 6),
                    'longitude' => round($currentLon, 6),
                    'speed' => round($speed, 2),
                    'altitude' => rand(500, 800),
                    'course' => $course,
                    'time' => $timestamp->format('Y-m-d H:i:s'),
                    'device_time' => $timestamp->format('Y-m-d H:i:s'),
                    'server_time' => $timestamp->format('Y-m-d H:i:s'),
                    'valid' => 1,
                    'other' => '<info><sat>12</sat><hdop>0.8</hdop></info>',
                ];
            }
        }
        
        return $positions;
    }
    
    /**
     * Calculate realistic speed based on trip type
     */
    private function calculateRealisticSpeed($tripType, $position, $totalPositions)
    {
        // Different speed profiles for different trip types
        switch ($tripType) {
            case 1: // Urban (0-60 km/h with frequent stops)
                $progress = $position / $totalPositions;
                if ($progress < 0.1 || $progress > 0.9) {
                    return rand(0, 15); // Starting/ending slow
                }
                if ($position % 50 < 10) {
                    return rand(0, 5); // Occasional stops
                }
                return rand(20, 60); // Normal city speed
                
            case 2: // Highway (80-120 km/h consistent)
                $progress = $position / $totalPositions;
                if ($progress < 0.05 || $progress > 0.95) {
                    return rand(0, 30); // Entering/exiting highway
                }
                return rand(80, 120); // Highway speed
                
            case 3: // Mixed
                if ($position % 100 < 40) {
                    return rand(20, 60); // Urban part
                } else if ($position % 100 < 50) {
                    return rand(0, 10); // Stop/slow
                } else {
                    return rand(70, 110); // Highway part
                }
                
            default:
                return rand(0, 80);
        }
    }
    
    /**
     * Insert batch of positions using raw query for performance
     */
    private function insertBatch($tableName, $batch)
    {
        if (empty($batch)) {
            return;
        }
        
        $connection = DB::connection('traccar_mysql');
        
        // Build values string
        $values = [];
        foreach ($batch as $position) {
            $other = str_replace("'", "''", $position['other']); // Escape single quotes
            
            $values[] = sprintf(
                "('%s', '%s', '%s', '%s', %d, %.6f, %.6f, %d, %.2f, %d, '%s', 0, NULL)",
                $position['protocol'],
                $position['server_time'],
                $position['device_time'],
                $position['time'],
                $position['valid'],
                $position['latitude'],
                $position['longitude'],
                $position['altitude'],
                $position['speed'],
                $position['course'],
                $other
            );
        }
        
        $valuesString = implode(',', $values);
        
        $sql = "INSERT INTO `{$tableName}` 
                (protocol, server_time, device_time, time, valid, latitude, longitude, altitude, speed, course, other, distance, sensors_values) 
                VALUES {$valuesString}";
        
        $connection->statement($sql);
    }
}
