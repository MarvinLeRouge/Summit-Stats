<?php

use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('local');
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
});

it('creates an activity from a GPX file', function () {
    $data = postActivityWithGpx($this, base_path('tests/Fixtures/gpx/simple_track.gpx'), [
        'title' => 'Sortie test',
        'comment' => 'Premier test',
    ]);

    expect($data)->not->toBeEmpty();
    expect($data['activity'])->toHaveKeys([
        'id', 'title', 'type', 'environment', 'date',
        'distance_km', 'elevation_gain', 'duration_seconds',
    ]);

    $this->assertDatabaseHas('activities', ['title' => 'Sortie test']);
});

it('returns 422 if GPX file is missing', function () {
    $this->postJson('/api/activities', [
        'title' => 'Sans fichier',
        'type' => 'randonnee',
        'environment' => 'montagne',
        'date' => '2024-06-15',
    ])->assertUnprocessable();
});

it('returns 422 if type is invalid', function () {
    $gpxFile = UploadedFile::fake()->createWithContent(
        'trace.gpx',
        file_get_contents(base_path('tests/Fixtures/gpx/simple_track.gpx'))
    );

    $this->postJson('/api/activities', [
        'title' => 'Type invalide',
        'type' => 'cyclisme',
        'environment' => 'montagne',
        'date' => '2024-06-15',
        'gpx_file' => $gpxFile,
    ])->assertUnprocessable();
});

it('returns 422 if comment exceeds the maximum length', function () {
    $gpxFile = UploadedFile::fake()->createWithContent(
        'trace.gpx',
        file_get_contents(base_path('tests/Fixtures/gpx/simple_track.gpx'))
    );

    $this->postJson('/api/activities', [
        'title' => 'Commentaire trop long',
        'type' => 'randonnee',
        'environment' => 'montagne',
        'date' => '2024-06-15',
        'comment' => str_repeat('a', 5001),
        'gpx_file' => $gpxFile,
    ])->assertUnprocessable();
});

it('assigns the uploaded activity to the logged-in user', function () {
    $file = new UploadedFile(base_path('tests/Fixtures/gpx/real_track.gpx'), 'real_track.gpx', 'application/gpx+xml', null, true);

    // the SSE stream closes one output buffer: give it its own so PHPUnit's stays intact
    ob_start();
    $this->post('/api/activities', [
        'gpx_file' => $file,
        'title' => 'Ma sortie',
        'type' => 'trail',
        'environment' => 'montagne',
        'date' => '2024-03-15',
    ])->streamedContent();

    expect(Activity::sole()->user_id)->toBe($this->user->id);
});
