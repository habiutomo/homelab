<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RouteEvent;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $limit = max(1, min(100, (int) $request->query('limit', 12)));

        return response()->json([
            'sites' => Site::query()->with('nodes')->orderBy('id')->get(),
            'events' => RouteEvent::query()->with(['site', 'node'])->orderByDesc('id')->limit($limit)->get(),
            'summary' => [
                'routed' => RouteEvent::query()->where('status', 'routed')->count(),
                'unavailable' => RouteEvent::query()->where('status', 'unavailable')->count(),
                'total' => RouteEvent::query()->count(),
            ],
        ]);
    }
}
