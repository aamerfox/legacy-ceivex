<?php namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use CustomFacades\ModalHelpers\UserDriverModalHelper;
use Tobuli\Entities\Report;
use Tobuli\Entities\UserDriver;
use Tobuli\Services\EntityLoader\UserDevicesGroupLoader;
use Tobuli\Importers\Driver\DriverImportManager;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Tobuli\Exceptions\ValidationException;

class UserDriversController extends Controller
{
    public function index() {
        $data = UserDriverModalHelper::get();

        if ($this->api)
            return ['items' => $data];

        return view('front::UserDrivers.index')->with($data);
    }

    public function table() {
        $data = UserDriverModalHelper::get();

        return view('front::UserDrivers.table')->with($data);
    }

    public function activityLog($id, $table = null)
    {
        $data = UserDriverModalHelper::activityLog($id);

        $table = $table ? 'Table' : '';

        return view('front::UserDrivers.activityLog' . $table)->with($data);
    }

    public function create()
    {
        $data = UserDriverModalHelper::createData();

        return !$this->api ? view('front::UserDrivers.create')->with($data) : $data;
    }

    public function store()
    {
        return UserDriverModalHelper::create();
    }

    public function edit()
    {
        $data = UserDriverModalHelper::editData();

        return is_array($data) && !$this->api ? view('front::UserDrivers.edit')->with($data) : $data;
    }

    public function update()
    {
        return UserDriverModalHelper::edit();
    }

    public function doDestroy($id)
    {
        $data = UserDriverModalHelper::doDestroy($id);

        return is_array($data) ? view('front::UserDrivers.destroy')->with($data) : $data;
    }

    public function destroy()
    {
        return UserDriverModalHelper::destroy();
    }

    public function doUpdate( $id ) {
        return UserDriverModalHelper::editField($id);
    }

    public function devices($id = null)
    {
        $userDevicesLoader = new UserDevicesGroupLoader($this->user);
        $userDevicesLoader->setRequestKey('devices');

        if ($id && $driver = UserDriver::find($id)) {
            $this->checkException('drivers', 'update', $driver);

            $userDevicesLoader->setOrderStored(true);
            $userDevicesLoader->setQueryStored($driver->devices());
        }

        return response()->json($userDevicesLoader->get());
    }

    public function import()
    {
        $this->checkException('drivers', 'create');

        return view('front::UserDrivers.import');
    }

    public function importSet(DriverImportManager $importManager)
    {
        $this->checkException('drivers', 'store');

        $validator = Validator::make(request()->all(), [
            'file' => 'required|file',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator->errors());
        }

        $importManager->import(request()->file('file'));

        return Response::json([
            'status' => 1,
            'message' => trans('front.successfully_imported')
        ]);
    }
}
