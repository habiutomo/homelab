<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RouteEvent;
use App\Models\Site;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'sites' => Site::with('nodes')->orderBy('id')->get(),
            'events' => RouteEvent::with(['site', 'node'])->latest()->limit(12)->get(),
        ]);
    }
}
