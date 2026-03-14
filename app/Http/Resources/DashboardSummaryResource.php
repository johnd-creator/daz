<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'total_cerobongs' => $this['total_cerobongs'] ?? 0,
            'active_cerobongs' => $this['active_cerobongs'] ?? 0,
            'maintenance_cerobongs' => $this['maintenance_cerobongs'] ?? 0,
            'broken_cerobongs' => $this['broken_cerobongs'] ?? 0,
            'total_parameters' => $this['total_parameters'] ?? 0,
            'alerts' => $this['alerts'] ?? [],
            'latest_readings' => $this['latest_readings'] ?? [],
        ];
    }
}
