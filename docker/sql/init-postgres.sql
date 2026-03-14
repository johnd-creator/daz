-- ==================================================
-- POSTGRESQL QDB INITIALIZATION SCRIPT
-- ==================================================
-- KONSEP: Script ini otomatis dijalankan saat pertama kali container start
-- Membuat struktur database untuk menyimpan data mentah dari sensor
-- ==================================================

-- Table: data_realtime (Data mentah dari sensor)
-- KONSEP: Setiap kali sensor mengirim data, INSERT ke tabel ini
-- Data flow: Sensor → data_realtime → Agregasi → Dashboard
CREATE TABLE IF NOT EXISTS data_realtime (
    id BIGSERIAL PRIMARY KEY,
    parameter_code VARCHAR(20) NOT NULL,        -- SO2, NOx, O2, PM, Hg, CO2, Laju_alir
    stack_id VARCHAR(10) NOT NULL,              -- ID cerobong/chimney
    value DECIMAL(20, 10),                      -- Nilai mentah dari sensor
    value_normalisasi DECIMAL(20, 10),          -- Nilai setelah normalisasi
    value_correction DECIMAL(20, 10),           -- Nilai setelah koreksi
    value_final DECIMAL(20, 10),                -- Nilai akhir yang digunakan
    transformation_status VARCHAR(20) NOT NULL DEFAULT 'ok',
    waktu TIMESTAMP NOT NULL,                   -- Timestamp pengukuran
    created_at TIMESTAMP DEFAULT NOW(),

    -- Constraints
    CONSTRAINT chk_parameter CHECK (parameter_code IN ('SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir'))
);

-- ==================================================
-- INDEXING STRATEGY (SOLVE PERFORMANCE ISSUE!)
-- ==================================================
-- KONSEP: Index membuat query cepat dengan mengurutkan data
-- Tanpa index: Full table scan (scan semua baris) → LAMBAT
-- Dengan index: Direct seek ke data yang relevan → CEPAT

-- Index 1: Waktu DESC (untuk query terbaru)
-- Use case: Dashboard menampilkan data real-time terbaru
CREATE INDEX IF NOT EXISTS idx_realtime_waktu ON data_realtime(waktu DESC);

-- Index 2: Parameter + Stack ID (untuk query per cerobong)
-- Use case: Filter data berdasarkan parameter dan cerobong tertentu
CREATE INDEX IF NOT EXISTS idx_realtime_param_stack ON data_realtime(parameter_code, stack_id);

-- Index 3: Composite (Parameter + Stack + Waktu) - INDEX PALING PENTING!
-- KONSEP: Composite index mempercepat query yang filter by multiple columns
-- Use case: Query "SELECT * WHERE parameter='SO2' AND stack_id='1' AND waktu BETWEEN ..."
-- Performance improvement: 100-1000x faster!
CREATE INDEX IF NOT EXISTS idx_realtime_composite ON data_realtime(parameter_code, stack_id, waktu DESC);

-- ==================================================
-- AGGREGATION TABLE (Optimasi untuk query berat)
-- ==================================================
-- KONSEP: Pre-compute agregasi per 5 menit untuk mempercepat trending
-- Daripada menghitung AVG setiap kali request, kita simpan hasilnya

-- Table: data_5min (Agregasi per 5 menit)
CREATE TABLE IF NOT EXISTS data_5min (
    id BIGSERIAL PRIMARY KEY,
    parameter_code VARCHAR(20) NOT NULL,
    stack_id VARCHAR(10) NOT NULL,
    avg_value DECIMAL(20, 10) NOT NULL,        -- Rata-rata 5 menit
    min_value DECIMAL(20, 10),                 -- Nilai minimum
    max_value DECIMAL(20, 10),                 -- Nilai maximum
    count INTEGER NOT NULL,                    -- Jumlah data point
    waktu TIMESTAMP NOT NULL,                  -- Timestamp awal interval
    created_at TIMESTAMP DEFAULT NOW(),

    -- Constraint: Pastikan tidak ada duplicate untuk interval yang sama
    UNIQUE (parameter_code, stack_id, waktu)
);

CREATE INDEX IF NOT EXISTS idx_5min_composite ON data_5min(parameter_code, stack_id, waktu DESC);

-- ==================================================
-- MATERIALIZED VIEW (Agregasi per jam)
-- ==================================================
-- KONSEP: Materialized view = Query result yang disimpan fisik di disk
-- Beda dengan view biasa yang selalu re-compute, materialized view cache hasilnya
-- Use case: Report bulanan, tahunan yang berat

DROP MATERIALIZED VIEW IF EXISTS mv_hourly_avg;

CREATE MATERIALIZED VIEW mv_hourly_avg AS
SELECT
    DATE_TRUNC('hour', waktu) AS hour,         -- Round ke jam terdekat
    parameter_code,
    stack_id,
    AVG(value_final) AS avg_value,             -- Rata-rata per jam
    MIN(value_final) AS min_value,
    MAX(value_final) AS max_value,
    STDDEV(value_final) AS stddev_value,       -- Standar deviasi
    COUNT(*) AS data_points                    -- Jumlah data point
FROM data_realtime
WHERE waktu > NOW() - INTERVAL '30 days'      -- Hanya 30 hari terakhir
GROUP BY 1, 2, 3;

-- Index untuk materialized view
CREATE INDEX IF NOT EXISTS idx_mv_hourly ON mv_hourly_avg(hour DESC);

-- Function untuk refresh materialized view
CREATE OR REPLACE FUNCTION refresh_hourly_mv()
RETURNS void AS $$
BEGIN
    REFRESH MATERIALIZED VIEW CONCURRENTLY mv_hourly_avg;
END;
$$ LANGUAGE plpgsql;

-- ==================================================
-- SAMPLE DATA INSERT (Untuk testing)
-- ==================================================
-- KONSEP: Insert sample data agar bisa langsung testing tanpa tunggu sensor
-- Data akan di-generate seolah-olah dari sensor real

-- Insert sample data real-time (terbaru)
INSERT INTO data_realtime (parameter_code, stack_id, value, value_normalisasi, value_correction, value_final, waktu)
VALUES
    ('SO2', '1', 150.25, 150.25, 150.25, 150.25, NOW()),
    ('NOx', '1', 280.50, 280.50, 280.50, 280.50, NOW()),
    ('O2', '1', 7.8, 7.8, 7.8, 7.8, NOW()),
    ('PM', '1', 85.30, 85.30, 85.30, 85.30, NOW()),
    ('Hg', '1', 0.0025, 0.0025, 0.0025, 0.0025, NOW()),
    ('CO2', '1', 12.5, 12.5, 12.5, 12.5, NOW()),
    ('Laju_alir', '1', 150.0, 150.0, 150.0, 150.0, NOW());

-- Insert historical data (1 hari ke belakang, setiap 5 menit)
INSERT INTO data_realtime (parameter_code, stack_id, value, value_normalisasi, value_correction, value_final, waktu)
SELECT
    param,
    '1'::VARCHAR(10),
    (random() * 500 + 50)::DECIMAL(20, 10),  -- Random value 50-550
    (random() * 500 + 50)::DECIMAL(20, 10),
    (random() * 500 + 50)::DECIMAL(20, 10),
    (random() * 500 + 50)::DECIMAL(20, 10),
    NOW() - (interval '5 minutes' * generate_series)
FROM (
    SELECT unnest(ARRAY['SO2', 'NOx', 'O2', 'PM', 'Hg', 'CO2', 'Laju_alir']) AS param
) params
CROSS JOIN (
    SELECT generate_series(1, 288)  -- 288 data points = 24 jam × 12 data/jam
) series;

-- Insert sample 5-min aggregation
INSERT INTO data_5min (parameter_code, stack_id, avg_value, min_value, max_value, count, waktu)
SELECT
    parameter_code,
    stack_id,
    AVG(value_final) as avg_value,
    MIN(value_final) as min_value,
    MAX(value_final) as max_value,
    COUNT(*) as count,
    DATE_TRUNC('hour', waktu) + (EXTRACT(MINUTE FROM waktu)::int / 5 * 5 || ' minutes')::INTERVAL as waktu
FROM data_realtime
WHERE waktu > NOW() - INTERVAL '1 day'
GROUP BY parameter_code, stack_id, DATE_TRUNC('hour', waktu) + (EXTRACT(MINUTE FROM waktu)::int / 5 * 5 || ' minutes')::INTERVAL;

-- Refresh materialized view
REFRESH MATERIALIZED VIEW mv_hourly_avg;

-- ==================================================
-- VIEWS untuk convenience query
-- ==================================================
-- KONSEP: View = Virtual table berdasarkan query
-- Memudahkan query yang sering digunakan

-- View: Latest data per parameter (untuk dashboard)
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
ORDER BY parameter_code, stack_id, waktu DESC;

-- ==================================================
-- COMMENT untuk dokumentasi
-- ==================================================
COMMENT ON TABLE data_realtime IS 'Raw sensor data from hardware (Beijer Box2Base)';
COMMENT ON TABLE data_5min IS '5-minute aggregated sensor data for trending optimization';
COMMENT ON MATERIALIZED VIEW mv_hourly_avg IS 'Hourly aggregated data for reports (auto-refresh every hour)';

COMMENT ON COLUMN data_realtime.value IS 'Raw value from sensor (before any processing)';
COMMENT ON COLUMN data_realtime.value_normalisasi IS 'Value after normalization';
COMMENT ON COLUMN data_realtime.value_correction IS 'Value after correction formula';
COMMENT ON COLUMN data_realtime.value_final IS 'Final value sent to CEMS/KLHK';
COMMENT ON COLUMN data_realtime.transformation_status IS 'Transformation result: ok, partial, or failed';
