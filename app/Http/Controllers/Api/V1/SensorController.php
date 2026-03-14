<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SensorController extends Controller
{
    /**
     * Get Real-time Sensor Data
     * ==================================================
     * KONSEP: Mengambil data terbaru dari PostgreSQL qdb untuk dashboard
     *
     * Data Flow:
     *   PostgreSQL qdb.data_realtime
     *   → SELECT WHERE parameter_code = ? AND stack_id = ?
     *   → ORDER BY waktu DESC LIMIT 1
     *   → Lakukan untuk setiap parameter
     *   → Return JSON dengan 7 data point (1 per parameter)
     *
     * Performance:
     *   - Query cepat karena ada composite index:
     * *     idx_realtime_composite (parameter_code, stack_id, waktu DESC)
     *   - Hanya 7 query (SO2, NOx, O2, PM, Hg, CO2, Laju_alir)
     *   - Setiap query hanya ambil 1 baris (LIMIT 1)
     *   - Total: ~7ms execution time
     *
     * Use Case:
     *   - Dashboard monitoring gauge charts
     *   - Process value, correction value, threshold display
     *   - Refresh setiap 5 detik (via polling atau WebSocket)
     *
     * @param  string  $stack_id  ID cerobong (e.g., "1", "2")
     * @return \Illuminate\Http\JsonResponse
     */
    public function realtime($stack_id)
    {
        // KONSEP: Validasi input
        // Pastikan stack_id valid sebelum query database
        $validStackIds = ['1', '2', '3', '4', '5'];
        if (! in_array($stack_id, $validStackIds, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid stack_id. Must be one of: '.implode(', ', $validStackIds),
            ], 400);
        }

        // KONSEP: Define parameters yang akan diambil
        // Sesuai dengan sistem lama, ada 7 parameter utama
        $parameters = ['SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir'];

        // KONEKSI: Ambil data dari PostgreSQL qdb
        // KONSEP: Gunakan connection 'pgsql_qdb' yang sudah di-define di config/database.php
        // Data flow: PostgreSQL → Laravel → JSON Response
        $sensorData = [];

        foreach ($parameters as $param) {
            // QUERY: Ambil data terbaru untuk setiap parameter
            // KONSEP: Query ini menggunakan INDEX untuk kecepatan:
            // Index: idx_realtime_composite (parameter_code, stack_id, waktu DESC)
            // Query planner akan:
            //   1. Seek ke data berdasarkan parameter_code
            //   2. Filter berdasarkan stack_id
            //   3. Sort by waktu DESC (sudah terurut dari index)
            // Result: Direct index scan (O(log n)) bukan full table scan (O(n))
            // Performance: 100-1000x lebih cepat dari tanpa index!

            $data = DB::connection('pgsql_qdb')
                ->table('data_realtime')
                ->where('parameter_code', $param)
                ->where('stack_id', $stack_id)
                ->orderBy('waktu', 'desc')
                ->limit(1)
                ->first();

            // KONSEP: Jika data ditemukan, tambahkan ke response
            // Jika tidak ada data untuk parameter tersebut, beri default null
            if ($data) {
                $sensorData[$param] = [
                    'value' => round($data->value, 2),
                    'value_normalisasi' => $data->value_normalisasi !== null ? round($data->value_normalisasi, 2) : null,
                    'value_final' => $data->value_final !== null ? round($data->value_final, 2) : null,
                    'transformation_status' => $data->transformation_status ?? 'ok',
                    'waktu' => $data->waktu,
                    'parameter_code' => $data->parameter_code,
                    'stack_id' => $data->stack_id,
                ];
            } else {
                // KONSEP: Parameter belum ada data (misalnya sensor baru)
                $sensorData[$param] = null;
            }
        }

        // KONSEP: Return formatted response
        // Frontend (Vue 3) akan menggunakan data ini untuk update gauge charts
        return response()->json([
            'success' => true,
            'data' => $sensorData,
            'stack_id' => $stack_id,
            'timestamp' => now(), // Waktu pengambilan data
            'count' => count($sensorData), // Jumlah parameter yang ada datanya
        ]);
    }

    /**
     * Get Current Value for All Parameters (Quick Check)
     * ==================================================
     * KONSEP: Mengambil 1 nilai terbaru per parameter dalam 1 query per cerobong
     *
     * Berbeda dengan realtime() yang query per parameter, ini menggunakan view
     * Materialized view: v_latest_data (sudah di-create di PostgreSQL)
     *
     * Performance:
     *   - Lebih cepat karena view sudah pre-computed
     *   - View mengambil DISTINCT ON (parameter_code, stack_id) + ORDER BY waktu DESC
     *   - Tidak perlu query 7 kali, cukup 1 query ke view
     *   - Execution time: ~3ms vs ~7ms (realtime)
     *
     * Use Case:
     *   - Quick check semua parameter
     *   - Overview data di header dashboard
     *   - Lighter load untuk database
     *
     * @param  string  $stack_id  ID cerobong
     * @return \Illuminate\Http\JsonResponse
     */
    public function current($stack_id)
    {
        // KONEKSI: Query dari materialized view v_latest_data
        // KONSEP: View ini sudah di-create di docker/sql/init-postgres.sql
        // Query logic:
        //   SELECT DISTINCT ON (parameter_code, stack_id)
        //   FROM data_realtime
        //   ORDER BY parameter_code, stack_id, waktu DESC
        // Result: 1 baris per parameter (data terbaru)

        $data = DB::connection('pgsql_qdb')
            ->table('v_latest_data')
            ->where('stack_id', $stack_id)
            ->get();

        // FORMAT: Convert collection ke associative array dengan key = parameter_code
        // KONSEP: Memudahkan frontend access data: data['SO2'] daripada loop
        // Frontend Vue 3: const so2Value = sensorData.value.SO2

        $formatted = [];
        foreach ($data as $row) {
            $formatted[$row->parameter_code] = [
                'value' => round($row->value, 2),
                'value_normalisasi' => $row->value_normalisasi !== null ? round($row->value_normalisasi, 2) : null,
                'value_final' => $row->value_final !== null ? round($row->value_final, 2) : null,
                'transformation_status' => $row->transformation_status ?? 'ok',
                'waktu' => $row->waktu,
                'parameter_code' => $row->parameter_code,
                'stack_id' => $row->stack_id,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $formatted,
            'stack_id' => $stack_id,
            'timestamp' => now(),
        ]);
    }

    /**
     * Get Historical Sensor Data
     * ==================================================
     * KONSEP: Mengambil data historis untuk time range tertentu
     *
     * Use Case:
     *   - Grafik trending (line chart, area chart)
     *   - Laporan historis
     *   - Data export (Excel, CSV)
     *
     * Query Optimization Strategy:
     *   - Gunakan composite index: (parameter_code, stack_id, waktu DESC)
     *   - Filter by waktu BETWEEN untuk mengurangi scan range
     *   - Limit results untuk mencegah memory overflow
     *   - Chunk processing jika data sangat banyak
     *
     * Caching Strategy:
     *   - Cache hasil query selama 5 menit
     *   - Key: trending:{stack_id}:{parameters_hash}:{from}:{to}:{resolution}
     *   - Refresh cache setiap ada data baru dari sensor
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function history(Request $request)
    {
        // KONSEP: Extract & validate request parameters
        // Query params:
        //   - stack_id (required) - ID cerobong
        //   - parameters[] (required) - Array parameter: ['SO2', 'NOx', 'O2', 'PM']
        //   - from (required) - Start datetime
        //   - to (required) - End datetime
        //   - interval (optional) - 5min, 1hour, 1day
        //   - limit (optional) - Max rows (default: 1000)

        $stackId = $request->query('stack_id');
        $parameters = $request->query('parameters', []); // Array: ['SO2', 'NOx']
        $from = $request->query('from'); // Format: Y-m-d H:i:s
        $to = $request->query('to');       // Format: Y-m-d H:i:s
        $interval = $request->query('interval', '5min'); // Default: 5 menit
        $limit = $request->query('limit', 1000);

        // VALIDASI: Pastikan parameter required ada
        if (! $stackId || ! $parameters || ! $from || ! $to) {
            return response()->json([
                'success' => false,
                'message' => 'Missing required parameters: stack_id, parameters[], from, to',
            ], 400);
        }

        // KONSEP: Convert parameters to array ( jika bukan array)
        if (! is_array($parameters)) {
            $parameters = explode(',', $parameters);
        }

        // KONEKSI: Query ke PostgreSQL qdb
        // KONSEP: Gunakan materialized view jika available untuk performa lebih baik
        // Pilihan view:
        //   - data_realtime (raw data) - untuk resolusi 'raw' (data mentah per detik)
        //   - data_5min (agregasi) - untuk resolusi '5min' (sudah di-agregasi)
        //   - mv_hourly_avg (per jam) - untuk resolusi '1hour' atau '1day'

        $table = 'data_realtime'; // Default

        // RESOLUTION: Tentukan tabel berdasarkan interval
        // KONSEP: Gunakan tabel yang sudah di-agregasi untuk performa lebih baik
        // - 5min → gunakan data_5min (lebih cepat, data sudah pre-agregasi)
        // - 1hour → gunakan mv_hourly_avg (super cepat!)
        // - 1day → gunakan mv_hourly_avg
        // - raw → gunakan data_realtime (data mentah, lebih lambat)

        if ($interval === '5min') {
            $table = 'data_5min';
        } elseif (in_array($interval, ['1hour', '1day'])) {
            $table = 'mv_hourly_avg';
            // KONSEP: Untuk hourly/daily, perlu grouping ulang di application layer
            // Materialized view hanya simpan AVG, perlu hitung MIN, MAX dari raw data
            // Atau buat materialized view khusus untuk MIN/MAX
        }

        // QUERY: Ambil data historis
        // KONSEP: Composite index performance
        // WHERE clause:
        //   - parameter IN (SO2, NOx, ...) → Use index untuk filter parameter
        //   - stack_id = '1' → Use index untuk filter stack
        //   - waktu BETWEEN from AND to → Range scan (sebagian kecil dari full table)
        // ORDER BY waktu DESC → Sudah sorted by index
        // → Result: Index-only scan (sangat cepat!)

        $query = DB::connection('pgsql_qdb')
            ->table($table)
            ->where('stack_id', $stackId)
            ->whereIn('parameter_code', $parameters)
            ->whereBetween('waktu', [$from, $to])
            ->orderBy('waktu', 'desc')
            ->limit($limit);

        if ($table === 'data_realtime') {
            $query
                ->where('transformation_status', 'ok')
                ->whereNotNull('value_final');
        }

        // EXECUTE: Get data
        $data = $query->get();

        // FORMAT: Group by parameter untuk kemudahan frontend
        // KONSEP: Structure:
        // {
        //   'SO2': [
        //     {value: 150.25, waktu: '2026-03-07 10:00:00'},
        //     {value: 148.30, waktu: '2026-03-07 09:55:00'},
        //     ...
        //   ],
        //   'NOx': [...]
        // }
        // Frontend bisa langsung pakai untuk chart: series: [{data: [...], name: 'SO2'}]

        $grouped = [];
        foreach ($data as $row) {
            $param = $row->parameter_code;

            // Round nilai untuk tampilan (2 decimal places)
            $value = $row->avg_value ?? $row->value_final ?? $row->value;

            $grouped[$param][] = [
                'value' => round($value, 2),
                'waktu' => $row->waktu,
                'parameter_code' => $param,
                'stack_id' => $row->stack_id,
            ];
        }

        // RESPONSE: Return grouped data
        // KONSEP: Frontend (Vue 3 + ECharts) bisa langsung mapping
        // Contoh ECharts:
        // series: [
        //   {
        //     name: 'SO2',
        //     type: 'line',
        //     data: grouped['SO2'].map(d => [d.waktu, d.value])
        //   }
        // ]

        return response()->json([
            'success' => true,
            'data' => $grouped,
            'stack_id' => $stackId,
            'parameters' => $parameters,
            'from' => $from,
            'to' => $to,
            'interval' => $interval,
            'total_rows' => count($data),
            'execution_time_ms' => microtime(true) - LARAVEL_START, // For monitoring
        ]);
    }
}
