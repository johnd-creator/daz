<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1: Database Migration - Add Formula & Adjustment Fields to Parameters Table
     * ========================================================================
     * KONSEP: Menambahkan fields untuk formula normalisasi, adjustment, dan koreksi
     * sesuai dengan yang ada di sistem DAS lama.
     *
     * Fields yang ditambahkan:
     * - normalize: Formula normalisasi (text)
     * - correction: Flag apakah parameter dikoreksi (boolean)
     * - adjust: Formula adjustment (text)
     * - constant: Konstanta koreksi (decimal)
     * - color: Warna untuk UI (#hex)
     * - modbus_address: Alamat Modbus register
     * - modbus_datatype: Tipe data Modbus (unsign, float32)
     * - modbus_register_type: Tipe register (holding, input)
     * - parameter_code: Kode legacy (SO2, NOx, dll)
     *
     * @author: DAZ Development Team
     * @date: 2026-03-09
     */

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('parameters', function (Blueprint $table) {
            // ==================================================
            // FORMULA FIELDS
            // ==================================================
            // Normalize: Formula normalisasi yang diterapkan pertama kali
            // Contoh: "$value * 0.95" untuk mengkompensasi drift sensor
            $table->text('normalize')->nullable()->after('formula')
                ->comment('Formula normalisasi (contoh: $value * 0.95)');

            // Correction: Flag apakah parameter perlu dikoreksi
            // Jika true, gunakan formula correction
            $table->boolean('correction')->default(false)->after('normalize')
                ->comment('Apakah parameter perlu dikoreksi');

            // Adjust: Formula adjustment yang diterapkan setelah normalisasi
            // Contoh: "$value + 10" untuk menambah offset
            $table->text('adjust')->nullable()->after('correction')
                ->comment('Formula adjustment (contoh: $value + 10)');

            // Constant: Konstanta koreksi yang ditambahkan ke hasil
            // Contoh: 5.0 untuk menambah konstanta 5
            $table->decimal('constant', 20, 10)->nullable()->after('adjust')
                ->comment('Konstanta koreksi (numeric)');

            // ==================================================
            // UI CONFIGURATION FIELDS
            // ==================================================
            // Color: Warna untuk tampilan UI dashboard
            // Format: #RRGGBB (hex color)
            $table->string('color', 7)->nullable()->after('constant')
                ->comment('Warna untuk UI (#RRGGBB)');

            // ==================================================
            // MODBUS CONFIGURATION FIELDS
            // ==================================================
            // Modbus Address: Alamat register Modbus sensor
            // Contoh: "30001" untuk input register, "40001" untuk holding register
            $table->string('modbus_address', 20)->nullable()->after('color')
                ->comment('Alamat Modbus register (contoh: 30001)');

            // Modbus Data Type: Tipe data Modbus
            // Options: 'unsign' (Unsigned Decimal), 'float32' (Float 32-bit)
            $table->string('modbus_datatype', 20)->nullable()->after('modbus_address')
                ->comment('Tipe data Modbus (unsign, float32)');

            // Modbus Register Type: Tipe register Modbus
            // Options: 'holding' (Holding Register), 'input' (Input Register)
            $table->string('modbus_register_type', 20)->nullable()->after('modbus_datatype')
                ->comment('Tipe register (holding, input)');

            // ==================================================
            // LEGACY COMPATIBILITY
            // ==================================================
            // Parameter Code: Kode legacy untuk kompatibilitas dengan sistem lama
            // Ini adalah kode yang digunakan di PostgreSQL qdb (SO2, NOx, O2, dll)
            $table->string('parameter_code', 50)->nullable()->after('code')
                ->comment('Kode legacy untuk kompatibilitas (SO2, NOx, dll)');
        });

        // ==================================================
        // ADD INDEXES FOR PERFORMANCE
        // ==================================================
        Schema::table('parameters', function (Blueprint $table) {
            // Index untuk query berdasarkan parameter_code
            $table->index('parameter_code');

            // Composite index: parameter_code + cerobong_id untuk join cepat
            $table->index(['parameter_code', 'cerobong_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parameters', function (Blueprint $table) {
            $table->dropIndex(['parameter_code', 'cerobong_id']);
            $table->dropIndex(['parameter_code']);
            $table->dropColumn([
                'parameter_code',
                'modbus_register_type',
                'modbus_datatype',
                'modbus_address',
                'color',
                'constant',
                'adjust',
                'correction',
                'normalize',
            ]);
        });
    }
};
