<?php

namespace Cse\Http\Controllers;

use Cse\Models\Progress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Stores the owner's progress so it follows them to any device.
 */
class ProgressController
{
    private const MAX_BYTES = 500_000;

    public function update(Request $request, string $key): JsonResponse
    {
        abort_unless(in_array($key, Progress::KEYS, true), 404);

        $data = $request->validate(['data' => ['present', 'array']])['data'];
        abort_if(strlen((string) json_encode($data)) > self::MAX_BYTES, 413);

        Progress::query()->updateOrCreate(
            ['admin_id' => $request->user('cse')->getKey(), 'key' => $key],
            ['data' => $data, 'updated_at' => now()],
        );

        return response()->json(['saved' => true]);
    }
}
