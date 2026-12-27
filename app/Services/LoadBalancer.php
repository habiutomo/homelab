<?php

namespace App\Services;

use App\Models\Node;
use App\Models\Site;
use Illuminate\Support\Collection;

class LoadBalancer
{
    /**
     * Weighted random selection. Candidates with a non-positive weight are ignored.
     *
     * @template T
     *
     * @param  Collection<int, T>  $items
     * @return T|null
     */
    public function weightedPick(Collection $items): mixed
    {
        $eligible = $items
            ->filter(fn (mixed $item): bool => (int) ($item->weight ?? 0) > 0)
            ->values();

        if ($eligible->isEmpty()) {
            return null;
        }

        $total = $eligible->sum(fn (mixed $item): int => (int) $item->weight);
        $ticket = random_int(1, $total);

        foreach ($eligible as $item) {
            $ticket -= (int) $item->weight;
            if ($ticket <= 0) {
                return $item;
            }
        }

        return $eligible->last();
    }

    /**
     * Sites that can currently accept traffic: healthy site with at least one healthy, weighted node.
     *
     * @return Collection<int, Site>
     */
    public function healthySites(): Collection
    {
        return Site::query()
            ->where('is_healthy', true)
            ->where('weight', '>', 0)
            ->whereHas('nodes', fn ($query) => $query->where('is_healthy', true)->where('weight', '>', 0))
            ->with(['nodes' => fn ($query) => $query->where('is_healthy', true)->where('weight', '>', 0)])
            ->orderBy('id')
            ->get();
    }

    /**
     * Nodes inside a single local cluster that can currently accept traffic.
     *
     * @return Collection<int, Node>
     */
    public function healthyNodes(int $siteId): Collection
    {
        return Node::query()
            ->where('site_id', $siteId)
            ->where('is_healthy', true)
            ->where('weight', '>', 0)
            ->whereHas('site', fn ($query) => $query->where('is_healthy', true)->where('weight', '>', 0))
            ->with('site')
            ->get();
    }
}
