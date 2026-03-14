<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::connection('pgsql_qdb')->statement(
            'ALTER TABLE data_realtime
                ALTER COLUMN value_final DROP NOT NULL'
        );

        DB::connection('pgsql_qdb')->statement(
            "ALTER TABLE data_realtime
                ADD COLUMN IF NOT EXISTS transformation_status VARCHAR(20) NOT NULL DEFAULT 'ok'"
        );

        DB::connection('pgsql_qdb')->statement(
            "UPDATE data_realtime
                SET transformation_status = 'ok'
              WHERE transformation_status IS NULL"
        );

        DB::connection('pgsql_qdb')->statement(
            'CREATE INDEX IF NOT EXISTS idx_realtime_stack_status_waktu
                ON data_realtime(stack_id, transformation_status, waktu DESC)'
        );

        DB::connection('pgsql_qdb')->statement('DROP VIEW IF EXISTS v_latest_data');
        DB::connection('pgsql_qdb')->statement('
            CREATE OR REPLACE VIEW v_latest_data AS
            SELECT DISTINCT ON (parameter_code, stack_id)
                parameter_code,
                stack_id,
                value,
                value_normalisasi,
                value_correction,
                value_final,
                transformation_status,
                waktu
            FROM data_realtime
            ORDER BY parameter_code, stack_id, waktu DESC
        ');
    }

    public function down(): void
    {
        DB::connection('pgsql_qdb')->statement('DROP VIEW IF EXISTS v_latest_data');
        DB::connection('pgsql_qdb')->statement(
            'DROP INDEX IF EXISTS idx_realtime_stack_status_waktu'
        );
        DB::connection('pgsql_qdb')->statement(
            'ALTER TABLE data_realtime
                DROP COLUMN IF EXISTS transformation_status'
        );
        DB::connection('pgsql_qdb')->statement(
            'UPDATE data_realtime
                SET value_final = COALESCE(value_final, value_normalisasi, value)
              WHERE value_final IS NULL'
        );
        DB::connection('pgsql_qdb')->statement(
            'ALTER TABLE data_realtime
                ALTER COLUMN value_final SET NOT NULL'
        );

        DB::connection('pgsql_qdb')->statement('
            CREATE OR REPLACE VIEW v_latest_data AS
            SELECT DISTINCT ON (parameter_code, stack_id)
                parameter_code,
                stack_id,
                value,
                value_normalisasi,
                value_correction,
                value_final,
                waktu
            FROM data_realtime
            ORDER BY parameter_code, stack_id, waktu DESC
        ');
    }
};
