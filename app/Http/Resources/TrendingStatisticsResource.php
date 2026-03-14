<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrendingStatisticsResource extends JsonResource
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
                'execution_time_ms' => $this['meta']['execution_time_ms'] ?? 0,
            ],
        ];
    }
}
