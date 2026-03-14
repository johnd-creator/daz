# DAZ - DAS Modernization with Laravel + Docker

## 📚 What is DAZ?

**DAZ** adalah modernisasi aplikasi **DAS (Data Acquisition System)** yang dibangun dengan:
- **Laravel 12.x** - Backend framework
- **Vue 3 + TypeScript** - Frontend framework
- **Docker Compose** - Container orchestration
- **PostgreSQL qdb** - Sensor raw data storage
- **MariaDB** - Application data storage
- **Redis** - Cache & Queue

## 🎯 Fokus Utama: Memahami Alur Data

Aplikasi ini dirancang untuk **demonstrasi dan pembelajaran** tentang:
1. ✅ **Dual Database Architecture** - Cara mengelola 2 database sekaligus
2. ✅ **Data Distribution** - Bagaimana data mengalir dari sensor ke dashboard
3. ✅ **Performance Optimization** - Mengapa sistem lama lambat & bagaimana memperbaikinya
4. ✅ **Indexing Strategy** - Power of database indexes (100-1000x faster!)

---

cd /home/john-d/Documents/Archive/daz
docker network create daz-shared-network
docker compose -f docker-compose.data.yml up -d
docker compose -f docker-compose.app.yml up -d

## ✅ Runtime Verification Runbook (Ordered Startup)

Gunakan urutan ini agar dashboard realtime tidak gagal saat polling:

```bash
# 0) Pastikan network ada
docker network create daz-shared-network || true

# 1) Start DATA stack dulu (postgres-qdb + sensor-collector)
docker compose -f docker-compose.data.yml up -d

# 2) Verifikasi DATA stack healthy
docker compose -f docker-compose.data.yml ps

# 3) Start APP stack (laravel + nginx + mariadb + redis + horizon)
docker compose -f docker-compose.app.yml up -d

# 4) Verifikasi APP stack healthy
docker compose -f docker-compose.app.yml ps

# 5) Cek endpoint dari dalam container app
docker exec daz-laravel php -r 'echo file_get_contents("http://daz-nginx/api/v1/dashboard/summary");'
docker exec daz-laravel php -r '$ctx=stream_context_create(["http"=>["ignore_errors"=>true]]); echo file_get_contents("http://daz-nginx/api/v1/dashboard/live", false, $ctx);'
```

Jika `postgres-qdb` belum running/healthy, endpoint `/api/v1/dashboard/live` akan masuk mode **degraded** (tetap 200, tanpa crash UI).
Jika host port `5432` bentrok dengan service lain, override port qdb:

```bash
export QDB_PORT=15432
docker compose -f docker-compose.data.yml up -d
```

## ✅ Frontend Runtime Mode (Static Build)

Project ini distandarkan ke mode static build untuk Docker (`public/build`):

```bash
npm run build
```

Jika perubahan frontend belum terlihat di browser, ulangi `npm run build` lalu hard refresh.

## ✅ Console Error Triage Policy

Error berikut biasanya **bukan** dari aplikasi:
- `content_script.js`
- `chrome-extension://...`
- `Could not establish connection. Receiving end does not exist`
- `createSMSG` dari extension background script

Untuk validasi error aplikasi:
1. Uji di Incognito tanpa extension, atau profile browser bersih.
2. Anggap error app-valid hanya jika origin-nya `localhost:8081`, asset `public/build`, atau endpoint `/api/v1/...`.
3. Cek log container (`daz-nginx`, `daz-laravel`) untuk konfirmasi server-side issue.



## 🏗️ Architecture Overview

```
┌─────────────────────────────────────────────────────────────────┐
│                    DATA FLOW ARCHITECTURE                       │
└─────────────────────────────────────────────────────────────────┘

[1] SENSOR HARDWARE (Beijer Box2Base @ 172.16.201.132)
      │
      │ Modbus TCP (Port 502)
      │
      ▼
[2] SENSOR GATEWAY (Python - Future Phase)
      │
      │ Read every 1 second
      │
      ▼
[3] POSTGRESQL QDB (Raw Sensor Data)
      │
      │ Table: data_realtime
      │ Columns: value, value_normalisasi, value_correction, value_final
      │
      │ ┌─────────────────────────────────────────────────────┐
      │ │ LARAVEL BACKGROUND JOB (Every 5 minutes)            │
      │ │ • Read data from PostgreSQL qdb                     │
      │ │ • Calculate AVG over 5 minutes                      │
      │ │ • Save to MariaDB sensor_data                       │
      │ └─────────────────────────────────────────────────────┘
      │
      ▼
[4] MARIADB (Processed Data)
      │
      │ Table: sensor_data (5-minutely aggregation)
      │ Table: cerobongs (chimney config)
      │ Table: parameters (parameter definition)
      │ Table: configs (system config)
      │
      ▼
[5] LARAVEL API
      │
      │ GET /api/v1/sensor/realtime/{stack_id}
      │ GET /api/v1/sensor/history
      │ GET /api/v1/trending/data
      │
      ▼
[6] VUE 3 FRONTEND (Dashboard)
      │
      │ • Display real-time data
      │ • Show trending charts
      │ • Export reports
      │
      ▼
[7] CEMS BRIDGE (Optional - Send to 192.168.198.22)
      │
      │ HTTP POST every 5 minutes
      │
      ▼
[8] KLHK API (Optional - Regulatory Reporting)
```

---

## 🐳 Docker Compose Services

### Services Overview

| Service | Description | Port | Purpose |
|---------|-------------|------|---------|
| **postgres-qdb** | PostgreSQL database | 5432 | Raw sensor data storage |
| **mariadb** | MariaDB database | 3306 | Application data (cerobong, parameter, etc.) |
| **redis** | Redis cache | 6379 | Cache & Queue |
| **daz-app** | Laravel application | - | API server & business logic |
| **daz-nginx** | Nginx web server | 80 | Reverse proxy & static files |
| **daz-horizon** | Laravel Horizon | - | Queue worker for background jobs |

### Why Multiple Databases?

**PostgreSQL qdb (Sensor Data):**
- ✅ Optimized for time-series data
- ✅ Stores raw sensor readings (every second/minute)
- ✅ Heavy insert load
- ✅ Used for aggregation only

**MariaDB (Application Data):**
- ✅ Optimized for relational queries
- ✅ Stores aggregated data (every 5 minutes)
- ✅ User management, configuration
- ✅ Fast read queries for dashboard

---

## 🚀 Quick Start

### Prerequisites

- Docker & Docker Compose installed
- Git installed

### Setup & Run

```bash
# 1. Masuk folder project
cd /home/john-d/Documents/Archive/daz

# 2. Pastikan network shared tersedia
docker network create daz-shared-network || true

# 3. Start data stack dulu (qdb + collector)
docker compose -f docker-compose.data.yml up -d

# 4. Start app stack
docker compose -f docker-compose.app.yml up -d

# 5. Verifikasi container
docker compose -f docker-compose.data.yml ps postgres-qdb sensor-collector
docker compose -f docker-compose.app.yml ps

# 6. Build frontend static assets (mode Docker)
npm run build

# 7. Akses aplikasi
# Open browser: http://localhost:8081
```

### Stop Services

```bash
# Stop all containers
docker compose -f docker-compose.app.yml down
docker compose -f docker-compose.data.yml down

# Stop & remove volumes (delete all data)
docker compose -f docker-compose.app.yml down -v
docker compose -f docker-compose.data.yml down -v
```

---

## 📊 Database Schema

### PostgreSQL qdb (Sensor Raw Data)

#### Table: `data_realtime`
```sql
-- Menyimpan data mentah dari sensor hardware
-- Insert: Setiap 1 detik (sesuai interval sensor)
-- Usage: Agregasi ke MariaDB setiap 5 menit

Columns:
- id BIGSERIAL
- parameter_code VARCHAR(20)     -- SO2, NOx, O2, PM, Hg, CO2, Laju_alir
- stack_id VARCHAR(10)           -- ID cerobong (1, 2, ...)
- value DECIMAL(20,10)           -- Nilai mentah
- value_normalisasi DECIMAL(20,10)
- value_correction DECIMAL(20,10)
- value_final DECIMAL(20,10)     -- Nilai akhir yang dipakai
- waktu TIMESTAMP                -- Waktu pengukuran

Index:
- idx_realtime_waktu (waktu DESC)
- idx_realtime_param_stack (parameter_code, stack_id)
- idx_realtime_composite (parameter_code, stack_id, waktu DESC) ⚡ PENTING!
```

#### Table: `data_5min`
```sql
-- Agregasi per 5 menit (pre-computed)
-- Insert: Setiap 5 menit oleh Laravel Job
-- Usage: Trending query (lebih cepat dari data_realtime)

Columns:
- parameter_code, stack_id
- avg_value, min_value, max_value
- count (jumlah data point)
- waktu (timestamp awal interval)
```

#### Materialized View: `mv_hourly_avg`
```sql
-- Agregasi per jam (pre-computed & cached)
-- Refresh: Setiap jam
-- Usage: Report bulanan/tahunan (super cepat!)

Columns:
- hour (rounded to hour)
- parameter_code, stack_id
- avg_value, min_value, max_value
- stddev_value
```

### MariaDB (Application Data)

#### Table: `cerobongs`
```sql
-- Konfigurasi cerobong/chimney
-- Relasi: Satu cerobong punya banyak parameter

Columns:
- id, code (CB001), name, stack_id
- status (active/maintenance/broken)
- send_to_klhk (boolean)
- maintenance_from, maintenance_to
```

#### Table: `parameters`
```sql
-- Definisi parameter emisi
-- Relasi: Banyak parameter milik satu cerobong

Columns:
- id, code (SO2), name, threshold, unit
- formula (rumus koreksi)
- status (active/inactive)
- cerobong_id (foreign key)
```

#### Table: `sensor_data`
```sql
-- Data sensor yang sudah di-agregasi (5-minutely)
-- Insert: Dari PostgreSQL qdb setiap 5 menit
-- Usage: Query dashboard & trending

Columns:
- id, parameter_code, stack_id
- avg_value, min_value, max_value
- count, waktu
- sent_to_cems (boolean)
- sent_to_klhk (pending/sent/failed)

Index:
- idx_sensor_data_composite (parameter_code, stack_id, waktu DESC) ⚡ PENTING!
```

#### Table: `configs`
```sql
-- Konfigurasi sistem (key-value)
-- Flexible: Bisa tambah config baru tanpa ubah schema

Columns:
- id, key, value, description
- type (string/integer/boolean/json)
- group (klhk/cems/sensor/notification)
- is_encrypted (boolean)
```

---

## ⚡ Performance Optimization Strategy

### Problem: Sistem Lama Sangat Lambat!

**Root Cause:** Missing composite index on MySQL `data` table

```sql
-- SISTEM LAMA (Tanpa Index)
SELECT * FROM data
WHERE parameter = 'SO2'      → Full table scan: 4.5M rows
AND cerobong_id = 1          → Filter lagi
AND waktu BETWEEN ...        → Filter lagi
ORDER BY waktu DESC          → Sort 4.5M rows
Result: 10+ detik ⏰

-- SISTEM BARU (Dengan Index)
SELECT * FROM sensor_data
WHERE parameter_code = 'SO2' → Direct index seek ⚡
AND stack_id = '1'           → Direct index seek
AND waktu BETWEEN ...        → Index range scan
ORDER BY waktu DESC          → Sudah sorted by index
Result: < 0.1 detik ⚡⚡⚡
```

**Performance Improvement: 100-1000x faster!**

### Index Strategy

**Composite Index (Most Important):**
```sql
CREATE INDEX idx_sensor_data_composite
ON sensor_data(parameter_code, stack_id, waktu DESC);
```

**Why This Works:**
- Query filter by `parameter_code` → Use index
- Query filter by `stack_id` → Use index
- Query filter by `waktu` → Use index
- Query sort by `waktu DESC` → Already sorted!
- Result: **No full table scan, direct data access**

### Materialized Views

**Problem:** Query agregasi berat (AVG, MIN, MAX, STDDEV) untuk report bulanan

**Solution:** Pre-compute & cache hasilnya

```sql
-- Tanpa Materialized View
SELECT AVG(value_final)
FROM data_realtime
WHERE waktu > NOW() - INTERVAL '30 days'
GROUP BY DATE_TRUNC('day', waktu)
-- Result: 5+ detik (scan millions of rows)

-- Dengan Materialized View
SELECT * FROM mv_hourly_avg
WHERE hour > NOW() - INTERVAL '30 days'
-- Result: < 0.1 detik (data already pre-computed!)
```

---

## 🔌 API Endpoints

### Sensor Data

```bash
# Get latest real-time data
GET /api/v1/sensor/realtime/{stack_id}
Response: {
  "SO2": {"value": 150.25, "waktu": "2026-03-07 12:00:00"},
  "NOx": {"value": 280.50, "waktu": "2026-03-07 12:00:00"},
  ...
}

# Get historical data
GET /api/v1/sensor/history?stack_id=1&parameters=SO2,NOx&from=2026-03-01&to=2026-03-07
Response: [
  {"parameter": "SO2", "value": 150.25, "waktu": "2026-03-07 12:00:00"},
  {"parameter": "SO2", "value": 148.30, "waktu": "2026-03-07 11:55:00"},
  ...
]

# Get trending data (optimized query)
GET /api/v1/trending/data?stack_id=1&parameters=SO2,NOx&from=2026-03-01&to=2026-03-07&resolution=5min
Response: {
  "SO2": [150.25, 148.30, 152.10, ...],
  "timestamps": ["2026-03-07 12:00:00", "2026-03-07 11:55:00", ...]
}
```

---

## 📝 Development Guide

### Membuat API Endpoint Baru

```bash
# 1. Buat controller
php artisan make:controller SensorController

# 2. Buat route
# routes/api.php
Route::get('/sensor/realtime/{stack_id}', [SensorController::class, 'realtime']);

# 3. Implement di controller
public function realtime($stack_id) {
    // Query PostgreSQL qdb
    $data = DB::connection('pgsql_qdb')
        ->table('data_realtime')
        ->where('stack_id', $stack_id)
        ->orderBy('waktu', 'desc')
        ->limit(7)
        ->get();

    return response()->json($data);
}
```

### Query ke Dual Database

```php
// Query ke PostgreSQL qdb (sensor raw data)
$sensorData = DB::connection('pgsql_qdb')
    ->table('data_realtime')
    ->where('parameter_code', 'SO2')
    ->avg('value_final');

// Query ke MariaDB (application data)
$cerobong = Cerobong::where('stack_id', '1')->first();
$parameters = Parameter::where('cerobong_id', $cerobong->id)->get();

// Query ke MariaDB (aggregated sensor data)
$trendingData = SensorData::where('parameter_code', 'SO2')
    ->where('stack_id', '1')
    ->whereBetween('waktu', [$from, $to])
    ->orderBy('waktu')
    ->get();
```

---

## 🧪 Testing & Debugging

### Test Connection ke Databases

```bash
# Test PostgreSQL qdb
docker-compose exec postgres-qdb psql -U admin -d qdb -c "SELECT * FROM data_realtime LIMIT 5;"

# Test MariaDB
docker-compose exec mariadb mysql -u daz_user -pdaz_pass das_laravel -e "SELECT * FROM cerobongs;"

# Test Redis
docker-compose exec redis redis-cli ping

# Test Laravel
docker-compose exec daz-app php artisan tinker
>>> DB::connection('pgsql_qdb')->table('data_realtime')->count();
=> 2016
```

### View Logs

```bash
# Laravel logs
docker-compose logs -f daz-app

# Nginx logs
docker-compose logs -f daz-nginx

# PostgreSQL logs
docker-compose logs -f postgres-qdb
```

---

## 📖 Learning Resources

### Concepts to Master

1. **Dual Database Architecture**
   - When to use multiple databases
   - How to manage connections
   - Data synchronization strategy

2. **Database Indexing**
   - B-tree indexes
   - Composite indexes
   - Index cardinality
   - Query optimization

3. **Data Aggregation**
   - Time-series data aggregation
   - Materialized views
   - Pre-computation strategies

4. **Background Jobs**
   - Laravel Queues
   - Job chaining
   - Error handling & retries

5. **Caching Strategies**
   - Redis cache
   - Cache invalidation
   - Query result caching

---

## 🤝 Contributing

Ini adalah project untuk pembelajaran, jadi:
- ✅ Eksperimen dengan code
- ✅ Break things & fix them
- ✅ Ask questions
- ✅ Share knowledge

---

## 📝 TODO (Future Phases)

- [ ] **Phase 1**: Sensor Gateway (Python Modbus client)
- [ ] **Phase 2**: Laravel API (in progress)
- [ ] **Phase 3**: Vue 3 Frontend
- [ ] **Phase 4**: Background Jobs (Aggregation)
- [ ] **Phase 5**: CEMS Bridge
- [ ] **Phase 6**: Deployment to Ubuntu

---

## 📞 Support

Kalau ada pertanyaan atau error:
1. Cek logs: `docker-compose logs -f [service-name]`
2. Cek database: Connect via psql/mysql client
3. Baca dokumentasi Laravel: https://laravel.com/docs

**Happy Learning! 🚀**
