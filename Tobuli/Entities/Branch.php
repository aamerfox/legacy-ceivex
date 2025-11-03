<?php

namespace Tobuli\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tobuli\Traits\Filterable;
use Tobuli\Traits\Searchable;

class Branch extends AbstractEntity
{
    use Searchable;
    use Filterable;

    protected $fillable = [
        'name',
        'address',
        'comment',
        'company_id',
        'user_id'
    ];

    protected $searchable = [
        'name',
        'address'
    ];

    protected $filterables = [
        'id',
        'name',
        'company_id',
        'user_id',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function deviceGroups(): HasMany
    {
        return $this->hasMany(DeviceGroup::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUserAccessible(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isSupervisor()) {
            return $query;
        }

        if ($user->isManager()) {
            return $query->whereHas('company', function ($q) use ($user) {
                $q->whereManagerOwn('user_id', $user);
            });
        }

        return $query->where('user_id', $user->id);
    }
}
