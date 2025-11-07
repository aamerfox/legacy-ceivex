<?php namespace Tobuli\Validation;

use Illuminate\Validation\Factory as IlluminateValidator;
use Illuminate\Validation\Rule;
use Tobuli\Entities\Branch;

class UserDriverFormValidator extends Validator {

    /**
     * @var array Validation rules for the test form, they can contain in-built Laravel rules or our custom rules
     */
    public $rules = [
        'create' => [
            'name' => 'required',
            'email' => 'email',
            'devices' => 'array',
            'devices.*' => 'integer|gt:0',
            'company_id' => 'nullable|exists:companies,id',
            'branch_id' => 'nullable|exists:branches,id',
            'employee_number' => 'nullable|string|max:255',
            'start_shift' => 'nullable|date_format:H:i',
            'end_shift' => 'nullable|date_format:H:i',
        ],

        'update' => [
            'name' => 'required',
            'email' => 'email',
            'devices' => 'array',
            'devices.*' => 'integer|gt:0',
            'company_id' => 'nullable|exists:companies,id',
            'branch_id' => 'nullable|exists:branches,id',
            'employee_number' => 'nullable|string|max:255',
            'start_shift' => 'nullable|date_format:H:i',
            'end_shift' => 'nullable|date_format:H:i',
        ],
        'silentUpdate' => [],
    ];

    function __construct( IlluminateValidator $validator ) {
        parent::__construct( $validator );

        $user_id = auth()->user()->id ?? null;

        $this->rules['create']['rfid'] = "unique:user_drivers,rfid,NULL,id,user_id,{$user_id}";
        $this->rules['update']['rfid'] = "unique:user_drivers,rfid,%s,id,user_id,{$user_id}";
        $this->rules['silentUpdate']['rfid'] = "unique:user_drivers,rfid,%s,id,user_id,{$user_id}";
    }

    public function validate(string $name, array $data, $id = null): void
    {
        parent::validate($name, $data, $id);

        // Validate that branch belongs to company if both are provided
        if (isset($data['branch_id']) && !empty($data['branch_id']) && isset($data['company_id']) && !empty($data['company_id'])) {
            $branch = Branch::find($data['branch_id']);
            if ($branch && $branch->company_id != $data['company_id']) {
                throw new \Tobuli\Exceptions\ValidationException(
                    new \Illuminate\Support\MessageBag(['branch_id' => trans('validation.branch_must_belong_to_selected_company', [], 'en') ?: 'Branch must belong to the selected company'])
                );
            }
        }
    }
}
