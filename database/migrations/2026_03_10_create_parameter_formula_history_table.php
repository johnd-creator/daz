<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create parameter_formula_history table.
     *
     * KONSEP: Audit trail untuk semua perubahan formula parameter.
     * Use case:
     * - Track siapa yang mengubah formula dan kapan
     * - Rollback ke versi sebelumnya jika ada kesalahan
     * - Compliance dan audit requirements
     * - Trending analisis perubahan formula over time
     */
    public function up(): void
    {
        Schema::create('parameter_formula_history', function (Blueprint $table) {
            $table->id();

            // Foreign key ke parameters table
            $table->foreignId('parameter_id')
                ->constrained()
                ->onDelete('cascade')
                ->comment('Parameter yang diubah');

            // User yang melakukan perubahan (optional jika diubah oleh system)
            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->onDelete('set null')
                ->comment('User yang melakukan perubahan');

            // Formula values sebelum perubahan (OLD values)
            $table->text('normalize')
                ->nullable()
                ->comment('Formula normalisasi (old value)');

            $table->text('adjust')
                ->nullable()
                ->comment('Formula adjustment (old value)');

            $table->decimal('constant', 20, 10)
                ->nullable()
                ->comment('Konstanta (old value)');

            $table->boolean('correction')
                ->nullable()
                ->comment('Correction flag (old value)');

            $table->text('formula')
                ->nullable()
                ->comment('Formula koreksi (old value)');

            // Optional: Alasan perubahan
            $table->string('change_reason')
                ->nullable()
                ->comment('Alasan perubahan (user input)');

            // Audit metadata
            $table->string('ip_address', 45)
                ->nullable()
                ->comment('IP address user yang melakukan perubahan');

            $table->string('user_agent')
                ->nullable()
                ->comment('Browser/client user agent');

            $table->timestamps();

            // Indexes untuk query performance
            $table->index(['parameter_id', 'created_at'], 'idx_param_history_time');
            $table->index('user_id', 'idx_param_history_user');
            $table->index('created_at', 'idx_param_history_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parameter_formula_history');
    }
};
