<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ViewerController extends Controller
{
    use ApiResponse;

    /**
     * Lists the viewer accounts an owner can share activities with. Viewers get a 403: they must not see each other.
     */
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isOwner(), 403);

        return $this->success(User::where('role', 'viewer')->orderBy('name')->get(['id', 'name', 'email']));
    }

    /**
     * Replaces the viewers an activity is shared with. Only viewer accounts are accepted; an empty list unshares it.
     */
    public function sync(Request $request, Activity $activity): JsonResponse
    {
        $validated = $request->validate([
            'viewer_ids' => ['present', 'array'],
            'viewer_ids.*' => ['bail', 'integer', 'between:1,'.PHP_INT_MAX, 'distinct', Rule::exists('users', 'id')->where('role', 'viewer')],
        ]);

        $activity->viewers()->sync($validated['viewer_ids']);

        return $this->success($activity->viewers()->orderBy('name')->get(['users.id', 'users.name']));
    }
}
