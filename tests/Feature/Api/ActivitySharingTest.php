<?php

use App\Models\Activity;
use App\Models\Segment;
use App\Models\TrackPoint;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('local');
    $this->owner = User::factory()->create();
    $this->viewer = User::factory()->viewer()->create(['name' => 'Bea']);
    $this->otherViewer = User::factory()->viewer()->create(['name' => 'Al']);
    $this->shared = Activity::factory()->for($this->owner)->create(['date' => '2024-06-15']);
    $this->unshared = Activity::factory()->for($this->owner)->create(['date' => '2024-06-16']);
    $this->shared->viewers()->attach($this->viewer);
    Sanctum::actingAs($this->viewer);
});

it('shows a shared activity and its track to its viewer, without the share list', function () {
    TrackPoint::factory()->count(2)->create(['activity_id' => $this->shared->id]);
    Segment::factory()->create(['activity_id' => $this->shared->id]);

    $this->getJson("/api/activities/{$this->shared->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data.segments')
        ->assertJsonMissingPath('data.viewers');
    $this->getJson("/api/activities/{$this->shared->id}/track")->assertOk()->assertJsonCount(2, 'data');
});

it('answers 404 for an activity not shared with the viewer', function (string $suffix) {
    $this->getJson("/api/activities/{$this->unshared->id}{$suffix}")->assertNotFound();
})->with(['show' => '', 'track' => '/track']);

it('lists only the activities shared with the viewer', function () {
    $this->getJson('/api/activities')
        ->assertOk()
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.id', $this->shared->id);
});

it('computes stats on the shared activities only', function () {
    $this->getJson('/api/stats?metric=elevation_gain')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/stats?metric=elevation_gain&activity_id={$this->shared->id}")->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/stats?metric=elevation_gain&activity_id={$this->unshared->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('activity_id');
});

it('forbids a viewer to write a shared activity', function (string $method, string $suffix) {
    $this->json($method, "/api/activities/{$this->shared->id}{$suffix}", ['title' => 'Changed', 'viewer_ids' => []])
        ->assertForbidden();

    expect($this->shared->fresh()->title)->not->toBe('Changed')
        ->and($this->shared->viewers()->count())->toBe(1);
})->with([
    'update' => ['PUT', ''],
    'destroy' => ['DELETE', ''],
    'recalculate' => ['POST', '/recalculate'],
    'share' => ['PUT', '/viewers'],
]);

it('hides other viewers and their shares from a viewer', function () {
    $this->getJson('/api/viewers')->assertForbidden();

    Sanctum::actingAs($this->otherViewer);
    $this->getJson("/api/activities/{$this->shared->id}")->assertNotFound();
    $this->getJson('/api/activities')->assertOk()->assertJsonCount(0, 'data.data');
});

it('lists the viewers to the owner', function () {
    Sanctum::actingAs($this->owner);

    $this->getJson('/api/viewers')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Al')
        ->assertJsonPath('data.1.id', $this->viewer->id);
});

it('shows the share list to the owner', function () {
    Sanctum::actingAs($this->owner);

    $this->getJson("/api/activities/{$this->shared->id}")
        ->assertOk()
        ->assertJsonPath('data.viewers.0.id', $this->viewer->id);
});

it('lets the owner replace the shares of an activity', function () {
    Sanctum::actingAs($this->owner);

    $this->putJson("/api/activities/{$this->shared->id}/viewers", ['viewer_ids' => [$this->otherViewer->id]])
        ->assertOk()
        ->assertJsonPath('data.0.id', $this->otherViewer->id);

    expect($this->shared->viewers()->pluck('users.id')->all())->toBe([$this->otherViewer->id]);

    $this->putJson("/api/activities/{$this->shared->id}/viewers", ['viewer_ids' => []])->assertOk();
    expect($this->shared->viewers()->count())->toBe(0);
});

it('only accepts viewer accounts in viewer_ids', function (Closure $ids) {
    Sanctum::actingAs($this->owner);

    $this->putJson("/api/activities/{$this->shared->id}/viewers", ['viewer_ids' => $ids($this)])
        ->assertUnprocessable();

    expect($this->shared->viewers()->pluck('users.id')->all())->toBe([$this->viewer->id]);
})->with([
    'owner id' => [fn ($t) => [$t->owner->id]],
    'unknown id' => [fn ($t) => [999999]],
    'not an integer' => [fn ($t) => ['abc']],
    'missing list' => [fn ($t) => null],
]);

it('keeps another owner away from the activity and its shares', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->putJson("/api/activities/{$this->shared->id}/viewers", ['viewer_ids' => []])->assertNotFound();
    expect($this->shared->viewers()->count())->toBe(1);
});

it('removes the shares of a deleted viewer or activity', function () {
    $this->viewer->delete();
    $this->unshared->viewers()->attach($this->otherViewer);
    $this->unshared->delete();

    $this->assertDatabaseCount('activity_viewer', 0);
});

it('hides the file path and the owner id from a viewer', function () {
    $this->shared->update(['gpx_path' => 'gpx/secret.gpx']);

    $this->getJson("/api/activities/{$this->shared->id}")
        ->assertOk()
        ->assertJsonMissingPath('data.gpx_path')
        ->assertJsonMissingPath('data.user_id');
    $this->getJson('/api/activities')
        ->assertOk()
        ->assertJsonMissingPath('data.data.0.gpx_path')
        ->assertJsonMissingPath('data.data.0.user_id');
});
