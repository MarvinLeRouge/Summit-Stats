<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;

class ActivityPolicy
{
    /**
     * Only owners upload activities, viewers are read-only.
     */
    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    /**
     * Editing and recalculating are reserved to the owner who uploaded the activity.
     */
    public function update(User $user, Activity $activity): bool
    {
        return $user->isOwner() && $activity->user()->is($user);
    }

    /**
     * Deleting is reserved to the owner who uploaded the activity.
     */
    public function delete(User $user, Activity $activity): bool
    {
        return $this->update($user, $activity);
    }

    /**
     * Choosing who may read an activity is reserved to the owner who uploaded it.
     */
    public function share(User $user, Activity $activity): bool
    {
        return $this->update($user, $activity);
    }
}
