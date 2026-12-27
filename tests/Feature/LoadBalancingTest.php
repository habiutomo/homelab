<?php

namespace Tests\Feature;

use App\Models\Node;
use App\Models\RouteEvent;
use App\Models\Site;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoadBalancingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_dashboard_returns_topology_and_summary(): void
    {
        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonCount(3, 'sites')
            ->assertJsonPath('summary.routed', 0)
            ->assertJsonPath('summary.unavailable', 0);

        $this->postJson('/api/simulate', ['mode' => 'site', 'count' => 3])->assertCreated();

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonCount(3, 'events')
            ->assertJsonPath('summary.routed', 3)
            ->assertJsonPath('summary.total', 3);
    }

    public function test_server_level_uses_only_selected_cluster_and_healthy_nodes(): void
    {
        $jkt = Site::where('code', 'JKT')->firstOrFail();
        $sby = Site::where('code', 'SBY')->firstOrFail();
        $sby->update(['is_healthy' => false]);

        $jkt->nodes()->where('name', '!=', 'app-01')->update(['is_healthy' => false]);
        $survivor = $jkt->nodes()->where('name', 'app-01')->firstOrFail();

        $response = $this->postJson('/api/simulate', [
            'mode' => 'server',
            'count' => 10,
            'site_id' => $jkt->id,
        ])->assertCreated();

        $this->assertTrue(collect($response->json('events'))->every(fn ($event) => $event['status'] === 'routed'
            && $event['site_id'] === $jkt->id
            && $event['node_id'] === $survivor->id));

        $survivor->update(['is_healthy' => false]);

        $this->postJson('/api/simulate', ['mode' => 'server', 'count' => 2, 'site_id' => $jkt->id])
            ->assertCreated()
            ->assertJsonPath('events.0.status', 'unavailable')
            ->assertJsonPath('events.0.site_id', null)
            ->assertJsonPath('events.0.node_id', null);
    }

    public function test_site_level_fails_over_and_excludes_zero_weight_sites(): void
    {
        Site::where('code', 'JKT')->update(['weight' => 0]);
        Site::where('code', 'SG')->update(['is_healthy' => false]);
        $sby = Site::where('code', 'SBY')->firstOrFail();

        $response = $this->postJson('/api/simulate', ['mode' => 'site', 'count' => 15])->assertCreated();
        $this->assertTrue(collect($response->json('events'))->every(fn ($event) => $event['status'] === 'routed'
            && $event['site_id'] === $sby->id));

        Site::query()->update(['is_healthy' => false]);

        $this->postJson('/api/simulate', ['mode' => 'site', 'count' => 2])
            ->assertCreated()
            ->assertJsonPath('events.0.status', 'unavailable');
    }

    public function test_health_toggle_validates_target_and_value(): void
    {
        $site = Site::firstOrFail();

        $this->patchJson('/api/targets/invalid/'.$site->id.'/health', ['is_healthy' => false])->assertNotFound();
        $this->patchJson('/api/targets/site/9999/health', ['is_healthy' => false])->assertNotFound();
        $this->patchJson('/api/targets/site/'.$site->id.'/health', ['is_healthy' => 'maybe'])->assertUnprocessable();

        $this->patchJson('/api/targets/site/'.$site->id.'/health', ['is_healthy' => false])
            ->assertOk()
            ->assertJsonPath('is_healthy', false);
        $this->assertFalse($site->fresh()->is_healthy);

        $node = Node::firstOrFail();
        $this->patchJson('/api/targets/node/'.$node->id.'/health', ['is_healthy' => false])->assertOk();
        $this->assertFalse($node->fresh()->is_healthy);
    }

    public function test_simulation_validates_payload(): void
    {
        $this->postJson('/api/simulate', [])->assertUnprocessable();
        $this->postJson('/api/simulate', ['mode' => 'global'])->assertUnprocessable();
        $this->postJson('/api/simulate', ['mode' => 'site', 'count' => 101])->assertUnprocessable();
    }

    public function test_clear_events_removes_only_trace(): void
    {
        $this->postJson('/api/simulate', ['mode' => 'site', 'count' => 4])->assertCreated();
        $this->assertSame(4, RouteEvent::query()->count());

        $this->deleteJson('/api/events')->assertOk()->assertJsonPath('deleted', 4);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonCount(0, 'events')
            ->assertJsonCount(3, 'sites');
    }
}
