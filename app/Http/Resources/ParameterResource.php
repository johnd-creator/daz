<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParameterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'parameter_code' => $this->parameter_code, // Kode legacy
            'name' => $this->name,
            'threshold' => (string) $this->threshold, // Cast to string untuk precision
            'unit' => $this->unit,
            'formula' => $this->formula,
            'normalize' => $this->normalize,
            'correction' => (bool) $this->correction,
            'adjust' => $this->adjust,
            'constant' => $this->constant ? (string) $this->constant : null,
            'color' => $this->color,
            'modbus_address' => $this->modbus_address,
            'modbus_datatype' => $this->modbus_datatype,
            'modbus_register_type' => $this->modbus_register_type,
            'status' => $this->status,
            'cerobong_id' => $this->cerobong_id,
            'cerobong' => $this->whenLoaded('cerobong', fn () => $this->cerobong),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
