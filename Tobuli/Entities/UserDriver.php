<?php namespace Tobuli\Entities;

use Illuminate\Database\Eloquent\Builder;
use Tobuli\Traits\Searchable;

class UserDriver extends AbstractEntity {

    use Searchable;

	protected $table = 'user_drivers';

    protected $fillable = array(
        'user_id',
        'device_id',
        'name',
        'rfid',
        'phone',
        'email',
        'description',
        'company_id',
        'branch_id',
        'employee_number',
        'start_shift',
        'end_shift'
    );

    protected $searchable = [
        'name',
        'rfid',
        'phone',
        'email',
        'employee_number',
    ];

    public function user() {
        return $this->belongsTo('Tobuli\Entities\User', 'user_id', 'id');
    }

    public function device() {
        return $this->hasOne('Tobuli\Entities\Device', 'id', 'device_id');
    }

    public function devices() {
        return $this->belongsToMany('Tobuli\Entities\Device', 'user_driver_devices', 'driver_id', 'device_id');
    }

    public function company() {
        return $this->belongsTo('Tobuli\Entities\Company', 'company_id', 'id');
    }

    public function branch() {
        return $this->belongsTo('Tobuli\Entities\Branch', 'branch_id', 'id');
    }

    public function getNameWithRfidAttribute()
    {
        return $this->name . (empty($this->rfid) ? "" : " ({$this->rfid})");
    }

    public function setDeviceIdAttribute($value)
    {
        $this->attributes['device_id'] = empty($value) ? null : $value;
    }

    public function changeDevice($device, $rfid = null, $time = null, $withoutAlerts = false)
    {
        if (is_null($time))
            $time = date('Y-m-d H:i:s');

        $currentDevice = $this->device;

        if ($currentDevice && $this->device->id != $device->id) {
            $currentDevice->changeDriver(null, null, $time, $withoutAlerts);
        }

        if ($device) {
            $device->changeDriver($this, $rfid, $time, $withoutAlerts);
        }

        $this->device_id = $device->id ?? null;
        $this->save();
    }

    public function scopeUserOwned(Builder $query, User $user): Builder
    {
        return $query->where(['user_id' => $user->id]);
    }

    public function scopeUserAccessible(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user) {
            $query->userOwned($user);
        });
    }
}
