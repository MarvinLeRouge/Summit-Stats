<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Rolls the role migration back, runs $seed on the old schema, then migrates again. */
function rerunRoleMigration(Closure $seed): void
{
    $migration = require database_path('migrations/2026_12_15_120000_add_role_to_users_table.php');
    $migration->down();
    $seed();
    $migration->up();
}

it('marks every existing user as owner', function () {
    rerunRoleMigration(function () {
        foreach (['a@example.com', 'b@example.com'] as $email) {
            DB::table('users')->insert(['name' => 'Existing', 'email' => $email, 'password' => 'x']);
        }
    });

    expect(User::pluck('role')->all())->toBe(['owner', 'owner']);
});

it('creates new users as viewers by default', function () {
    rerunRoleMigration(fn () => null);

    DB::table('users')->insert(['name' => 'New', 'email' => 'new@example.com', 'password' => 'x']);

    expect(User::where('email', 'new@example.com')->value('role'))->toBe('viewer');
});
