<?php

namespace Tests\Unit;

use App\Services\LoadBalancer;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class LoadBalancerTest extends TestCase
{
    public function test_pick_returns_null_for_empty_or_zero_weight_candidates(): void
    {
        $balancer = new LoadBalancer;

        $this->assertNull($balancer->weightedPick(new Collection));
        $this->assertNull($balancer->weightedPick(new Collection([
            (object) ['weight' => 0],
            (object) ['weight' => -3],
        ])));
    }

    public function test_pick_always_selects_positive_weight_candidate(): void
    {
        $balancer = new LoadBalancer;
        $candidates = new Collection([
            (object) ['weight' => 0, 'name' => 'disabled'],
            (object) ['weight' => 5, 'name' => 'active'],
        ]);

        for ($i = 0; $i < 25; $i++) {
            $this->assertSame('active', $balancer->weightedPick($candidates)->name);
        }
    }
}
