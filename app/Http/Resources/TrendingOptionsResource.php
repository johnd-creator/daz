<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrendingOptionsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'success' => true,
            'data' => [
                'cerobongs' => $this['data']['cerobongs'] ?? [],
                'default_stack_id' => $this['data']['default_stack_id'] ?? null,
            ],
        ];
    }
}
