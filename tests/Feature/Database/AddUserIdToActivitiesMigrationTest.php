<?php

use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Rolls the ownership migration back, runs $seed on the old schema, then migrates again. */
function rerunOwnershipMigration(Closure $seed): void
{
    $migration = require database_path('migrations/2026_12_14_120000_add_user_id_to_activities_table.php');
    $migration->down();
    $seed();
    $migration->up();
}

it('assigns existing activities to the oldest user', function () {
    $oldest = User::factory()->create();
    $newer = User::factory()->create();
    $activity = Activity::factory()->for($newer)->create();

    rerunOwnershipMigration(function () use ($activity) {
        DB::table('activities')->where('id', $activity->id)->update(['title' => 'kept']);
    });

    expect($activity->fresh()->user_id)->toBe($oldest->id)
        ->and($activity->fresh()->title)->toBe('kept');
});

it('refuses to migrate activities when no user exists', function () {
    Activity::factory()->create();

    rerunOwnershipMigration(function () {
        DB::table('personal_access_tokens')->delete();
        DB::table('users')->delete();
    });
})->throws(RuntimeException::class, 'run UserSeeder before migrating');

it('migrates an empty activities table without any user', function () {
    rerunOwnershipMigration(fn () => DB::table('users')->delete());

    expect(DB::getSchemaBuilder()->hasColumn('activities', 'user_id'))->toBeTrue();
});
