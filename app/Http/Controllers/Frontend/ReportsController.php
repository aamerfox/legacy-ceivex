<?php namespace App\Http\Controllers\Frontend;

set_time_limit(0);

use App\Http\Controllers\Controller;
use CustomFacades\ModalHelpers\ReportModalHelper;
use CustomFacades\ModalHelpers\ReportLogModalHelper;
use Tobuli\Entities\Report;
use Tobuli\Exceptions\ValidationException;
use Tobuli\Reports\ReportManager;
use Tobuli\Services\EntityLoader\UserDevicesGroupLoader;

class ReportsController extends Controller
{

    public function index()
    {
        $data = ReportModalHelper::get();

        return !$this->api ? view('front::Reports.index')->with($data) : ['status' => 1, 'items' => $data];
    }

    public function create()
    {
        $data = ReportModalHelper::createData();
		
		if ( !$this->api && is_array($data) )
		{
			$data['logs'] = ReportLogModalHelper::get();
            $data['showFtp'] = config('addon.report_send_to_ftp');
		}

        return is_array($data) && !$this->api ? view('front::Reports.create')->with($data) : $data;
    }

    public function store()
    {
        return ReportModalHelper::create();
    }

    public function update()
    {
        $data = ReportModalHelper::generate();

        return isset($this->data['generate']) ? $data : response()->json($data);
    }

    public function showReportData()
    {
        try {
            $html = ReportModalHelper::generateForDisplay();
            return response()->json([
                'status' => 1,
                'html' => $html
            ]);
        } catch (ValidationException $e) {
            // Handle validation errors
            $errors = $e->getErrors();
            $messages = [];
            
            if ($errors) {
                if (method_exists($errors, 'all')) {
                    $messages = $errors->all();
                } elseif (method_exists($errors, 'toArray')) {
                    $errorArray = $errors->toArray();
                    foreach ($errorArray as $field => $fieldErrors) {
                        if (is_array($fieldErrors)) {
                            $messages = array_merge($messages, $fieldErrors);
                        } else {
                            $messages[] = $fieldErrors;
                        }
                    }
                } elseif (is_array($errors)) {
                    foreach ($errors as $field => $fieldErrors) {
                        if (is_array($fieldErrors)) {
                            $messages = array_merge($messages, $fieldErrors);
                        } else {
                            $messages[] = $fieldErrors;
                        }
                    }
                } elseif (is_string($errors)) {
                    $messages = [$errors];
                }
            }
            
            $message = !empty($messages) ? implode(', ', $messages) : 'Validation failed. Please check the form data.';
            
            \Log::warning('Report validation error: ' . $message);
            
            // Convert errors to array for JSON response
            $errorsArray = null;
            if ($errors) {
                if (method_exists($errors, 'toArray')) {
                    $errorsArray = $errors->toArray();
                } elseif (is_array($errors)) {
                    $errorsArray = $errors;
                } elseif (is_object($errors)) {
                    $errorsArray = (array) $errors;
                }
            }
            
            return response()->json([
                'status' => 0,
                'message' => $message,
                'errors' => $errorsArray
            ], 400);
        } catch (\Exception $e) {
            \Log::error('Report show data error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            $message = $e->getMessage();
            if (empty($message)) {
                $message = 'An error occurred while generating the report. Please check the form data and try again.';
            }
            
            return response()->json([
                'status' => 0,
                'message' => $message,
                'error' => config('app.debug') ? [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString()
                ] : null
            ], 400);
        }
    }

    public function doDestroy($id)
    {
        $data = ReportModalHelper::doDestroy($id);

        return is_array($data) ? view('front::Reports.destroy')->with($data) : $data;
    }

    public function destroy()
    {
        return ReportModalHelper::destroy();
    }
	
	public function logs()
    {
		$data = [];
		$data['logs'] = ReportLogModalHelper::get();
        $data['showFtp'] = config('addon.report_send_to_ftp');

        return view('front::Reports.logs')->with($data);
    }
	
	public function logDownload($id)
    {
		$data = ReportLogModalHelper::download($id);
	   
		return response()->make( $data['data'], 200, $data['headers']);
    }
	
	public function logDestroy()
    {
		$data = ReportLogModalHelper::destroy();

		return request()->ajax() ? response()->json( $data ) : null;
    }

    public function getTypes(ReportManager $reportManager)
    {
        $data = array_values(
            $reportManager->setUser($this->user)
                ->getUserEnabledArrayList($this->user)
        );

//        return $data;
        return !$this->api ? $data : ['status' => 1, 'items' => $data];
    }

    public function getType($type, ReportManager $reportManager)
    {
        $data = $reportManager
            ->setUser($this->user)
            ->getType($type)
            ->getType();

        return !$this->api ? $data : ['status' => 1, 'item' => $data];
    }

    public function devices($id = null)
    {
        $userDevicesLoader = new UserDevicesGroupLoader($this->user);
        $userDevicesLoader->setRequestKey('devices');

        if ($id && $report = Report::find($id)) {
            $this->checkException('reports', 'update', $report);

            $userDevicesLoader->setOrderStored(true);
            $userDevicesLoader->setQueryStored($report->devices());
        }

        return response()->json($userDevicesLoader->get());
    }

    /**
     * Get trips details for a specific device (AJAX endpoint)
     */
    public function getDeviceTrips(ReportManager $reportManager)
    {
        // Log entry point for debugging
        \Log::info('getDeviceTrips endpoint called', [
            'request_data' => request()->all(),
            'user_id' => isset($this->user) && is_object($this->user) ? ($this->user->id ?? 'no_id') : 'no_user',
        ]);

        $deviceId = null;
        $dateFrom = null;
        $dateTo = null;
        
        try {
            // Validate user is authenticated
            if (!$this->user) {
                return response()->json([
                    'status' => 0,
                    'message' => 'User authentication required',
                    'trips' => []
                ], 401);
            }

            $deviceId = request()->get('device_id');
            $dateFrom = request()->get('date_from');
            $dateTo = request()->get('date_to');
            $reportId = request()->get('report_id');

            if (!$deviceId) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Device ID is required',
                    'trips' => []
                ], 400);
            }

            // Validate device ID is numeric
            if (!is_numeric($deviceId)) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Invalid device ID format',
                    'trips' => []
                ], 400);
            }

            // Get report instance with error handling
            try {
                // Ensure user is set before passing to ReportManager
                if (!isset($this->user) || !is_object($this->user)) {
                    return response()->json([
                        'status' => 0,
                        'message' => 'User session expired or invalid',
                        'trips' => []
                    ], 401);
                }

                // Set user on ReportManager first
                try {
                    $reportManager->setUser($this->user);
                } catch (\Exception $e) {
                    \Log::error('Error setting user on ReportManager: ' . $e->getMessage());
                    throw $e;
                }
                
                // Get report type
                $report = $reportManager->getType(101); // Trip Summary Report type ID
                
                // Verify report instance
                if (!$report) {
                    throw new \Exception('Report instance is null');
                }
                
                // Ensure user is set on report instance (ReportManager should do this, but verify)
                if (method_exists($report, 'setUser')) {
                    try {
                        $report->setUser($this->user);
                    } catch (\Exception $e) {
                        \Log::warning('Error setting user on report instance: ' . $e->getMessage());
                        // Continue - ReportManager should have already set it
                    }
                }
            } catch (\Exception $e) {
                $userId = null;
                try {
                    $userId = isset($this->user) && is_object($this->user) && property_exists($this->user, 'id') ? $this->user->id : null;
                } catch (\Exception $userException) {
                    // Ignore
                }

                \Log::error('Error getting report instance in getDeviceTrips: ' . $e->getMessage(), [
                    'user_id' => $userId,
                    'device_id' => $deviceId,
                    'trace' => $e->getTraceAsString(),
                ]);
                
                return response()->json([
                    'status' => 0,
                    'message' => 'Error initializing report: ' . (config('app.debug') ? $e->getMessage() : 'Failed to initialize report'),
                    'trips' => []
                ], 500);
            }

            // Validate report instance
            if (!$report) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Report instance not available',
                    'trips' => []
                ], 500);
            }

            // Get date range from request or saved report
            try {
                if ($reportId && is_numeric($reportId)) {
                    $savedReport = Report::find($reportId);
                    if ($savedReport) {
                        // Use saved report date range
                        $dateFrom = $savedReport->date_from;
                        $dateTo = $savedReport->date_to;
                    }
                }
                
                // If still not provided, try to get from report's current date range
                if (!$dateFrom || !$dateTo) {
                    try {
                        $dateFrom = $report->getDateFrom();
                        $dateTo = $report->getDateTo();
                    } catch (\Exception $e) {
                        \Log::warning('Error getting date range from report: ' . $e->getMessage(), [
                            'device_id' => $deviceId,
                        ]);
                        // Continue with null dates - getDeviceTrips will handle it
                    }
                }
            } catch (\Exception $e) {
                \Log::warning('Error processing date range in getDeviceTrips: ' . $e->getMessage(), [
                    'device_id' => $deviceId,
                    'report_id' => $reportId ?? null,
                ]);
                // Continue - getDeviceTrips will handle missing dates
            }

            // Get trips for device (dates will be normalized inside getDeviceTrips)
            try {
                \Log::info('Calling report->getDeviceTrips', [
                    'device_id' => $deviceId,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'report_class' => get_class($report),
                ]);
                
                $result = $report->getDeviceTrips($deviceId, $dateFrom, $dateTo);
                
                \Log::info('report->getDeviceTrips completed', [
                    'device_id' => $deviceId,
                    'result_status' => isset($result['status']) ? $result['status'] : 'no_status',
                    'trips_count' => isset($result['trips']) && is_array($result['trips']) ? count($result['trips']) : 0,
                ]);
            } catch (\Exception $e) {
                \Log::error('Error calling getDeviceTrips on report: ' . $e->getMessage(), [
                    'device_id' => $deviceId,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'exception_class' => get_class($e),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString(),
                ]);
                
                return response()->json([
                    'status' => 0,
                    'message' => 'Error loading trips: ' . (config('app.debug') ? $e->getMessage() : 'Failed to load trip data'),
                    'trips' => []
                ], 500);
            }

            // Ensure result is an array
            if (!is_array($result)) {
                \Log::error('Invalid response format from getDeviceTrips', [
                    'device_id' => $deviceId,
                    'result_type' => gettype($result),
                ]);
                
                return response()->json([
                    'status' => 0,
                    'message' => 'Invalid response format from server',
                    'trips' => []
                ], 500);
            }

            // Ensure result has required structure
            if (!isset($result['status']) || !isset($result['trips'])) {
                \Log::warning('Response missing required fields', [
                    'device_id' => $deviceId,
                    'result_keys' => array_keys($result),
                ]);
                
                // Normalize response structure
                $result = [
                    'status' => isset($result['status']) ? $result['status'] : 1,
                    'message' => isset($result['message']) ? $result['message'] : 'Success',
                    'trips' => isset($result['trips']) ? $result['trips'] : [],
                ];
            }

            return response()->json($result);
        } catch (\Throwable $e) {
            // Safely get user ID
            $userId = null;
            try {
                if (isset($this->user) && is_object($this->user)) {
                    if (property_exists($this->user, 'id')) {
                        $userId = $this->user->id;
                    } elseif (method_exists($this->user, 'getId')) {
                        $userId = $this->user->getId();
                    }
                }
            } catch (\Throwable $userException) {
                // Ignore errors accessing user - log but don't fail
                \Log::warning('Error accessing user ID in error handler: ' . $userException->getMessage());
            }

            \Log::error('Get device trips error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'device_id' => $deviceId ?? null,
                'date_from' => $dateFrom ?? null,
                'date_to' => $dateTo ?? null,
                'user_id' => $userId,
            ]);

            // Always return JSON, even on error
            try {
                return response()->json([
                    'status' => 0,
                    'message' => 'Error loading trips: ' . (config('app.debug') ? $e->getMessage() : 'An error occurred while loading trips'),
                    'trips' => []
                ], 500);
            } catch (\Exception $jsonException) {
                // If even JSON response fails, return minimal response
                \Log::error('Failed to return JSON response: ' . $jsonException->getMessage());
                return response('{"status":0,"message":"Internal server error","trips":[]}', 500)
                    ->header('Content-Type', 'application/json');
            }
        }
    }

    /**
     * Get trip history data for a specific trip (AJAX endpoint)
     */
    public function getTripHistory(ReportManager $reportManager)
    {
        try {
            $deviceId = request()->get('device_id');
            $startTime = request()->get('start_time');
            $endTime = request()->get('end_time');

            if (!$deviceId) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Device ID is required',
                    'positions' => [],
                    'trip_metadata' => null
                ], 400);
            }

            if (!$startTime || !$endTime) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Start time and end time are required',
                    'positions' => [],
                    'trip_metadata' => null
                ], 400);
            }

            // Get report instance
            $report = $reportManager
                ->setUser($this->user)
                ->getType(101); // Trip Summary Report type ID

            // Get trip history data
            $result = $report->getTripHistoryData($deviceId, $startTime, $endTime);

            return response()->json($result);
        } catch (\Exception $e) {
            \Log::error('Get trip history error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'device_id' => $deviceId ?? null,
                'start_time' => $startTime ?? null,
                'end_time' => $endTime ?? null,
            ]);

            return response()->json([
                'status' => 0,
                'message' => $e->getMessage(),
                'positions' => [],
                'trip_metadata' => null
            ], 500);
        }
    }
}