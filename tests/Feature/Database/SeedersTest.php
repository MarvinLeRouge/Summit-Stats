<?php

use App\Models\User;
use Database\Seeders\UserSeeder;

// Seed credentials for these tests. Set in $_ENV and $_SERVER too: CI copies .env.example, whose empty
// APP_USER_* values would otherwise win over putenv. Previous values are restored after each test.
const SEED_ENV = ['APP_USER_PASSWORD' => 'a-long-seed-password', 'APP_USER_EMAIL' => 'owner@example.com'];

beforeEach(function () {
    $this->savedSeedEnv = [];
    foreach (SEED_ENV as $key => $value) {
        $this->savedSeedEnv[$key] = [$_ENV[$key] ?? null, $_SERVER[$key] ?? null, getenv($key)];
        $_ENV[$key] = $_SERVER[$key] = $value;
        putenv("{$key}={$value}");
    }
});

afterEach(function () {
    foreach ($this->savedSeedEnv as $key => [$env, $server, $getenv]) {
        if ($env === null) {
            unset($_ENV[$key]);
        } else {
            $_ENV[$key] = $env;
        }
        if ($server === null) {
            unset($_SERVER[$key]);
        } else {
            $_SERVER[$key] = $server;
        }
        putenv($getenv === false ? $key : "{$key}={$getenv}");
    }
});

it('seeds only the operator account from the environment, as owner', function () {
    $this->seed();

    expect(User::pluck('email')->all())->toBe([SEED_ENV['APP_USER_EMAIL']])
        ->and(User::first()->role)->toBe('owner');
});

it('never creates the default factory test account', function () {
    $this->seed();

    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
});

it('does not change the role of an existing account with the operator email', function () {
    $existing = User::factory()->viewer()->create(['email' => SEED_ENV['APP_USER_EMAIL']]);

    $this->seed(UserSeeder::class);

    expect($existing->fresh()->role)->toBe('viewer');
});
