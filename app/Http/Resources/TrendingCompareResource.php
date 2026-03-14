<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrendingCompareResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'success' => true,
            'data' => $this['data'] ?? [],
            'meta' => [
                'stack_id' => $this['meta']['stack_id'] ?? null,
                'parameters' => $this['meta']['parameters'] ?? [],
                'period1' => [
                    'from' => $this['meta']['period1']['from'] ?? null,
                    'to' => $this['meta']['period1']['to'] ?? null,
                ],
                'period2' => [
                    'from' => $this['meta']['period2']['from'] ?? null,
                    'to' => $this['meta']['period2']['to'] ?? null,
                ],
                'resolution' => $this['meta']['resolution'] ?? null,
                'data_mode' => $this['meta']['data_mode'] ?? null,
                'data_source' => $this['meta']['data_source'] ?? null,
                'execution_time_ms' => $this['meta']['execution_time_ms'] ?? 0,
            ],
        ];
    }
}
