<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Node;
use App\Models\RouteEvent;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RouteSimulationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['mode' => ['required', 'in:server,site'], 'count' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $count = $data['count'] ?? 1;
        $events = DB::transaction(function () use ($data, $count) {
            $saved = [];
            for ($i = 0; $i < $count; $i++) {
                if ($data['mode'] === 'server') {
                    // Server-level demo is deliberately scoped to the first site's local cluster.
                    $localSiteId = Site::orderBy('id')->value('id');
                    $nodes = Node::where('site_id', $localSiteId)->where('is_healthy', true)
                        ->whereHas('site', fn ($q) => $q->where('is_healthy', true))->with('site')->get();
                    $node = $this->weightedPick($nodes);
                    $site = $node?->site;
                } else {
                    $sites = Site::where('is_healthy', true)->whereHas('nodes', fn ($q) => $q->where('is_healthy', true))->with(['nodes' => fn ($q) => $q->where('is_healthy', true)])->get();
                    $site = $this->weightedPick($sites);
                    $node = $site ? $this->weightedPick($site->nodes) : null;
                }
                $saved[] = RouteEvent::create([
                    'mode' => $data['mode'], 'site_id' => $site?->id, 'node_id' => $node?->id,
                    'status' => $node ? 'routed' : 'unavailable',
                    'message' => $node ? 'Request berhasil diteruskan.' : 'Tidak ada target sehat yang tersedia.',
                ]);
            }
            return $saved;
        });
        return response()->json(['events' => collect($events)->map(fn ($event) => $event->load(['site', 'node']))], 201);
    }

    private function weightedPick($items): mixed
    {
        if ($items->isEmpty()) return null;
        $total = $items->sum(fn ($item) => max(1, (int) $item->weight));
        $ticket = random_int(1, $total);
        foreach ($items as $item) {
            $ticket -= max(1, (int) $item->weight);
            if ($ticket <= 0) return $item;
        }
        return $items->last();
    }
}
