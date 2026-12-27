<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RouteEvent;
use App\Models\Site;
use App\Services\LoadBalancer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RouteSimulationController extends Controller
{
    public function store(Request $request, LoadBalancer $balancer): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:server,site'],
            'count' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'site_id' => ['sometimes', 'integer', 'exists:sites,id'],
        ]);

        $count = $data['count'] ?? 1;

        $events = DB::transaction(function () use ($data, $count, $balancer): array {
            // Candidate pools are queried once per batch instead of once per request.
            $nodes = collect();
            $sites = collect();

            if ($data['mode'] === 'server') {
                $siteId = $data['site_id'] ?? Site::query()->orderBy('id')->value('id');
                if ($siteId !== null) {
                    $nodes = $balancer->healthyNodes((int) $siteId);
                }
            } else {
                $sites = $balancer->healthySites();
            }

            $saved = [];
            for ($i = 0; $i < $count; $i++) {
                if ($data['mode'] === 'server') {
                    $node = $balancer->weightedPick($nodes);
                    $site = $node?->site;
                } else {
                    $site = $balancer->weightedPick($sites);
                    $node = $site ? $balancer->weightedPick($site->nodes) : null;
                }

                $saved[] = RouteEvent::create([
                    'mode' => $data['mode'],
                    'site_id' => $site?->id,
                    'node_id' => $node?->id,
                    'status' => $node ? 'routed' : 'unavailable',
                    'message' => $node
                        ? 'Request berhasil diteruskan.'
                        : 'Tidak ada target sehat yang tersedia.',
                ]);
            }

            return $saved;
        });

        return response()->json([
            'events' => collect($events)->map(fn (RouteEvent $event) => $event->load(['site', 'node'])),
        ], 201);
    }
}
