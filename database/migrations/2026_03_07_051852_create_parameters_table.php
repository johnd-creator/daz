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
        // TABLE: parameters (Emision Parameters)
        // ==================================================
        // KONSEP: Tabel ini menyimpan definisi parameter emisi
        // Parameter adalah jenis polutan yang dipantau (SO2, NOx, dll)
        //
        // Data flow:
        //   Config → Tentukan parameter apa saja yang dipantau
        //   Sensor → Kirim data untuk setiap parameter
        //   Dashboard → Tampilkan semua parameter dalam satu cerobong
        // ==================================================

        Schema::create('parameters', function (Blueprint $table) {
            $table->id();

            // Code: Kode parameter (e.g., "SO2", "NOx", "O2")
            // KONSEP: Code ini harus sama dengan parameter_code di PostgreSQL qdb
            // Penting untuk join antara config dan data sensor
            $table->string('code', 50)->unique()->comment('Kode parameter (SO2, NOx, dll)');

            // Name: Nama lengkap parameter
            $table->string('name', 255)->comment('Nama parameter');

            // Threshold: Baku mutu (ambang batas)
            // KONSEP: Nilai maksimum yang diperbolehkan
            // Jika value > 2x threshold → set ke maintenance
            $table->decimal('threshold', 20, 10)->comment('Baku mutu (ambang batas)');

            // Unit: Satuan pengukuran
            $table->string('unit', 20)->comment('Satuan (mg/Nm³, %, dll)');

            // Formula: Rumus koreksi/adjustment
            // KONSEP: Rumus untuk mengkoreksi nilai mentah sensor
            // Contoh: "SO2 * 0.8 + 5" → Kalau sensor baca 100, jadi 85
            // Catatan: Di sistem lama pakai eval(), di sistem baru harus pakai safe parser
            $table->text('formula')->nullable()->comment('Rumus koreksi (hati-hati dengan eval())');

            // Status: Parameter aktif atau tidak
            $table->enum('status', ['active', 'inactive'])
                ->default('active')
                ->comment('Status parameter');

            // Foreign key ke cerobongs
            // KONSEP: Setiap parameter terikat ke satu cerobong
            // Satu cerobong bisa punya banyak parameter (SO2, NOx, O2, ...)
            $table->foreignId('cerobong_id')
                ->constrained('cerobongs')
                ->onDelete('cascade')
                ->comment('Cerobong milik parameter');

            $table->timestamps();

            // ==================================================
            // INDEXES untuk query cepat
            // ==================================================
            // Composite index: cerobong + status (sering query bersama)
            $table->index(['cerobong_id', 'status']);

            // Index untuk query berdasarkan code
            $table->index('code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parameters');
    }
};
