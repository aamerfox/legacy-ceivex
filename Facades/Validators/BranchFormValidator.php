<?php

namespace CustomFacades\Validators;

use Illuminate\Support\Facades\Facade;

class BranchFormValidator extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \Tobuli\Validation\BranchFormValidator::class;
    }
}
