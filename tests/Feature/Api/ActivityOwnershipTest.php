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
    $this->intruder = User::factory()->create();
    $this->activity = Activity::factory()->for($this->owner)->create(['date' => '2024-06-15']);
    Sanctum::actingAs($this->intruder);
});

it('lists only the activities of the logged-in user', function () {
    $mine = Activity::factory()->for($this->intruder)->create();

    $this->getJson('/api/activities')
        ->assertOk()
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.id', $mine->id);
});

it("answers 404 for someone else's activity", function (string $method, string $suffix) {
    $this->json($method, "/api/activities/{$this->activity->id}{$suffix}", ['title' => 'Hijacked'])
        ->assertNotFound();
})->with([
    'show' => ['GET', ''],
    'update' => ['PUT', ''],
    'destroy' => ['DELETE', ''],
    'recalculate' => ['POST', '/recalculate'],
    'track' => ['GET', '/track'],
]);

it("leaves someone else's activity untouched", function () {
    $this->putJson("/api/activities/{$this->activity->id}", ['title' => 'Hijacked']);
    $this->deleteJson("/api/activities/{$this->activity->id}");

    expect($this->activity->fresh())->not->toBeNull()
        ->and($this->activity->fresh()->title)->not->toBe('Hijacked');
});

it("leaves someone else's activities out of the stats", function () {
    Segment::factory()->create(['activity_id' => $this->activity->id, 'avg_ascent_speed_mh' => 600]);

    $this->getJson('/api/stats?metric=elevation_gain')->assertOk()->assertJsonCount(0, 'data');
});

it("rejects someone else's activity_id in the stats exactly like an unknown one", function () {
    $foreign = $this->getJson("/api/stats?metric=elevation_gain&activity_id={$this->activity->id}");
    $unknown = $this->getJson('/api/stats?metric=elevation_gain&activity_id=999999');

    $foreign->assertUnprocessable()->assertJsonValidationErrors('activity_id');
    expect($foreign->json())->toBe($unknown->json());
});

it('answers 404 for a non-numeric or out-of-range activity id', function (string $id) {
    $this->getJson("/api/activities/{$id}")->assertNotFound();
})->with(['abc', '99999999999999999999']);

it('serves the owner their own activity', function () {
    TrackPoint::factory()->count(2)->create(['activity_id' => $this->activity->id]);
    Sanctum::actingAs($this->owner);

    $this->getJson("/api/activities/{$this->activity->id}")->assertOk();
    $this->getJson("/api/activities/{$this->activity->id}/track")->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/stats?metric=elevation_gain')->assertOk()->assertJsonCount(1, 'data');
});

it('deletes the activities of a deleted user', function () {
    $this->owner->delete();

    expect(Activity::find($this->activity->id))->toBeNull();
});
