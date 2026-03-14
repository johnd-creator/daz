<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrendingDataResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'success' => true,
            'data' => $this['data'] ?? [],
            'meta' => [
                'stack_id' => $this['meta']['stack_id'] ?? null,
                'parameters' => $this['meta']['parameters'] ?? [],
                'from' => $this['meta']['from'] ?? null,
                'to' => $this['meta']['to'] ?? null,
                'resolution' => $this['meta']['resolution'] ?? null,
                'total_points' => $this['meta']['total_points'] ?? 0,
                'data_mode' => $this['meta']['data_mode'] ?? null,
                'data_source' => $this['meta']['data_source'] ?? null,
                'execution_time_ms' => $this['meta']['execution_time_ms'] ?? 0,
            ],
        ];
    }
}
