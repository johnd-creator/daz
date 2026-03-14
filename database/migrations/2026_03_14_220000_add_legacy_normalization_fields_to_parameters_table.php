<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parameters', function (Blueprint $table) {
            $table->boolean('legacy_normalization_enabled')
                ->default(false)
                ->after('parameter_code');
            $table->text('legacy_normalize_formula')
                ->nullable()
                ->after('legacy_normalization_enabled');
            $table->boolean('legacy_maintenance_enabled')
                ->default(false)
                ->after('legacy_normalize_formula');
        });
    }

    public function down(): void
    {
        Schema::table('parameters', function (Blueprint $table) {
            $table->dropColumn([
                'legacy_normalization_enabled',
                'legacy_normalize_formula',
                'legacy_maintenance_enabled',
            ]);
        });
    }
};
