<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RouteEvent;
use Illuminate\Http\JsonResponse;

class RouteEventController extends Controller
{
    public function destroy(): JsonResponse
    {
        $deleted = RouteEvent::query()->delete();

        return response()->json(['deleted' => $deleted]);
    }
}
