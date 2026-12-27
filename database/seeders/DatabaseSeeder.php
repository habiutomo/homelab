<?php

namespace Database\Seeders;

use App\Models\Node;
use App\Models\Site;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sites = [
            ['name' => 'Jakarta DC', 'city' => 'Jakarta', 'code' => 'JKT', 'weight' => 3],
            ['name' => 'Surabaya DC', 'city' => 'Surabaya', 'code' => 'SBY', 'weight' => 2],
            ['name' => 'Singapore DC', 'city' => 'Singapore', 'code' => 'SG', 'weight' => 1],
        ];
        foreach ($sites as $index => $attributes) {
            $site = Site::firstOrCreate(['code' => $attributes['code']], $attributes);
            foreach (['app-01', 'app-02'] as $nodeIndex => $name) {
                Node::firstOrCreate(['site_id' => $site->id, 'name' => $name], [
                    'address' => '10.'.($index + 1).'.0.'.(10 + $nodeIndex), 'weight' => 1,
                ]);
            }
        }
    }
}
