<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActivityRequest;
use App\Http\Requests\UpdateActivityRequest;
use App\Http\Traits\ApiResponse;
use App\Models\Activity;
use App\Services\ActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityController extends Controller
{
    use ApiResponse;

    /**
     * Injecte le service d'activité.
     */
    public function __construct(
        private readonly ActivityService $activityService,
    ) {}

    /**
     * Retourne la liste paginée des activités visibles par l'utilisateur connecté (les siennes et celles partagées avec lui) avec filtres optionnels.
     */
    public function index(Request $request): JsonResponse
    {
        $activities = Activity::visibleTo($request->user())
            ->when(request('type'), fn ($q, $v) => $q->where('type', $v))
            ->when(request('environment'), fn ($q, $v) => $q->where('environment', $v))
            ->when(request('date_from'), fn ($q, $v) => $q->whereDate('date', '>=', $v))
            ->when(request('date_to'), fn ($q, $v) => $q->whereDate('date', '<=', $v))
            ->orderByDesc('date')
            ->paginate(20);

        return $this->success($activities);
    }

    /**
     * Importe un fichier GPX, analyse la trace et persiste l'activité via un stream SSE.
     */
    public function store(StoreActivityRequest $request): StreamedResponse
    {
        return response()->stream(function () use ($request) { // @codeCoverageIgnoreStart
            // Désactiver le timeout
            set_time_limit(0);

            $sendEvent = function (string $event, array $data) {
                echo "event: {$event}\n";
                echo 'data: '.json_encode($data)."\n\n";
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            };
            try {
                if (ob_get_level() > 0) {
                    ob_end_clean();
                }
                ini_set('output_buffering', 'off');
                ini_set('zlib.output_compression', false);
                $sendEvent('status', ['step' => 'parsing']);
                error_log('SSE: parsing sent');

                $needsEnrichment = $this->activityService->needsElevationEnrichment(
                    $request->file('gpx_file')
                );

                if ($needsEnrichment) {
                    $sendEvent('status', ['step' => 'enriching', 'progress' => 0]);
                }

                $activity = $this->activityService->store(
                    $request->user(),
                    $request->only('title', 'type', 'environment', 'date', 'comment'),
                    $request->file('gpx_file'),
                    function (int $percent) use ($sendEvent, $needsEnrichment) {
                        if ($needsEnrichment) {
                            $sendEvent('status', ['step' => 'enriching', 'progress' => $percent]);
                        }
                    }
                );

                $sendEvent('status', ['step' => 'analyzing']);
                error_log('SSE: analyzing sent');
                $sendEvent('done', ['activity' => $activity->toArray()]);
                error_log('SSE: done sent');
                // Forcer la fin du stream
                echo "\n\n";
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            } catch (\Exception $e) {
                // The stream already answered 200: report explicitly, GpxParseException is filtered by dontReport
                report($e);
                $sendEvent('error', ['message' => $e->getMessage()]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'close', // ← ferme la connexion
        ]); // @codeCoverageIgnoreEnd
    }

    /**
     * Retourne le détail d'une activité avec ses segments, et la liste de ses lecteurs pour son propriétaire seulement.
     */
    public function show(Request $request, Activity $activity): JsonResponse
    {
        $activity->load('segments');

        if ($request->user()->can('share', $activity)) {
            $activity->load('viewers:id,name');
        }

        return $this->success($activity);
    }

    /**
     * Met à jour les métadonnées d'une activité, avec re-analyse GPX optionnelle.
     */
    public function update(UpdateActivityRequest $request, Activity $activity): JsonResponse
    {
        $updated = $this->activityService->update(
            $activity,
            $request->only('title', 'type', 'environment', 'date', 'comment'),
            $request->file('gpx_file'),
        );

        return $this->success($updated);
    }

    /**
     * Supprime une activité, ses segments, ses points et son fichier GPX.
     */
    public function destroy(Activity $activity): JsonResponse
    {
        $this->activityService->destroy($activity);

        return $this->noContent();
    }

    /**
     * Recalcule les statistiques d'une activité depuis son fichier GPX brut.
     */
    public function recalculate(Activity $activity): JsonResponse
    {
        $updated = $this->activityService->recalculate($activity);

        return $this->success($updated);
    }

    /**
     * Retourne les points de la trace GPX d'une activité.
     */
    public function track(Activity $activity): JsonResponse
    {
        $points = $activity->trackPoints()
            ->select('order', 'lat', 'lon', 'ele', 'distance_from_start_km')
            ->get();

        return $this->success($points);
    }
}
