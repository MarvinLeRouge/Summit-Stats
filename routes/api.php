<?php

use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\SentryTunnelController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\ViewerController;
use App\Models\Activity;
use Illuminate\Support\Facades\Route;

Route::post('login', [LoginController::class, 'login'])->middleware('throttle:login');

// {activity} only resolves to the activities the logged-in user may read (own or shared with them): any other id
// answers 404, like a missing one. Writes are then checked by ActivityPolicy.
// Non-numeric or out-of-range ids never reach the bigint column (PostgreSQL would answer 500). A route pattern
// would not do: the SPA catch-all in web.php would then answer those URLs with the HTML page.
Route::bind('activity', function (string $id) {
    abort_unless(preg_match('/^[0-9]{1,18}$/', $id) === 1, 404);

    return Activity::visibleTo(request()->user() ?? abort(401))->findOrFail($id);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [LoginController::class, 'logout']);
    // Activities
    // Writes are checked by ActivityPolicy: viewers are read-only, owners write their own activities
    Route::apiResource('activities', ActivityController::class)
        ->middlewareFor('store', 'can:create,'.Activity::class)
        ->middlewareFor('update', 'can:update,activity')
        ->middlewareFor('destroy', 'can:delete,activity');
    Route::post('activities/{activity}/recalculate', [ActivityController::class, 'recalculate'])->middleware('can:update,activity');
    Route::get('/activities/{activity}/track', [ActivityController::class, 'track']);
    // Sharing (owner only)
    Route::get('viewers', [ViewerController::class, 'index']);
    Route::put('activities/{activity}/viewers', [ViewerController::class, 'sync'])->middleware('can:share,activity');
    // Stats
    Route::get('stats', [StatsController::class, 'index']);
});

// Browser Sentry events relayed past ad-blockers (path = hash of the DSN, see SentryTunnelService).
// Outside Sanctum so errors on the login page are reported too; declared last so it shadows no route.
Route::post('{tunnelPath}', SentryTunnelController::class)
    ->where('tunnelPath', '[0-9a-z]{1,7}')
    ->middleware('throttle:sentry-tunnel');
