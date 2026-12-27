<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Node;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TargetHealthController extends Controller
{
    public function update(Request $request, string $type, int $id): JsonResponse
    {
        abort_unless(in_array($type, ['site', 'node'], true), 404);

        $data = $request->validate(['is_healthy' => ['required', 'boolean']]);

        $model = $type === 'site' ? Site::findOrFail($id) : Node::findOrFail($id);
        $model->update(['is_healthy' => $data['is_healthy']]);

        return response()->json([
            'id' => $model->id,
            'type' => $type,
            'is_healthy' => $model->is_healthy,
        ]);
    }
}
