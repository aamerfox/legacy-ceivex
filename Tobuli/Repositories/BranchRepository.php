<?php

namespace Tobuli\Repositories;

use Tobuli\Entities\Branch;

class BranchRepository extends Repository
{
    protected $entity = Branch::class;

    public function getByCompany($companyId)
    {
        return $this->entity::where('company_id', $companyId)
            ->orderBy('name', 'asc')
            ->get();
    }

    public function createForCompany($companyId, $data)
    {
        $data['company_id'] = $companyId;
        return $this->entity::create($data);
    }
}
