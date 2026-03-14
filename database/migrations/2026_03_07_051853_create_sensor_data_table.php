<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // ==================================================
        // TABLE: sensor_data (Processed Sensor Data)
        // ==================================================
        // KONSEP: Tabel ini menyimpan data sensor yang sudah di-agregasi
        // Berbeda dengan data_realtime di PostgreSQL yang mentah,
        // tabel ini berisi data yang sudah di-process (5-minutely)
        //
        // Data flow:
        //   Sensor → PostgreSQL qdb.data_realtime (mentah)
        //   → Laravel Job agregasi per 5 menit
        //   → simpan ke MariaDB sensor_data (ini)
        //   → Dashboard ambil dari sini (lebih cepat!)
        //
        // Kenapa perlu?
        //   - Query ke PostgreSQL langsung bisa lambat jika data banyak
        //   - Data di sini sudah pre-aggregated, jadi lebih cepat
        //   - Bisa ditambah index tambahan untuk query spesifik
        // ==================================================

        Schema::create('sensor_data', function (Blueprint $table) {
            $table->id();

            // Parameter code: SO2, NOx, O2, dll
            // KONSEP: Join ke parameters.code
            $table->string('parameter_code', 20)->comment('Kode parameter');

            // Stack ID: ID cerobong
            // KONSEP: Join ke cerobongs.stack_id
            $table->string('stack_id', 10)->comment('Stack ID cerobong');

            // Average value: Nilai rata-rata 5 menit
            $table->decimal('avg_value', 20, 10)->comment('Nilai rata-rata');

            // Min/Max value: Nilai min & max dalam 5 menit
            $table->decimal('min_value', 20, 10)->nullable()->comment('Nilai minimum');
            $table->decimal('max_value', 20, 10)->nullable()->comment('Nilai maksimum');

            // Count: Jumlah data point dalam 5 menit
            // KONSEP: Biasanya 60 data (1 detik × 60 detik) atau sesuai interval sensor
            $table->integer('count')->comment('Jumlah data point');

            // Timestamp: Waktu awal interval 5 menit
            $table->timestamp('waktu')->comment('Waktu pengukuran');

            // Sent to CEMS: Apakah data sudah dikirim ke CEMS?
            $table->boolean('sent_to_cems')
                ->default(false)
                ->comment('Sudah dikirim ke CEMS?');

            // Sent to KLHK: Status pengiriman ke KLHK
            // KONSEP: Bisa: null, 'pending', 'sent', 'failed'
            $table->string('sent_to_klhk', 20)->nullable()->comment('Status pengiriman ke KLHK');

            $table->timestamps();

            // ==================================================
            // UNIQUE CONSTRAINT: Prevent duplicate data
            // ==================================================
            // KONSEP: Pastikan tidak ada duplicate data untuk interval yang sama
            // Contoh: Jangan ada 2 baris untuk SO2, stack 1, jam 10:00
            $table->unique(['parameter_code', 'stack_id', 'waktu'], 'unique_sensor_data');

            // ==================================================
            // COMPOSITE INDEX: Paling penting untuk performance!
            // ==================================================
            // KONSEP: Index ini akan mempercepat query trending
            // Query: "WHERE parameter='SO2' AND stack_id='1' AND waktu BETWEEN X AND Y"
            // Tanpa index: Full table scan → LAMBAT
            // Dengan index: Direct seek → CEPAT (100-1000x faster!)
            $table->index(['parameter_code', 'stack_id', 'waktu'], 'idx_sensor_data_composite');

            // Index tambahan untuk query lain
            $table->index(['stack_id', 'waktu'], 'idx_sensor_data_stack_waktu');
            $table->index(['parameter_code', 'waktu'], 'idx_sensor_data_param_waktu');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sensor_data');
    }
};
