<?php

namespace App\Policies;

use Illuminate\Database\Eloquent\Model;
use Tobuli\Entities\Branch;
use Tobuli\Entities\User;

class BranchPolicy extends Policy
{
    public function view(User $user, Model $entity = null)
    {
        return true;
    }

    /**
     * @param  User  $user
     * @param  Branch  $entity
     * @return bool
     * @throws \Exception
     */
    protected function ownership(User $user, Model $entity)
    {
        if ($user->isSupervisor()) {
            return true;
        }

        if (!$entity->company || !$entity->company->owner) {
            return false;
        }

        return $entity->company->owner->id === $user->id || $entity->company->owner->manager_id === $user->id;
    }
}
