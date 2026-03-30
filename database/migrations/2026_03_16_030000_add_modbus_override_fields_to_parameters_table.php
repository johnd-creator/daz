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
        Schema::table('parameters', function (Blueprint $table) {
            $table->string('modbus_word_order', 20)->nullable()->after('modbus_register_type');
            $table->string('modbus_byte_order', 20)->nullable()->after('modbus_word_order');
            $table->integer('modbus_address_base')->nullable()->after('modbus_byte_order');
            $table->boolean('modbus_zero_based')->nullable()->after('modbus_address_base');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parameters', function (Blueprint $table) {
            $table->dropColumn([
                'modbus_word_order',
                'modbus_byte_order',
                'modbus_address_base',
                'modbus_zero_based',
            ]);
        });
    }
};
