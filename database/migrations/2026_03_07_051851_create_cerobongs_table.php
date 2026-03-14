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
        // TABLE: cerobongs (Chimneys/Stacks)
        // ==================================================
        // KONSEP: Tabel ini menyimpan data cerobong/chimney
        // Cerobong adalah struktur tempat gas buang keluar dari boiler
        // Setiap cerobong memiliki sensor yang memantau parameter emisi
        //
        // Data flow:
        //   Sensor → data_realtime (PostgreSQL qdb) → Ditag dengan stack_id
        //   Frontend → Pilih cerobong → Filter data by stack_id
        // ==================================================

        Schema::create('cerobongs', function (Blueprint $table) {
            $table->id();

            // Code: Kode unik cerobong (e.g., "CB001", "CB002")
            // KONSEP: Code untuk reference di sistem lain (CEMS, KLHK)
            $table->string('code', 50)->unique()->comment('Kode unik cerobong');

            // Name: Nama cerobong (e.g., "Cerobong Unit 1", "Cerobong Unit 2")
            $table->string('name', 255)->comment('Nama cerobong');

            // Stack ID: ID yang digunakan di PostgreSQL qdb
            // KONSEP: Ini foreign key ke data_realtime.stack_id di PostgreSQL
            // Penting untuk menghubungkan data sensor ke cerobong yang benar
            $table->string('stack_id', 10)->unique()->comment('Stack ID di PostgreSQL qdb');

            // Status: Status cerobong (active, maintenance, broken)
            // KONSEP: Jika maintenance, data sensor akan di-set ke default
            $table->enum('status', ['active', 'maintenance', 'broken'])
                ->default('active')
                ->comment('Status operasi cerobong');

            // Send to KLHK: Apakah data dari cerobong ini dikirim ke KLHK?
            $table->boolean('send_to_klhk')
                ->default(true)
                ->comment('Kirim data ke KLHK?');

            // Maintenance period: Jika status = maintenance, set periode
            $table->timestamp('maintenance_from')->nullable()->comment('Mulai maintenance');
            $table->timestamp('maintenance_to')->nullable()->comment('Selesai maintenance');

            // Description: Keterangan tambahan
            $table->text('description')->nullable()->comment('Deskripsi cerobong');

            $table->timestamps();

            // ==================================================
            // INDEXES untuk query cepat
            // ==================================================
            // Index untuk query berdasarkan stack_id (sering digunakan)
            $table->index('stack_id');

            // Index untuk query berdasarkan status
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cerobongs');
    }
};
