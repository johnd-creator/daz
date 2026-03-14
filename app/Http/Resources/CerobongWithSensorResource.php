<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

class CerobongWithSensorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'stack_id' => $this->stack_id,
            'status' => $this->status,
            'send_to_klhk' => $this->send_to_klhk,
            'maintenance_from' => $this->maintenance_from?->format('Y-m-d H:i:s'),
            'maintenance_to' => $this->maintenance_to?->format('Y-m-d H:i:s'),
            'is_under_maintenance' => $this->is_under_maintenance,
            'description' => $this->description,
            'parameters' => ParameterResource::collection($this->whenLoaded('parameters')),
            'latest_readings' => $this->when(
                $this->relationLoaded('parameters') || $request->route()->named('api.v1.dashboard.realtime'),
                fn () => $this->getLatestReadings()
            ),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function getLatestReadings(): array
    {
        $parameters = ['SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir'];

        // FIXED: Use DISTINCT ON to avoid loading all data into memory
        // Previous approach caused "zend_mm_heap corrupted" error with large datasets
        $data = DB::connection('pgsql_qdb')
            ->table('data_realtime')
            ->selectRaw('DISTINCT ON (parameter_code) parameter_code, value_final, waktu')
            ->where('stack_id', $this->stack_id)
            ->whereIn('parameter_code', $parameters)
            ->where('transformation_status', 'ok')
            ->whereNotNull('value_final')
            ->orderBy('parameter_code')
            ->orderBy('waktu', 'desc')
            ->get()
            ->keyBy('parameter_code');

        $readings = [];
        foreach ($parameters as $param) {
            if (isset($data[$param])) {
                $readings[$param] = [
                    'value' => $this->roundParameterValue($param, $data[$param]->value_final),
                    'waktu' => $data[$param]->waktu,
                ];
            } else {
                $readings[$param] = null;
            }
        }

        return $readings;
    }

    private function roundParameterValue(string $parameterCode, float $value): float
    {
        // Hg requires 4 decimal places, others use 2
        $decimals = $parameterCode === 'Hg' ? 4 : 2;

        return round($value, $decimals);
    }
}
