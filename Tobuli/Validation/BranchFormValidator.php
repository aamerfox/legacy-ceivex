<?php namespace Tobuli\Validation;

use Illuminate\Validation\Factory as IlluminateValidator;

class BranchFormValidator extends Validator
{
    /**
     * @var array Validation rules for the branch form
     */
    public $rules = [
        'create' => [
            'name'       => 'required|string|between:1,255',
            'company_id' => 'required|exists:companies,id',
            'address'    => 'nullable|string|max:1000',
            'comment'    => 'nullable|string|max:1000',
            'user_id'    => 'nullable|exists:users,id',
            'device_groups' => 'nullable|array',
            'device_groups.*' => 'exists:device_groups,id',
        ],
        'update' => [
            'name'       => 'sometimes|required|string|between:1,255',
            'company_id' => 'sometimes|required|exists:companies,id',
            'address'    => 'nullable|string|max:1000',
            'comment'    => 'nullable|string|max:1000',
            'user_id'    => 'nullable|exists:users,id',
            'device_groups' => 'nullable|array',
            'device_groups.*' => 'exists:device_groups,id',
        ],
    ];

    public function __construct(IlluminateValidator $validator)
    {
        parent::__construct($validator);
    }
}
