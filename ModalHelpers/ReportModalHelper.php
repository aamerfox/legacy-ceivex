<?php namespace ModalHelpers;

set_time_limit(18000);

use Carbon\Carbon;
use CustomFacades\Repositories\ReportRepo;
use CustomFacades\Server;
use CustomFacades\Validators\ReportFormValidator;
use CustomFacades\Validators\ReportSaveFormValidator;
use Formatter;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Tobuli\Entities\Geofence;
use Tobuli\Entities\Report;
use Tobuli\Exceptions\ValidationException;
use Tobuli\Reports\ReportManager;
use Tobuli\Services\EntityLoader\DevicesGroupLoader;
use Tobuli\Services\EntityLoader\DevicesLoader;
use Tobuli\Services\EntityLoader\UserDevicesGroupLoader;

class ReportModalHelper extends ModalHelper
{
    private $reportManager;
    private UserDevicesGroupLoader $userDevicesLoader;

    function __construct()
    {
        parent::__construct();

        $this->reportManager = (new ReportManager())->setUser($this->user);
        $this->userDevicesLoader = new UserDevicesGroupLoader($this->user);
        $this->userDevicesLoader->setRequestKey('devices');

        Server::setMemoryLimit(config('server.report_memory_limit'));
    }

    public function get()
    {
        $this->checkException('reports', 'view');

        $limit = Arr::get($this->data, 'limit', 10);
        $reports = ReportRepo::searchAndPaginate(['filter' => ['user_id' => $this->user->id]], 'id', 'desc', $limit);

        if (!config('addon.report_send_to_ftp')) {
            $reports->through(function ($report) {
                unset($report->ftp);

                return $report;
            });
        }

        $types = $this->reportManager->getUserEnabledNameList($this->user);

        if ($this->api) {
            $reports->load('devices');
            $reports = $reports->toArray();
            $reports['url'] = route('api.get_reports');
            foreach ($reports['data'] as &$item) {
                $item['devices'] = Arr::pluck($item['devices'], 'id');
                $item['geofences'] = Arr::pluck($item['geofences'], 'id');
            }
            $new_arr = [];
            foreach ($types as $id => $title) {
                array_push($new_arr, ['id' => $id, 'title' => $title]);
            }
            $types = $new_arr;
        }

        return compact('reports', 'types');
    }

    public function createData()
    {
        $this->checkException('reports', 'create');

        $devices = $this->user->devices()
            ->when(!$this->user->isAdmin(), function($query) {
                return $query->unexpired();
            });

        if (empty($devices->count()))
            return $this->api ? ['status' => 0, 'errors' => ['id' => trans('front.no_devices')]] : modal(trans('front.no_devices'), 'warning');

        $geofences = Geofence::userAccessible($this->user)->orderBy('name')->get();

        $formats = ReportManager::getFormats();

        $stops = config('tobuli.stops_seconds');

        $filters = [
            '0' => '',
            '1' => trans('front.today'),
            '2' => trans('front.yesterday'),
            '3' => trans('front.before_2_days'),
            '4' => trans('front.before_3_days'),
            '5' => trans('front.this_week'),
            '6' => trans('front.last_week'),
            '7' => trans('front.this_month'),
            '8' => trans('front.last_month'),
        ];

        $metas = $this->reportManager->getMetaList($this->user);

        $types = $types_list = $this->reportManager->getUserEnabledNameList($this->user);
//        dd($this->user);

        if ($this->api) {
            $formats = apiArray($formats);
            $stops = apiArray($stops);
            $filters = apiArray($filters);
            $types = apiArray($types);
            $metas = apiArray($metas);
        }

        $reports = ReportRepo::searchAndPaginate(['filter' => ['user_id' => $this->user->id]], 'id', 'desc', 10);

        if (!config('addon.report_send_to_ftp')) {
            $reports->through(function ($report) {
                unset($report->ftp);

                return $report;
            });
        }

        $reports->setPath(route('reports.index'));

        if ($this->api) {
            $reports = $reports->toArray();
            $reports['url'] = route('api.get_reports');
            $geofences = $geofences->toArray();

            //devices list return as array, not object
            $devices = array_values( $devices->get()->all() );
        } else {
            $devices = [];
        }

        return compact('devices', 'geofences', 'formats', 'stops', 'filters', 'types', 'types_list', 'reports', 'metas');
    }

    public function create()
    {
        if (empty($this->data['id'])) {
            $item = null;

            $this->checkException('reports', 'store');
        } else {
            $item = Report::find($this->data['id']);

            $this->checkException('reports', 'update', $item);
        }

        if (!config('addon.report_send_to_ftp')) {
            unset($this->data['ftp']);
            unset($this->data['send_to_ftp']);
        }

        if ($this->api) {
            if (isset($this->data['devices']) && !is_array($this->data['devices']))
                $this->data['devices'] = json_decode($this->data['devices'], TRUE);

            if (isset($this->data['geofences']) && !is_array($this->data['geofences']))
                $this->data['geofences'] = json_decode($this->data['geofences'], TRUE);
        }

        $this->data['for_all_user_devices'] = $this->getForAllUserDevicesValue($item);

        if (isset($this->data['datetime_from']) && isset($this->data['datetime_to'])) {
            $this->data['date_from'] = Carbon::parse($this->data['datetime_from'])->format('Y-m-d');
            $this->data['from_time'] = Carbon::parse($this->data['datetime_from'])->format('H:i');
            $this->data['date_to'] = Carbon::parse($this->data['datetime_to'])->format('Y-m-d');
            $this->data['to_time'] = Carbon::parse($this->data['datetime_to'])->format('H:i');
        }

        $this->validate($this->data);

        ReportSaveFormValidator::validate('create', $this->data);

        $type = $this->reportManager->getType($this->data['type']);

        $now = Carbon::parse( Formatter::time()->convert(date('Y-m-d H:i:s'), 'Y-m-d') );

        if ($type->hasDateFrom()) {
            $days = $now->diffInDays(Carbon::parse($this->data['date_from']), false);
            $this->data['from_format'] = $days . ' days ' . (empty($this->data['from_time']) ? '00:00' : $this->data['from_time']);

            if (!$this->api) {
                $this->data['date_from'] .= ' ' . (empty($this->data['from_time']) ? '00:00' : $this->data['from_time']);
            }
        }

        if ($type->hasDateTo()) {
            $days = $now->diffInDays(Carbon::parse($this->data['date_to']), false);
            $this->data['to_format'] = $days . ' days ' . (empty($this->data['to_time']) ? '00:00' : $this->data['to_time']);

            if (!$this->api) {
                $this->data['date_to'] .= ' ' . (empty($this->data['to_time']) ? '00:00' : $this->data['to_time']);
            }
        }

        $this->data['email'] = implode(';', $this->data['send_to_email'] ?? []);

        if (isset($this->data['send_to_ftp'])) {
            $this->data['ftp'] = $this->data['send_to_ftp'];
        }

        $daily_time = '00:00';
        if (isset($this->data['daily_time']) && preg_match("/(2[0-4]|[01][1-9]|10):([0-5][0-9])/", $this->data['daily_time']))
            $daily_time = $this->data['daily_time'];

        $this->data['daily_time'] = $daily_time;

        $weekly_time = '00:00';
        if (isset($this->data['weekly_time']) && preg_match("/(2[0-4]|[01][1-9]|10):([0-5][0-9])/", $this->data['weekly_time']))
            $weekly_time = $this->data['weekly_time'];

        $this->data['weekly_time'] = $weekly_time;

        $monthly_time = '00:00';
        if (isset($this->data['monthly_time']) && preg_match("/(2[0-4]|[01][1-9]|10):([0-5][0-9])/", $this->data['monthly_time']))
            $monthly_time = $this->data['monthly_time'];

        $this->data['monthly_time'] = $monthly_time;

        if ( !empty($this->data['id']) && empty(ReportRepo::find($this->data['id'])) ) {
            unset($this->data['id']);
        }

        if (empty($this->data['id'])) {

            $item = ReportRepo::create($this->data + [
                    'user_id'           => $this->user->id,
                    'daily_email_sent'  => date('Y-m-d', strtotime("-1 day")),
                    'weekly_email_sent' => date("Y-m-d", strtotime("{$this->user->week_start_weekday} this week")),
                    'monthly_email_sent' => date("Y-m-d", strtotime("first day this month"))
                ]);
        } else {
            $item = ReportRepo::findWhere(['id' => $this->data['id'], 'user_id' => $this->user->id]);
            if (!empty($item))
                ReportRepo::update($item->id, $this->data);
        }

        if (!empty($item)) {
            if ($this->api) {
                if (isset($this->data['devices']) && is_array($this->data['devices']) && !empty($this->data['devices']))
                    $item->devices()->sync($this->data['devices']);
            } else {
                $item->devices()->syncLoader($this->userDevicesLoader);
            }

            if (isset($this->data['geofences']) && is_array($this->data['geofences']) && !empty($this->data['geofences']))
                $item->geofences()->sync($this->data['geofences']);

            if (isset($this->data['pois']) && is_array($this->data['pois']) && !empty($this->data['pois']))
                $item->pois()->sync($this->data['pois']);
        }

        return ['status' => $this->api ? 1 : 2];
    }

    private function getForAllUserDevicesValue(?Report $item): bool
    {
        if (!$this->userDevicesLoader->hasSelect()) {
            return $item->for_all_user_devices ?? false;
        }

        return $this->userDevicesLoader->hasSelectAll();
    }

    public function generate($data = NULL)
    {
        $this->checkException('reports', 'view');

        if (is_null($data))
            $data = $this->data;

        ReportFormValidator::validate('create', $this->data);

        $data['date_from'] = ($data['date_from'] ?? '') . (empty($data['from_time']) ? '' : ' ' . $data['from_time']);
        $data['date_to']   = ($data['date_to'] ?? '') . (empty($data['to_time']) ? '' : ' ' . $data['to_time']);

        $this->validate($data);

        if (!isset($data['generate'])) {
            unset($data['_token']);
            unset($data['from_time']);
            unset($data['to_time']);

            return [
                'status' => 3,
                'url' => route($this->api ? 'api.generate_report' : 'reports.update').'?'.http_build_query($data + ['generate' => 1], '', '&')
            ];
        }

        if (!$this->api) {
            unset($data['devices']);

            $report = $this->reportManager->report($data['type']);

            if ($report->hasAllDevices() && !$this->userDevicesLoader->hasSelect()) {
                $loader = new DevicesGroupLoader($this->user);
                $loader->setRequestKey('devices');
            } else {
                $loader = $this->userDevicesLoader;
            }

            $data['devices_query'] = $loader->getQuerySelected();

            if ($report->isDeviceless() && !$data['devices_query']->count()) {
                $data['devices_query'] = $loader->getQueryItems();
            }
        }

        $report = $this->reportManager->fromRequest($data);

        if (!Arr::get($data, 'view'))
            return $report->download();

        return in_array(Arr::get($data, 'format'), ['html', 'json', 'csv']) ? $report->view() : $report->download();
    }

    public function generateForDisplay($data = NULL)
    {
        $this->checkException('reports', 'view');

        if (is_null($data))
            $data = $this->data;

        ReportFormValidator::validate('create', $this->data);

        $data['date_from'] = ($data['date_from'] ?? '') . (empty($data['from_time']) ? '' : ' ' . $data['from_time']);
        $data['date_to']   = ($data['date_to'] ?? '') . (empty($data['to_time']) ? '' : ' ' . $data['to_time']);
        
        // Disable scheduling for display view (no email required)
        $data['daily'] = 0;
        $data['weekly'] = 0;
        $data['monthly'] = 0;
        
        $this->validate($data);

        // Force HTML format for blade template rendering
        $data['format'] = 'html';
        $data['view'] = true;

        if (!$this->api) {
            unset($data['devices']);

            $report = $this->reportManager->report($data['type']);

            if ($report->hasAllDevices() && !$this->userDevicesLoader->hasSelect()) {
                $loader = new DevicesGroupLoader($this->user);
                $loader->setRequestKey('devices');
            } else {
                $loader = $this->userDevicesLoader;
            }

            $data['devices_query'] = $loader->getQuerySelected();

            if ($report->isDeviceless() && !$data['devices_query']->count()) {
                $data['devices_query'] = $loader->getQueryItems();
            }
        }

        $report = $this->reportManager->fromRequest($data);

        // Force HTML format
        $report->setFormat('html');
        
        // Generate the report and return rendered HTML
        $view = $report->view();

        // If view() returns a Laravel View object, render it to string
        if (is_object($view) && method_exists($view, 'render')) {
            dd($view->render());

            return $view->render();
        }
        
        // Otherwise return as-is (might be a string already)
        return $view;
    }

    public function generateForGrid($data = NULL)
    {
        $this->checkException('reports', 'view');

        if (is_null($data))
            $data = $this->data;

        ReportFormValidator::validate('create', $this->data);

        $data['date_from'] = ($data['date_from'] ?? '') . (empty($data['from_time']) ? '' : ' ' . $data['from_time']);
        $data['date_to']   = ($data['date_to'] ?? '') . (empty($data['to_time']) ? '' : ' ' . $data['to_time']);
        
        // Disable scheduling for grid view (no email required)
        $data['daily'] = 0;
        $data['weekly'] = 0;
        $data['monthly'] = 0;
        
        $this->validate($data);

        // Force JSON format for grid
        $data['format'] = 'json';
        $data['view'] = true;

        if (!$this->api) {
            unset($data['devices']);

            $report = $this->reportManager->report($data['type']);

            if ($report->hasAllDevices() && !$this->userDevicesLoader->hasSelect()) {
                $loader = new DevicesGroupLoader($this->user);
                $loader->setRequestKey('devices');
            } else {
                $loader = $this->userDevicesLoader;
            }

            $data['devices_query'] = $loader->getQuerySelected();

            if ($report->isDeviceless() && !$data['devices_query']->count()) {
                $data['devices_query'] = $loader->getQueryItems();
            }
        }

        $report = $this->reportManager->fromRequest($data);
        
        // Force JSON format for data extraction
        $report->setFormat('json');
        
        // Generate the report and get JSON data
        $jsonString = $report->view();
        $reportData = json_decode($jsonString, true);
        
        // Add title from report
        $reportData['title'] = $report->title();
        
        // Merge global totals and meta into items if they exist
        if (isset($reportData['totals']) && !empty($reportData['totals'])) {
            // Add global totals to each item if items don't have totals
            if (isset($reportData['items']) && is_array($reportData['items'])) {
                foreach ($reportData['items'] as &$item) {
                    if (!isset($item['totals']) || empty($item['totals'])) {
                        $item['totals'] = $reportData['totals'];
                    } else {
                        // Merge global totals with item totals
                        $item['totals'] = array_merge($reportData['totals'], $item['totals']);
                    }
                }
                unset($item);
            }
        }
        
        if (isset($reportData['meta']) && !empty($reportData['meta'])) {
            // Add global meta to each item if items don't have meta
            if (isset($reportData['items']) && is_array($reportData['items'])) {
                foreach ($reportData['items'] as &$item) {
                    if (!isset($item['meta'])) {
                        $item['meta'] = $reportData['meta'];
                    }
                }
                unset($item);
            }
        }
        
        // Transform to AG Grid format
        return $this->formatReportDataForGrid($reportData, $report);
    }

    /**
     * Recursively flatten any nested structure into flat key-value pairs
     * 
     * @param mixed $item The item to flatten
     * @param string $prefix Prefix for nested keys (e.g., 'totals.')
     * @param int $depth Current recursion depth (max 12 to prevent infinite loops)
     * @return array Flat array of key => value pairs
     */
    private function flattenReportItem($item, $prefix = '', $depth = 0)
    {
        $result = [];
        
        // Prevent infinite recursion (increased from 8 to 12 for deeper structures like sensors/events)
        if ($depth > 12) {
            // Log warning if we hit the limit
            if (config('app.debug')) {
                \Log::warning('Report flattening hit recursion limit at depth 12', [
                    'prefix' => $prefix,
                    'item_type' => gettype($item)
                ]);
            }
            return $result;
        }
        
        // Handle null or empty
        if ($item === null || $item === '') {
            return $result;
        }
        
        // Handle arrays and objects
        if (is_array($item) || is_object($item)) {
            foreach ($item as $key => $value) {
                // Skip internal/error keys
                if (in_array($key, ['error', 'items', 'device_id'])) {
                    continue;
                }
                
                // Handle table format separately (don't flatten it)
                if ($key === 'table' && is_array($value)) {
                    // Table structure is handled separately in formatReportDataForGrid
                    continue;
                }
                
                $fullKey = $prefix ? $prefix . '.' . $key : $key;
                
                // Handle meta JSON strings
                if ($key === 'meta' && is_string($value)) {
                    $metaJson = json_decode($value, true);
                    if (is_array($metaJson)) {
                        $result = array_merge($result, $this->flattenReportItem($metaJson, $fullKey, $depth + 1));
                    }
                    continue;
                }
                
                // Handle sensors data (common in many reports)
                if (in_array($key, ['sensors', 'sensor_data', 'parameters']) && is_array($value)) {
                    foreach ($value as $sensorKey => $sensorValue) {
                        if (is_array($sensorValue) && isset($sensorValue['name']) && isset($sensorValue['value'])) {
                            // Format: sensors.sensor_name: value
                            $sensorName = $this->sanitizeFieldName($sensorValue['name']);
                            $result[$fullKey . '.' . $sensorName] = $this->formatCellValue($sensorValue['value']);
                        } else {
                            // Generic sensor handling
                            $nested = $this->flattenReportItem($sensorValue, $fullKey . '.' . $sensorKey, $depth + 1);
                            $result = array_merge($result, $nested);
                        }
                    }
                    continue;
                }
                
                // Handle events data (common in event-based reports)
                if (in_array($key, ['events', 'event_data', 'alerts']) && is_array($value)) {
                    // For large event arrays, aggregate or take first few
                    if (count($value) > 20) {
                        $result[$fullKey . '_count'] = count($value);
                        $result[$fullKey . '_summary'] = 'Multiple events (' . count($value) . ')';
                    } else {
                        // Flatten individual events
                        foreach ($value as $eventIndex => $eventValue) {
                            if (is_array($eventValue)) {
                                $nested = $this->flattenReportItem($eventValue, $fullKey . '.' . $eventIndex, $depth + 1);
                                $result = array_merge($result, $nested);
                            }
                        }
                    }
                    continue;
                }
                
                // Handle custom fields (common in many reports)
                if (in_array($key, ['custom_fields', 'custom_data', 'attributes']) && is_array($value)) {
                    foreach ($value as $cfKey => $cfValue) {
                        if (is_array($cfValue) && isset($cfValue['label']) && isset($cfValue['value'])) {
                            $cfLabel = $this->sanitizeFieldName($cfValue['label']);
                            $result[$fullKey . '.' . $cfLabel] = $this->formatCellValue($cfValue['value']);
                        } else {
                            $nested = $this->flattenReportItem($cfValue, $fullKey . '.' . $cfKey, $depth + 1);
                            $result = array_merge($result, $nested);
                        }
                    }
                    continue;
                }
                
                // Handle value structures: ['title' => '...', 'value' => '...']
                if (is_array($value) && isset($value['value'])) {
                    // Extract the value
                    $extractedValue = $value['value'];
                    
                    // Store title if available for column header
                    if (isset($value['title'])) {
                        $result[$fullKey . '.title'] = $value['title'];
                    }
                    
                    // If value is an array, handle it recursively
                    if (is_array($extractedValue)) {
                        // Check if it's an indexed array (not associative)
                        $isIndexed = array_keys($extractedValue) === range(0, count($extractedValue) - 1);
                        
                        if ($isIndexed) {
                            // It's an indexed array of items
                            // Check if items have title/value structure
                            $hasTitleValue = false;
                            foreach ($extractedValue as $subItem) {
                                if (is_array($subItem) && isset($subItem['title']) && isset($subItem['value'])) {
                                    $hasTitleValue = true;
                                    break;
                                }
                            }
                            
                            if ($hasTitleValue) {
                                // Format as title: value pairs
                                $formattedValues = [];
                                foreach ($extractedValue as $subItem) {
                                    if (is_array($subItem) && isset($subItem['title']) && isset($subItem['value'])) {
                                        $formattedValues[] = $subItem['title'] . ': ' . $subItem['value'];
                                    }
                                }
                                if (!empty($formattedValues)) {
                                    $result[$fullKey] = implode(', ', $formattedValues);
                                }
                            } else {
                                // Simple indexed array - format as comma-separated
                                $formattedValues = [];
                                foreach ($extractedValue as $subItem) {
                                    if (is_array($subItem)) {
                                        // Recursively flatten nested arrays
                                        $nested = $this->flattenReportItem($subItem, $fullKey, $depth + 1);
                                        if (!empty($nested)) {
                                            $result = array_merge($result, $nested);
                                        }
                                    } else {
                                        $formattedValues[] = $this->formatCellValue($subItem);
                                    }
                                }
                                if (!empty($formattedValues)) {
                                    $result[$fullKey] = implode(', ', $formattedValues);
                                }
                            }
                        } else {
                            // Associative array - recursively flatten it to extract all fields
                            $nested = $this->flattenReportItem($extractedValue, $fullKey, $depth + 1);
                            if (!empty($nested)) {
                                $result = array_merge($result, $nested);
                            } else {
                                // If no nested structure found, use the value as is
                                $result[$fullKey] = $this->formatCellValue($extractedValue);
                            }
                        }
                    } else {
                        // Simple value
                        $result[$fullKey] = $this->formatCellValue($extractedValue);
                    }
                } elseif (is_array($value) || is_object($value)) {
                    // Check if it's a simple indexed array (not nested structure)
                    $isIndexed = is_array($value) && array_keys($value) === range(0, count($value) - 1);
                    
                    if ($isIndexed && count($value) <= 10) {
                        // Simple array - format as comma-separated
                        $formattedValues = [];
                        foreach ($value as $subItem) {
                            $formattedValues[] = $this->formatCellValue($subItem);
                        }
                        $result[$fullKey] = implode(', ', $formattedValues);
                    } else {
                        // Recursively flatten nested structures
                        $nested = $this->flattenReportItem($value, $fullKey, $depth + 1);
                        $result = array_merge($result, $nested);
                    }
                } else {
                    // Simple value
                    $result[$fullKey] = $this->formatCellValue($value);
                }
            }
        } else {
            // Simple value
            $result[$prefix] = $this->formatCellValue($item);
        }
        
        return $result;
    }

    /**
     * Extract all unique columns from all items
     * 
     * @param array $items Array of report items
     * @return array Array of column definitions with keys and titles
     */
    private function extractAllColumns($items)
    {
        $allKeys = [];
        $keyTitles = [];
        $keyPriorities = [];
        
        // Priority order for common fields (lower number = higher priority)
        $priorityMap = [
            'device_name' => 1,
            'device.name' => 1,
            'title' => 1,
            'start' => 2,
            'end' => 2,
            'totals.start' => 2,
            'totals.end' => 2,
            'distance' => 3,
            'totals.distance' => 3,
        ];
        
        // Flatten all items to find all unique keys
        foreach ($items as $item) {
            $flattened = $this->flattenReportItem($item);
            
            // Add device_name if available in item but not in flattened
            if (!isset($flattened['device_name']) && !isset($flattened['device.name'])) {
                $deviceName = $item['device_name'] ?? $item['title'] ?? null;
                if ($deviceName) {
                    $flattened['device_name'] = $deviceName;
                }
            }
            
            // Also check for device_name in nested structures
            if (!isset($flattened['device_name']) && !isset($flattened['device.name'])) {
                // Try to find device name in meta or other nested structures
                if (isset($item['meta']) && is_string($item['meta'])) {
                    $metaJson = json_decode($item['meta'], true);
                    if (is_array($metaJson) && isset($metaJson['device.name']) && isset($metaJson['device.name']['value'])) {
                        $flattened['device_name'] = $metaJson['device.name']['value'];
                    }
                }
            }
            
            foreach ($flattened as $key => $value) {
                // Skip title keys (they're metadata)
                if (strpos($key, '.title') !== false) {
                    $baseKey = str_replace('.title', '', $key);
                    if (!isset($keyTitles[$baseKey])) {
                        $keyTitles[$baseKey] = $value;
                    }
                    continue;
                }
                
                // Add key even if value is empty - we want to preserve all columns
                // This ensures that columns with empty/null values in some items are still shown
                if (!in_array($key, $allKeys)) {
                    $allKeys[] = $key;
                    $keyPriorities[$key] = $priorityMap[$key] ?? 999;
                }
            }
        }
        
        // Log column extraction if debug is enabled
        if (config('app.debug')) {
            \Log::info('Extracted columns from items', [
                'total_columns' => count($allKeys),
                'columns' => $allKeys
            ]);
        }
        
        // Sort keys by priority, then alphabetically
        usort($allKeys, function($a, $b) use ($keyPriorities) {
            $priorityA = $keyPriorities[$a] ?? 999;
            $priorityB = $keyPriorities[$b] ?? 999;
            
            if ($priorityA !== $priorityB) {
                return $priorityA <=> $priorityB;
            }
            
            return strcmp($a, $b);
        });
        
        // Build column definitions with type detection
        $columns = [];
        foreach ($allKeys as $key) {
            // Get title from stored titles or generate from key
            $title = $keyTitles[$key] ?? $this->generateTitleFromKey($key);
            
            // Determine if this should be pinned (device name)
            $pinned = in_array($key, ['device_name', 'device.name', 'title']) ? 'left' : null;
            
            // Detect column data type by sampling values from items
            $columnType = $this->detectColumnType($items, $key);
            
            $columnDef = [
                'headerName' => $title,
                'field' => $this->sanitizeFieldName($key),
                'sortable' => true,
                'filter' => true,
                'resizable' => true,
                'minWidth' => $pinned ? 150 : 120,
            ];
            
            // Add pinned property if needed
            if ($pinned) {
                $columnDef['pinned'] = $pinned;
            }
            
            // Add type-specific properties
            if ($columnType === 'number') {
                $columnDef['filter'] = 'agNumberColumnFilter';
                $columnDef['type'] = 'numericColumn';
                $columnDef['cellClass'] = 'ag-right-aligned-cell';
            } elseif ($columnType === 'date') {
                $columnDef['filter'] = 'agDateColumnFilter';
                $columnDef['type'] = 'dateColumn';
            } else {
                $columnDef['filter'] = 'agTextColumnFilter';
            }
            
            $columns[] = $columnDef;
        }
        
        return $columns;
    }

    /**
     * Detect column data type by sampling values from items
     * 
     * @param array $items Array of report items
     * @param string $key The key to check
     * @return string Column type: 'number', 'date', or 'text'
     */
    private function detectColumnType($items, $key)
    {
        $samples = [];
        $sampleCount = min(10, count($items)); // Sample first 10 items
        
        foreach (array_slice($items, 0, $sampleCount) as $item) {
            $flattened = $this->flattenReportItem($item);
            
            // Find the value for this key (accounting for sanitization)
            foreach ($flattened as $flatKey => $flatValue) {
                if ($this->sanitizeFieldName($flatKey) === $this->sanitizeFieldName($key)) {
                    if ($flatValue !== '' && $flatValue !== null) {
                        $samples[] = $flatValue;
                    }
                    break;
                }
            }
            
            // Stop if we have enough samples
            if (count($samples) >= 5) {
                break;
            }
        }
        
        // No samples found - default to text
        if (empty($samples)) {
            return 'text';
        }
        
        // Check if all samples are numeric
        $numericCount = 0;
        $dateCount = 0;
        
        foreach ($samples as $sample) {
            // Check if it's numeric (including formatted numbers)
            $cleanedSample = str_replace(',', '', $sample);
            if (is_numeric($cleanedSample)) {
                $numericCount++;
            }
            
            // Check if it's a date string
            if (is_string($sample) && preg_match('/^\d{4}-\d{2}-\d{2}/', $sample)) {
                $dateCount++;
            }
        }
        
        $totalSamples = count($samples);
        
        // If 80%+ are dates, classify as date
        if ($dateCount / $totalSamples >= 0.8) {
            return 'date';
        }
        
        // If 80%+ are numeric, classify as number
        if ($numericCount / $totalSamples >= 0.8) {
            return 'number';
        }
        
        // Default to text
        return 'text';
    }

    /**
     * Generate a human-readable title from a key
     * 
     * @param string $key The key to convert
     * @return string Human-readable title
     */
    private function generateTitleFromKey($key)
    {
        // Remove prefixes
        $key = str_replace(['totals.', 'meta.', 'table.'], '', $key);
        
        // Convert snake_case and camelCase to Title Case
        $key = str_replace('_', ' ', $key);
        $key = preg_replace('/([a-z])([A-Z])/', '$1 $2', $key);
        
        // Capitalize first letter of each word
        $key = ucwords(strtolower($key));
        
        return $key;
    }

    /**
     * Extract all rows from items using flattened structure
     * 
     * @param array $items Array of report items
     * @param array $columns Array of column definitions
     * @return array Array of row data
     */
    private function extractAllRows($items, $columns)
    {
        $rows = [];
        
        // Create field map from columns
        $fieldMap = [];
        foreach ($columns as $column) {
            $fieldMap[$column['field']] = $column['headerName'];
        }
        
        // Flatten each item and map to columns
        foreach ($items as $item) {
            $flattened = $this->flattenReportItem($item);
            
            // Try to extract device name from item if not in flattened data
            if (!isset($flattened['device_name']) && !isset($flattened['device.name']) && !isset($flattened['title'])) {
                $deviceName = $item['device_name'] ?? $item['title'] ?? null;
                if ($deviceName) {
                    $flattened['device_name'] = $deviceName;
                }
            }
            
            $row = [];
            
            // Map flattened data to column fields
            foreach ($columns as $column) {
                $field = $column['field'];
                $originalKey = null;
                
                // Find the original key that matches this field
                // (since sanitization might change the key)
                foreach ($flattened as $key => $value) {
                    if ($this->sanitizeFieldName($key) === $field) {
                        $originalKey = $key;
                        break;
                    }
                }
                
                if ($originalKey !== null && isset($flattened[$originalKey])) {
                    $row[$field] = $flattened[$originalKey];
                } else {
                    // Check if it's a device name field and try alternative sources
                    if ($field === 'device_name') {
                        $deviceName = $item['device_name'] ?? $item['title'] ?? '';
                        if ($deviceName) {
                            $row[$field] = $deviceName;
                        } else {
                            $row[$field] = '';
                        }
                    } else {
                        $row[$field] = '';
                    }
                }
            }
            
            if (!empty($row)) {
                $rows[] = $row;
            }
        }
        
        return $rows;
    }

    /**
     * Detect the data structure pattern of the report
     * 
     * @param array $reportData The report data including items, totals, meta
     * @param object $report The report instance
     * @return array Structure information with type and configuration
     */
    private function detectReportStructure($reportData, $report)
    {
        $debug = config('app.debug');
        
        $items = $reportData['items'] ?? [];
        if (empty($items)) {
            return ['type' => 'empty', 'pattern' => null];
        }
        
        $firstItem = reset($items);
        $structure = [
            'type' => null,
            'pattern' => null,
            'has_device_context' => isset($firstItem['device_name']) || isset($firstItem['title']),
            'has_global_totals' => isset($reportData['totals']) && !empty($reportData['totals']),
            'has_global_meta' => isset($reportData['meta']) && !empty($reportData['meta']),
            'sample_item' => $firstItem
        ];
        
        // Pattern Detection Priority (most specific to least specific)
        
        // Priority 1: Table with rows array (most common structured format)
        if (isset($firstItem['table']['rows']) && is_array($firstItem['table']['rows']) && !empty($firstItem['table']['rows'])) {
            $structure['type'] = 'table_rows';
            $structure['pattern'] = 'table.rows';
            $structure['data_path'] = 'table.rows';
            $structure['columns_from'] = 'first_row_keys';
            
            if ($debug) {
                \Log::info('Detected structure: table_rows', [
                    'first_row_keys' => array_keys(reset($firstItem['table']['rows'])),
                    'rows_count' => count($firstItem['table']['rows'])
                ]);
            }
            return $structure;
        }
        
        // Priority 2: Table with head/body structure (structured table like old format)
        if (isset($firstItem['table']['head']) && is_array($firstItem['table']['head'])) {
            $structure['type'] = 'table_structured';
            $structure['pattern'] = 'table.head+body';
            $structure['data_path'] = 'table.body';
            $structure['columns_from'] = 'table_head';
            $structure['headers'] = $firstItem['table']['head'];
            
            if ($debug) {
                \Log::info('Detected structure: table_structured', [
                    'headers' => $firstItem['table']['head'],
                    'body_rows' => isset($firstItem['table']['body']) ? count($firstItem['table']['body']) : 0
                ]);
            }
            return $structure;
        }
        
        // Priority 3: Totals only (summary format - one row per device)
        if (isset($firstItem['totals']) && !empty($firstItem['totals']) && !isset($firstItem['table'])) {
            $structure['type'] = 'totals_only';
            $structure['pattern'] = 'totals';
            $structure['data_path'] = 'totals';
            $structure['columns_from'] = 'totals_keys';
            
            if ($debug) {
                \Log::info('Detected structure: totals_only', [
                    'totals_keys' => array_keys($firstItem['totals'])
                ]);
            }
            return $structure;
        }
        
        // Priority 4: Mixed (table + totals)
        if (isset($firstItem['table']) && isset($firstItem['totals'])) {
            $structure['type'] = 'mixed';
            $structure['pattern'] = 'table+totals';
            $structure['has_item_totals'] = true;
            
            if ($debug) {
                \Log::info('Detected structure: mixed (table+totals)');
            }
            return $structure;
        }
        
        // Priority 5: Generic nested (fallback for unknown structures)
        $structure['type'] = 'generic';
        $structure['pattern'] = 'generic_nested';
        $structure['data_path'] = 'root';
        $structure['columns_from'] = 'auto_detect';
        
        if ($debug) {
            \Log::info('Detected structure: generic (fallback)', [
                'first_item_keys' => array_keys($firstItem)
            ]);
        }
        
        return $structure;
    }

    /**
     * Format table.rows pattern - most common format
     * Each item has table.rows array with row objects
     */
    private function formatTableRows($items, $structure, $reportData)
    {
        $debug = config('app.debug');
        $allRows = [];
        $columnKeys = [];
        
        // Collect all rows from all items and discover all column keys
        foreach ($items as $item) {
            $deviceName = $item['device_name'] ?? $item['title'] ?? '';
            
            if (isset($item['table']['rows']) && is_array($item['table']['rows'])) {
                foreach ($item['table']['rows'] as $row) {
                    if (is_array($row)) {
                        // Add device context
                        $enrichedRow = ['device_name' => $deviceName];
                        
                        // Add all row data
                        foreach ($row as $key => $value) {
                            $enrichedRow[$key] = $value;
                            // Track all keys
                            if (!in_array($key, $columnKeys)) {
                                $columnKeys[] = $key;
                            }
                        }
                        
                        $allRows[] = $enrichedRow;
                    }
                }
            }
        }
        
        if ($debug) {
            \Log::info('formatTableRows extracted', [
                'total_rows' => count($allRows),
                'column_keys' => $columnKeys
            ]);
        }
        
        // Build columns - device name first, then all discovered keys
        $columns = [];
        
        // Device name column (pinned)
        if ($structure['has_device_context']) {
            $columns[] = [
                'headerName' => 'Device',
                'field' => 'device_name',
                'sortable' => true,
                'filter' => 'agTextColumnFilter',
                'resizable' => true,
                'pinned' => 'left',
                'minWidth' => 150
            ];
        }
        
        // Add columns for all keys found in rows
        foreach ($columnKeys as $key) {
            $headerName = $this->generateTitleFromKey($key);
            $columnType = $this->detectColumnTypeFromRows($allRows, $key);
            
            $columnDef = [
                'headerName' => $headerName,
                'field' => $this->sanitizeFieldName($key),
                'sortable' => true,
                'filter' => true,
                'resizable' => true,
                'minWidth' => 120
            ];
            
            // Add type-specific properties
            if ($columnType === 'number') {
                $columnDef['filter'] = 'agNumberColumnFilter';
                $columnDef['type'] = 'numericColumn';
                $columnDef['cellClass'] = 'ag-right-aligned-cell';
            } elseif ($columnType === 'date') {
                $columnDef['filter'] = 'agDateColumnFilter';
                $columnDef['type'] = 'dateColumn';
            } else {
                $columnDef['filter'] = 'agTextColumnFilter';
            }
            
            $columns[] = $columnDef;
        }
        
        // Format all rows
        $formattedRows = [];
        foreach ($allRows as $row) {
            $formattedRow = [];
            foreach ($row as $key => $value) {
                $formattedRow[$this->sanitizeFieldName($key)] = $this->formatCellValue($value);
            }
            $formattedRows[] = $formattedRow;
        }
        
        return [
            'columns' => $columns,
            'rows' => $formattedRows,
            'title' => $reportData['title'] ?? 'Report',
            'total' => count($formattedRows)
        ];
    }

    /**
     * Format totals-only pattern - one row per device
     * Each item has totals object with {key: {title, value}} structure
     */
    private function formatTotalsOnly($items, $structure, $reportData)
    {
        $debug = config('app.debug');
        $allTotalKeys = [];
        
        // Discover all possible total keys across all items
        foreach ($items as $item) {
            if (isset($item['totals']) && is_array($item['totals'])) {
                foreach (array_keys($item['totals']) as $key) {
                    if (!in_array($key, $allTotalKeys)) {
                        $allTotalKeys[] = $key;
                    }
                }
            }
        }
        
        // Define priority ordering for common fields
        $priorityMap = [
            'device_name' => 0,
            'start' => 1,
            'end' => 2,
            'distance' => 3,
            'duration' => 4,
            'drive_duration' => 5,
            'stop_duration' => 6,
            'speed_max' => 7,
            'speed_avg' => 8,
            'fuel_consumption' => 9,
            'engine_hours' => 10,
        ];
        
        // Sort keys by priority
        usort($allTotalKeys, function($a, $b) use ($priorityMap) {
            $priorityA = $priorityMap[$a] ?? 999;
            $priorityB = $priorityMap[$b] ?? 999;
            
            if ($priorityA !== $priorityB) {
                return $priorityA <=> $priorityB;
            }
            
            return strcmp($a, $b);
        });
        
        if ($debug) {
            \Log::info('formatTotalsOnly discovered keys', [
                'total_keys' => $allTotalKeys,
                'items_count' => count($items)
            ]);
        }
        
        // Build columns
        $columns = [];
        
        // Device name column (pinned)
        if ($structure['has_device_context']) {
            $columns[] = [
                'headerName' => 'Device',
                'field' => 'device_name',
                'sortable' => true,
                'filter' => 'agTextColumnFilter',
                'resizable' => true,
                'pinned' => 'left',
                'minWidth' => 150
            ];
        }
        
        // Add columns for each total field
        foreach ($allTotalKeys as $key) {
            // Get title from first item that has this key
            $title = null;
            foreach ($items as $item) {
                if (isset($item['totals'][$key]['title'])) {
                    $title = $item['totals'][$key]['title'];
                    break;
                }
            }
            
            if (!$title) {
                $title = $this->generateTitleFromKey($key);
            }
            
            $columnType = $this->detectColumnTypeFromTotals($items, $key);
            
            $columnDef = [
                'headerName' => $title,
                'field' => $this->sanitizeFieldName($key),
                'sortable' => true,
                'filter' => true,
                'resizable' => true,
                'minWidth' => 120
            ];
            
            // Add type-specific properties
            if ($columnType === 'number') {
                $columnDef['filter'] = 'agNumberColumnFilter';
                $columnDef['type'] = 'numericColumn';
                $columnDef['cellClass'] = 'ag-right-aligned-cell';
            } elseif ($columnType === 'date') {
                $columnDef['filter'] = 'agDateColumnFilter';
                $columnDef['type'] = 'dateColumn';
            } else {
                $columnDef['filter'] = 'agTextColumnFilter';
            }
            
            $columns[] = $columnDef;
        }
        
        // Build rows - one row per item (device)
        $rows = [];
        foreach ($items as $item) {
            $row = [];
            
            // Add device name
            if ($structure['has_device_context']) {
                $row['device_name'] = $item['device_name'] ?? $item['title'] ?? '';
            }
            
            // Add all total values
            foreach ($allTotalKeys as $key) {
                $value = '';
                if (isset($item['totals'][$key])) {
                    $total = $item['totals'][$key];
                    // Extract value from {title, value} structure
                    if (is_array($total) && isset($total['value'])) {
                        $value = $total['value'];
                    } else {
                        $value = $total;
                    }
                }
                $row[$this->sanitizeFieldName($key)] = $this->formatCellValue($value);
            }
            
            $rows[] = $row;
        }
        
        return [
            'columns' => $columns,
            'rows' => $rows,
            'title' => $reportData['title'] ?? 'Report',
            'total' => count($rows)
        ];
    }

    /**
     * Format table.head/body pattern - legacy structured table format
     * Each item has table.head array and table.body 2D array
     */
    private function formatTableStructured($items, $structure, $reportData)
    {
        $debug = config('app.debug');
        $headers = $structure['headers'] ?? [];
        $columns = [];
        $rows = [];
        
        // Add device name column first (if items have device context)
        if ($structure['has_device_context']) {
            $columns[] = [
                'headerName' => 'Device',
                'field' => 'device_name',
                'sortable' => true,
                'filter' => 'agTextColumnFilter',
                'resizable' => true,
                'pinned' => 'left',
                'minWidth' => 150
            ];
        }
        
        // Add table header columns
        foreach ($headers as $header) {
            $columnType = 'text'; // Default, could be enhanced with type detection
            
            $columnDef = [
                'headerName' => $header,
                'field' => $this->sanitizeFieldName($header),
                'sortable' => true,
                'filter' => 'agTextColumnFilter',
                'resizable' => true,
                'minWidth' => 100
            ];
            
            $columns[] = $columnDef;
        }
        
        // Extract rows from all items
        foreach ($items as $item) {
            $deviceName = $item['device_name'] ?? $item['title'] ?? '';
            
            if (isset($item['table']) && isset($item['table']['body'])) {
                foreach ($item['table']['body'] as $bodyRow) {
                    $row = [];
                    
                    // Add device name if available
                    if ($structure['has_device_context']) {
                        $row['device_name'] = $deviceName;
                    }
                    
                    // Add table cell data
                    foreach ($bodyRow as $index => $cell) {
                        $field = $this->sanitizeFieldName($headers[$index] ?? "col_$index");
                        $row[$field] = $this->formatCellValue($cell);
                    }
                    $rows[] = $row;
                }
            }
        }
        
        if ($debug) {
            \Log::info('formatTableStructured extracted', [
                'headers' => $headers,
                'total_rows' => count($rows)
            ]);
        }
        
        return [
            'columns' => $columns,
            'rows' => $rows,
            'title' => $reportData['title'] ?? 'Report',
            'total' => count($rows)
        ];
    }

    /**
     * Detect column type from row data
     */
    private function detectColumnTypeFromRows($rows, $key)
    {
        $samples = [];
        $sampleCount = min(10, count($rows));
        
        foreach (array_slice($rows, 0, $sampleCount) as $row) {
            if (isset($row[$key]) && $row[$key] !== '' && $row[$key] !== null) {
                $samples[] = $row[$key];
                if (count($samples) >= 5) break;
            }
        }
        
        return $this->classifyDataType($samples);
    }

    /**
     * Detect column type from totals data
     */
    private function detectColumnTypeFromTotals($items, $key)
    {
        $samples = [];
        foreach (array_slice($items, 0, 10) as $item) {
            if (isset($item['totals'][$key])) {
                $total = $item['totals'][$key];
                $value = is_array($total) && isset($total['value']) ? $total['value'] : $total;
                if ($value !== '' && $value !== null) {
                    $samples[] = $value;
                    if (count($samples) >= 5) break;
                }
            }
        }
        
        return $this->classifyDataType($samples);
    }

    /**
     * Classify data type from samples
     */
    private function classifyDataType($samples)
    {
        if (empty($samples)) {
            return 'text';
        }
        
        $numericCount = 0;
        $dateCount = 0;
        
        foreach ($samples as $sample) {
            // Check if numeric
            $cleanedSample = str_replace(',', '', $sample);
            if (is_numeric($cleanedSample)) {
                $numericCount++;
            }
            
            // Check if date string
            if (is_string($sample) && preg_match('/^\d{4}-\d{2}-\d{2}/', $sample)) {
                $dateCount++;
            }
        }
        
        $totalSamples = count($samples);
        
        if ($dateCount / $totalSamples >= 0.8) {
            return 'date';
        }
        
        if ($numericCount / $totalSamples >= 0.8) {
            return 'number';
        }
        
        return 'text';
    }

    public function formatReportDataForGrid($reportData, $report)
    {
        $debug = config('app.debug');
        
        // Log raw report structure for debugging
        if ($debug) {
            \Log::info('Report grid transformation started', [
                'report_type' => $report->typeID(),
                'report_title' => $reportData['title'] ?? 'Unknown',
                'items_count' => isset($reportData['items']) ? count($reportData['items']) : 0,
                'has_totals' => isset($reportData['totals']),
                'has_meta' => isset($reportData['meta'])
            ]);
        }
        
        // Check if reportData has items
        if (!isset($reportData['items']) || empty($reportData['items'])) {
            if ($debug) {
                \Log::warning('Report has no items', ['report_data_keys' => array_keys($reportData)]);
            }
            return [
                'columns' => [],
                'rows' => [],
                'title' => $reportData['title'] ?? 'Report',
                'message' => 'No data available'
            ];
        }
        
        $items = $reportData['items'];
        
        // Detect report structure
        $structure = $this->detectReportStructure($reportData, $report);
        
        if ($debug) {
            \Log::info('Using structure type: ' . $structure['type'], [
                'pattern' => $structure['pattern']
            ]);
        }
        
        // Dispatch to appropriate formatter based on detected structure
        switch ($structure['type']) {
            case 'table_rows':
                // Reports with table.rows[] format (Type 3, 4, 5, etc.)
                return $this->formatTableRows($items, $structure, $reportData);
                
            case 'totals_only':
                // Reports with totals only format (Type 1, 16, 42, etc.)
                return $this->formatTotalsOnly($items, $structure, $reportData);
                
            case 'table_structured':
                // Reports with table.head/body format (legacy structure)
                return $this->formatTableStructured($items, $structure, $reportData);
                
            case 'mixed':
            case 'generic':
            default:
                // Fallback to generic flattening for complex/unknown structures
                if ($debug) {
                    \Log::info('Using generic flattening for structure type: ' . $structure['type']);
                }
                $columns = $this->extractAllColumns($items);
                $rows = $this->extractAllRows($items, $columns);
                break;
        }
        
        if ($debug) {
            \Log::info('Report grid transformation completed', [
                'columns_count' => count($columns),
                'rows_count' => count($rows),
                'column_names' => array_map(function($col) { return $col['headerName']; }, $columns)
            ]);
        }
        
        // Fallback: If no columns were extracted, try alternative methods
        if (empty($columns) && !empty($items)) {
            if ($debug) {
                \Log::warning('No columns extracted, attempting fallback', [
                    'first_item_structure' => json_encode($firstItem, JSON_PRETTY_PRINT)
                ]);
            }
            
            // Last resort: extract all keys from first item
            $columns = [];
            $sampleKeys = $this->extractAllKeysFromItem($firstItem);
            foreach ($sampleKeys as $key) {
                $columns[] = [
                    'headerName' => ucwords(str_replace('_', ' ', $key)),
                    'field' => $this->sanitizeFieldName($key),
                    'sortable' => true,
                    'filter' => true,
                    'resizable' => true,
                    'minWidth' => 120
                ];
            }
            
            // Extract rows using simple key extraction
            $rows = [];
            foreach ($items as $item) {
                $row = [];
                foreach ($sampleKeys as $key) {
                    $row[$this->sanitizeFieldName($key)] = $this->formatCellValue($item[$key] ?? '');
                }
                $rows[] = $row;
            }
        }
        
        return [
            'columns' => $columns,
            'rows' => $rows,
            'title' => $reportData['title'] ?? 'Report',
            'total' => count($rows)
        ];
    }
    
    /**
     * Extract all keys from an item (including nested keys)
     * 
     * @param mixed $item The item to extract keys from
     * @param string $prefix Prefix for nested keys
     * @return array Array of all keys
     */
    private function extractAllKeysFromItem($item, $prefix = '')
    {
        $keys = [];
        
        if (is_array($item)) {
            foreach ($item as $key => $value) {
                $fullKey = $prefix ? $prefix . '.' . $key : $key;
                
                if (is_array($value) && !empty($value)) {
                    // Check if it's an associative array
                    $isAssoc = array_keys($value) !== range(0, count($value) - 1);
                    if ($isAssoc) {
                        // Recursively extract nested keys
                        $nestedKeys = $this->extractAllKeysFromItem($value, $fullKey);
                        $keys = array_merge($keys, $nestedKeys);
                    } else {
                        $keys[] = $fullKey;
                    }
                } else {
                    $keys[] = $fullKey;
                }
            }
        }
        
        return $keys;
    }

    private function sanitizeFieldName($name)
    {
        // Convert to lowercase and replace spaces/special chars with underscores
        $field = strtolower(trim($name));
        $field = preg_replace('/[^a-z0-9_]/', '_', $field);
        $field = preg_replace('/_+/', '_', $field); // Remove multiple underscores
        return trim($field, '_');
    }

    private function formatCellValue($value)
    {
        // Handle null
        if ($value === null) {
            return '';
        }
        
        // Handle boolean values
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        
        // Handle numeric values
        if (is_numeric($value) && !is_string($value)) {
            // Check if it's a timestamp (Unix timestamp between 1970 and 2100)
            if (is_int($value) && $value > 946684800 && $value < 4102444800) {
                // Likely a timestamp - format as date
                try {
                    return date('Y-m-d H:i:s', $value);
                } catch (\Exception $e) {
                    // If formatting fails, return as number
                    return number_format($value, 0, '.', ',');
                }
            }
            
            // Regular number - add thousand separators for large numbers
            if (abs($value) >= 1000) {
                // Check if it's a decimal
                if (is_float($value) || (is_string($value) && strpos($value, '.') !== false)) {
                    return number_format((float)$value, 2, '.', ',');
                } else {
                    return number_format($value, 0, '.', ',');
                }
            }
            
            return $value;
        }
        
        // Handle string values
        if (is_string($value)) {
            // Check if it's a date string (ISO 8601 format)
            if (preg_match('/^\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}:\d{2}/', $value)) {
                try {
                    $date = new \DateTime($value);
                    return $date->format('Y-m-d H:i:s');
                } catch (\Exception $e) {
                    // Not a valid date, continue processing
                }
            }
            
            // Check if it's a URL
            if (preg_match('/^https?:\/\//', $value)) {
                // Return as-is (AG Grid will display it as text, user can click and copy)
                return $value;
            }
            
            // Strip HTML tags from strings
            $value = strip_tags($value);
            // Clean up HTML entities
            $value = html_entity_decode($value, ENT_QUOTES, 'UTF-8');
            
            // Trim excessive whitespace
            $value = trim(preg_replace('/\s+/', ' ', $value));
            
            return $value;
        }
        
        // Handle arrays
        if (is_array($value)) {
            // If it's a value structure with 'value' key, extract it
            if (isset($value['value'])) {
                $extractedValue = $value['value'];
                
                // If extracted value is still an array, format it
                if (is_array($extractedValue)) {
                    // Check if it's an indexed array of simple values
                    $isIndexed = array_keys($extractedValue) === range(0, count($extractedValue) - 1);
                    
                    if ($isIndexed && count($extractedValue) <= 10) {
                        // Format as comma-separated if small array
                        return implode(', ', array_map([$this, 'formatCellValue'], $extractedValue));
                    } elseif (isset($extractedValue['title']) && isset($extractedValue['value'])) {
                        // Nested value structure
                        return $this->formatCellValue($extractedValue['value']);
                    } else {
                        // Complex array - format as JSON but limit length
                        $json = json_encode($extractedValue, JSON_UNESCAPED_UNICODE);
                        return mb_strlen($json) > 200 ? mb_substr($json, 0, 200) . '...' : $json;
                    }
                }
                
                return $this->formatCellValue($extractedValue);
            }
            
            // Check if it's an indexed array of simple values
            $isIndexed = array_keys($value) === range(0, count($value) - 1);
            
            if ($isIndexed && count($value) <= 10) {
                // Format as comma-separated if small array
                return implode(', ', array_map([$this, 'formatCellValue'], $value));
            } else {
                // Complex array - format as JSON but limit length
                $json = json_encode($value, JSON_UNESCAPED_UNICODE);
                return mb_strlen($json) > 200 ? mb_substr($json, 0, 200) . '...' : $json;
            }
        }
        
        // Handle objects
        if (is_object($value)) {
            // Convert to array and recurse
            return $this->formatCellValue((array) $value);
        }
        
        return $value;
    }

    public function doDestroy($id)
    {
        $item = ReportRepo::find($id);

        $this->checkException('reports', 'remove', $item);

        return compact('item');
    }

    public function destroy()
    {
        $id = array_key_exists('report_id', $this->data) ? $this->data['report_id'] : $this->data['id'];

        $item = ReportRepo::find($id);

        $this->checkException('reports', 'remove', $item);

        ReportRepo::delete($id);

        return ['status' => 1];
    }

    public function validate( & $data)
    {
        $validator = Validator::make($data, [
            'type' => 'required|' . Rule::in(array_keys(ReportManager::$types)),
        ]);

        if ($validator->fails())
            throw new ValidationException($validator->errors());

        # Regenerate string
        $data['send_to_email'] = semicol_explode($data['send_to_email'] ?? '');

        $type = $this->reportManager->getType($data['type']);

        if (!$type->isDeviceless()) {
            if ($this->api) {
                if (!count($data['devices'] ?? [])) {
                    throw new ValidationException(['devices' => $validator->makeReplacements(
                        trans('validation.required'),
                        'devices',
                        'required',
                        []
                    )]);
                }
            } else {
                if ($report = ReportRepo::find($data['id'] ?? null)) {
                    $this->userDevicesLoader->setQueryStored($report->devices());
                }

                if (!$this->userDevicesLoader->getQuerySelected()->count()) {
                    throw new ValidationException(['selected_devices' => $validator->makeReplacements(
                        trans('validation.required'),
                        'selected_devices',
                        'required',
                        []
                    )]);
                }
            }
        }

        $type->validateInput($data);
    }
}