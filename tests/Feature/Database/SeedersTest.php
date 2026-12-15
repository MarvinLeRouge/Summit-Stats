<?php

use App\Models\User;
use Database\Seeders\UserSeeder;

// Used only when the test environment does not define them (variables already set take precedence)
beforeEach(function () {
    putenv('APP_USER_PASSWORD=a-long-seed-password');
    putenv('APP_USER_EMAIL=owner@example.com');
});

afterEach(function () {
    putenv('APP_USER_PASSWORD');
    putenv('APP_USER_EMAIL');
});

it('seeds only the operator account from the environment, as owner', function () {
    $this->seed();

    expect(User::pluck('email')->all())->toBe([env('APP_USER_EMAIL')])
        ->and(User::first()->role)->toBe('owner');
});

it('never creates the default factory test account', function () {
    $this->seed();

    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
});

it('does not change the role of an existing account with the operator email', function () {
    $existing = User::factory()->viewer()->create(['email' => env('APP_USER_EMAIL')]);

    $this->seed(UserSeeder::class);

    expect($existing->fresh()->role)->toBe('viewer');
});
