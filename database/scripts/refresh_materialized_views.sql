-- ==================================================
-- REFRESH MATERIALIZED VIEWS FOR TRENDING
-- ==================================================
-- Cara 1: Via psql command line
-- ==================================================

-- Connect ke PostgreSQL qdb:
-- psql -h localhost -p 8812 -U admin -d qdb

-- Atau via Docker (jika menggunakan container):
-- docker exec -it <postgres_container> psql -U admin -d qdb

-- ==================================================
-- STEP 1: Drop existing views (jika ada)
-- ==================================================
DROP MATERIALIZED VIEW IF EXISTS mv_hourly_avg;
DROP MATERIALIZED VIEW IF EXISTS mv_daily_avg;

-- ==================================================
-- STEP 2: Create mv_hourly_avg (column 'waktu' bukan 'hour')
-- ==================================================
CREATE MATERIALIZED VIEW mv_hourly_avg AS
SELECT
    DATE_TRUNC('hour', waktu) AS waktu,
    parameter_code,
    stack_id,
    AVG(value_final) AS avg_value,
    MIN(value_final) AS min_value,
    MAX(value_final) AS max_value,
    STDDEV(value_final) AS stddev_value,
    COUNT(*) AS count
FROM data_realtime
WHERE waktu > NOW() - INTERVAL '90 days'
GROUP BY 1, 2, 3;

-- Create index untuk performance
CREATE INDEX idx_mv_hourly_composite ON mv_hourly_avg(waktu DESC, parameter_code, stack_id);

-- ==================================================
-- STEP 3: Create mv_daily_avg (column 'waktu' bukan 'date')
-- ==================================================
CREATE MATERIALIZED VIEW mv_daily_avg AS
SELECT
    DATE(waktu) AS waktu,
    parameter_code,
    stack_id,
    AVG(value_final) AS avg_value,
    MIN(value_final) AS min_value,
    MAX(value_final) AS max_value,
    STDDEV(value_final) AS stddev_value,
    COUNT(*) AS count
FROM data_realtime
WHERE waktu > NOW() - INTERVAL '365 days'
GROUP BY 1, 2, 3;

-- Create index untuk performance
CREATE INDEX idx_mv_daily_composite ON mv_daily_avg(waktu DESC, parameter_code, stack_id);

-- ==================================================
-- STEP 4: Analyze views untuk query optimization
-- ==================================================
ANALYZE mv_hourly_avg;
ANALYZE mv_daily_avg;

-- ==================================================
-- VERIFICATION: Cek hasil
-- ==================================================
-- Cek struktur mv_hourly_avg:
\d mv_hourly_avg

-- Cek struktur mv_daily_avg:
\d mv_daily_avg

-- Cek data sample:
SELECT * FROM mv_hourly_avg ORDER BY waktu DESC LIMIT 5;
SELECT * FROM mv_daily_avg ORDER BY waktu DESC LIMIT 5;

-- ==================================================
-- Cara Refresh Materialized Views (untuk maintenance berkala)
-- ==================================================
-- Refresh tanpa lock (untuk production):
-- REFRESH MATERIALIZED VIEW CONCURRENTLY mv_hourly_avg;
-- REFRESH MATERIALIZED VIEW CONCURRENTLY mv_daily_avg;

-- Refresh dengan lock (untuk maintenance):
-- REFRESH MATERIALIZED VIEW mv_hourly_avg;
-- REFRESH MATERIALIZED VIEW mv_daily_avg;
