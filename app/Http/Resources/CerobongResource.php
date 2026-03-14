<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CerobongResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'stack_id' => $this->stack_id,
            'description' => $this->description,
            'status' => $this->status,
            'send_to_klhk' => (bool) $this->send_to_klhk,
            'maintenance_from' => $this->maintenance_from?->format('Y-m-d'),
            'maintenance_to' => $this->maintenance_to?->format('Y-m-d'),
            'is_under_maintenance' => $this->is_under_maintenance,
            'parameters' => $this->whenLoaded('parameters', fn () => ParameterResource::collection($this->parameters)),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
