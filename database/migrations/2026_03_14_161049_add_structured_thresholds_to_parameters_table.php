<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parameters', function (Blueprint $table) {
            $table->decimal('warning_threshold', 20, 10)->nullable()->after('threshold');
            $table->decimal('critical_threshold', 20, 10)->nullable()->after('warning_threshold');
            $table->decimal('maintenance_threshold', 20, 10)->nullable()->after('critical_threshold');
        });

        DB::table('parameters')
            ->select(['id', 'threshold'])
            ->orderBy('id')
            ->chunkById(100, function ($parameters): void {
                foreach ($parameters as $parameter) {
                    [$warningThreshold, $criticalThreshold, $maintenanceThreshold] = $this->extractThresholdValues($parameter->threshold);

                    DB::table('parameters')
                        ->where('id', $parameter->id)
                        ->update([
                            'warning_threshold' => $warningThreshold,
                            'critical_threshold' => $criticalThreshold,
                            'maintenance_threshold' => $maintenanceThreshold,
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('parameters', function (Blueprint $table) {
            $table->dropColumn([
                'warning_threshold',
                'critical_threshold',
                'maintenance_threshold',
            ]);
        });
    }

    private function extractThresholdValues(mixed $threshold): array
    {
        if ($threshold === null) {
            return [null, null, null];
        }

        if (is_numeric($threshold)) {
            return [null, (float) $threshold, null];
        }

        $decoded = json_decode((string) $threshold, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            return [null, null, null];
        }

        return [
            isset($decoded['warning']) && is_numeric($decoded['warning']) ? (float) $decoded['warning'] : null,
            isset($decoded['critical']) && is_numeric($decoded['critical']) ? (float) $decoded['critical'] : null,
            isset($decoded['maintenance']) && is_numeric($decoded['maintenance']) ? (float) $decoded['maintenance'] : null,
        ];
    }
};
