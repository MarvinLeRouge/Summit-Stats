<?php

use App\Models\User;

it('does not mass-assign the role', function () {
    $user = new User(['name' => 'Ada', 'email' => 'ada@example.com', 'role' => 'owner']);

    expect($user->role)->toBeNull();
});
