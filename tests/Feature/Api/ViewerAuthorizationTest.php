<?php

use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('local');
    $this->viewer = User::factory()->viewer()->create();
    Sanctum::actingAs($this->viewer);
});

it('forbids a viewer to upload an activity', function () {
    $file = UploadedFile::fake()->createWithContent('trace.gpx', file_get_contents(base_path('tests/Fixtures/gpx/simple_track.gpx')));

    $this->post('/api/activities', [
        'title' => 'Sneaky', 'type' => 'trail', 'environment' => 'montagne', 'date' => '2024-03-15', 'gpx_file' => $file,
    ], ['Accept' => 'application/json'])->assertForbidden();

    expect(Activity::count())->toBe(0);
});

// A viewer never owns activities through the app; this one exists to prove the role alone blocks writes.
it('forbids a viewer to update an activity', function () {
    $activity = Activity::factory()->for($this->viewer)->create(['title' => 'Original']);

    $this->putJson("/api/activities/{$activity->id}", ['title' => 'Changed'])->assertForbidden();

    expect($activity->fresh()->title)->toBe('Original');
});

it('forbids a viewer to delete an activity', function () {
    $activity = Activity::factory()->for($this->viewer)->create();

    $this->deleteJson("/api/activities/{$activity->id}")->assertForbidden();

    expect($activity->fresh())->not->toBeNull();
});

it('forbids a viewer to recalculate an activity', function () {
    $activity = Activity::factory()->for($this->viewer)->create();

    $this->postJson("/api/activities/{$activity->id}/recalculate")->assertForbidden();
});

it('lets an owner write their activities', function () {
    $owner = User::factory()->create();
    $activity = Activity::factory()->for($owner)->create();
    Sanctum::actingAs($owner);

    $this->putJson("/api/activities/{$activity->id}", ['title' => 'Changed'])->assertOk();
    $this->deleteJson("/api/activities/{$activity->id}")->assertNoContent();
});
