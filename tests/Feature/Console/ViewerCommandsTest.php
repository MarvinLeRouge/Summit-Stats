<?php

use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates a viewer with a lowercased email and the prompted password', function () {
    $this->artisan('viewer:create', ['name' => 'Ada', 'email' => 'Ada@Example.COM'])
        ->expectsQuestion('Password', 'a-long-password')
        ->assertSuccessful();

    $viewer = User::where('email', 'ada@example.com')->firstOrFail();
    expect($viewer->role)->toBe('viewer')
        ->and($viewer->name)->toBe('Ada')
        ->and(Hash::check('a-long-password', $viewer->password))->toBeTrue();
});

it('refuses invalid input without creating anyone', function (string $name, string $email, string $password) {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->artisan('viewer:create', ['name' => $name, 'email' => $email])
        ->expectsQuestion('Password', $password)
        ->assertFailed();

    expect(User::count())->toBe(1);
})->with([
    'invalid email' => ['Ada', 'not-an-email', 'a-long-password'],
    'email already used, other case' => ['Ada', 'TAKEN@example.com', 'a-long-password'],
    'short password' => ['Ada', 'ada@example.com', 'short'],
    'empty name' => ['', 'ada@example.com', 'a-long-password'],
]);

it('revokes a viewer by email, case-insensitively', function () {
    $viewer = User::factory()->viewer()->create(['email' => 'ada@example.com']);
    $viewer->createToken('t');

    $this->artisan('viewer:revoke', ['email' => 'ADA@example.com'])->assertSuccessful();

    expect(User::find($viewer->id))->toBeNull()
        ->and($viewer->tokens()->count())->toBe(0);
});

it('refuses to revoke an owner', function () {
    $owner = User::factory()->create(['email' => 'owner@example.com']);
    Activity::factory()->for($owner)->create();

    $this->artisan('viewer:revoke', ['email' => 'owner@example.com'])->assertFailed();

    expect($owner->fresh())->not->toBeNull()->and(Activity::count())->toBe(1);
});

it('fails on an unknown email', function () {
    $this->artisan('viewer:revoke', ['email' => 'nobody@example.com'])->assertFailed();
});
