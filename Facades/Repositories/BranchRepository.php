<?php

namespace Facades\Repositories;

use Illuminate\Support\Facades\Facade;

class BranchRepository extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'Tobuli\Repositories\BranchRepository';
    }
}
