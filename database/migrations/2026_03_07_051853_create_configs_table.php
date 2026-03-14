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
        // TABLE: configs (System Configuration)
        // ==================================================
        // KONSEP: Tabel ini menyimpan konfigurasi sistem secara key-value
        // Flexible: Bisa tambah config baru tanpa ubah schema
        //
        // Use case:
        //   - KLHK API credentials
        //   - CEMS server URL
        //   - Interval pengiriman data
        //   - Telegram bot token
        //   - dll.
        //
        // Data flow:
        //   Laravel → Baca config dari sini → Gunakan di aplikasi
        // ==================================================

        Schema::create('configs', function (Blueprint $table) {
            $table->id();

            // Key: Nama konfigurasi (unique)
            // Contoh: "klhk_url", "cems_url", "telegram_token", "interval_minutes"
            $table->string('key', 255)->unique()->comment('Nama konfigurasi');

            // Value: Nilai konfigurasi (TEXT untuk flexibility)
            // KONSEP: TEXT karena bisa berisi string, number, JSON, dll
            // Tipe data ditentikan oleh application layer
            $table->text('value')->comment('Nilai konfigurasi');

            // Description: Keterangan config (untuk documentation)
            $table->text('description')->nullable()->comment('Deskripsi konfigurasi');

            // Type: Tipe data (string, integer, boolean, json)
            // KONSEP: Membantu application layer untuk parse value
            $table->string('type', 20)->default('string')->comment('Tipe data');

            // Group: Pengelompokan config (optional)
            // Contoh: "klhk", "cems", "telegram", "sensor"
            $table->string('group', 50)->nullable()->comment('Group konfigurasi');

            // Is encrypted: Apakah value di-encrypt?
            // KONSEP: Untuk sensitive data seperti password, token
            $table->boolean('is_encrypted')->default(false)->comment('Apakah di-encrypt?');

            $table->timestamps();

            // ==================================================
            // INDEXES untuk query cepat
            // ==================================================
            // Index untuk query by group
            $table->index('group');

            // Index untuk query by key (sering digunakan)
            $table->index('key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configs');
    }
};
