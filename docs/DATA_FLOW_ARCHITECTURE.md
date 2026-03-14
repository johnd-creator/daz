# Alur Data Dari Sensor-Collector ke Dashboard

## Context

Dokumentasi ini menjelaskan alur lengkap data dari sensor hardware (melalui sensor_collector) hingga ditampilkan di dashboard DAZ, termasuk semua database yang terlibat dalam proses tersebut.

---

## Arsitektur Data Flow

### Diagram Alur Data Lengkap

```
┌─────────────────────────┐
│   Sensor Hardware        │
│   (Beijer Box2Base)      │
│   IP: 172.16.201.132    │
│   Port: 502 (Modbus TCP)│
└───────────┬─────────────┘
            │
            │ Modbus TCP (setiap 5 detik)
            │ Membaca 14 parameter emisi
            ↓
┌─────────────────────────┐
│   sensor_collector.py   │
│   (Python Service)      │
│   SystemD Service       │
└───────────┬─────────────┘
            │
            │ INSERT (setiap 5 detik)
            ↓
┌─────────────────────────┐
│   PostgreSQL qdb        │ ◄─── DATABASE 1
│   Table: data_realtime  │      (Data Sensor Mentah)
│   - 1 detik/record      │
│   - High-frequency      │
└───────────┬─────────────┘
            │
            │ Laravel Job (setiap 5 menit)
            ↓
┌─────────────────────────┐
│   AggregateSensorData   │
│   (Background Job)      │
│   - Terapkan formula    │
│   - Hitung statistik    │
└───────────┬─────────────┘
            │
            │ Simpan hasil agregasi
            ↓
┌─────────────────────────┐
│   MariaDB das_laravel   │ ◄─── DATABASE 2
│   Table: sensor_data    │      (Data Aplikasi)
│   - 5 menit/record      │      (Data Terproses)
│   - Dengan formula      │
└───────────┬─────────────┘
            │
            │ API Call (GET /api/v1/dashboard/summary)
            ↓
┌─────────────────────────┐
│   Dashboard API         │
│   (Laravel Controller)  │
│   - Cache Redis 1 menit │
│   - Query PostgreSQL qdb│
└───────────┬─────────────┘
            │
            │ JSON Response
            ↓
┌─────────────────────────┐
│   Vue 3 Frontend        │
│   (Dashboard.vue)       │
│   - Polling 10 detik    │
│   - Display gauge charts│
└─────────────────────────┘
```

---

## Database yang Terlibat

### 1. **PostgreSQL `qdb`** (Database Utama Sensor)

**Peran:** Menyimpan data sensor mentah (raw data) dengan frekuensi tinggi

**Key Tables:**

#### `data_realtime` (Tabel Utama)
- **Deskripsi:** Data sensor mentah, setiap detik ada record baru
- **Field Penting:**
  - `parameter_code` - Kode parameter (SO2, NOx, O2, dll)
  - `stack_id` - ID cerobong/chimney (contoh: "1")
  - `value` - Nilai mentah dari sensor
  - `value_normalisasi` - Nilai setelah normalisasi
  - `value_correction` - Nilai setelah koreksi
  - `value_final` - Nilai akhir yang dipakai
  - `waktu` - Timestamp pembacaan

- **Index Penting:**
  ```sql
  CREATE INDEX idx_realtime_composite
  ON data_realtime(parameter_code, stack_id, waktu DESC);
  ```
  Index ini sangat kritis untuk performa query (100-1000x lebih cepat)

#### `data_5min` (Data Teragregasi)
- **Deskripsi:** Data yang sudah di-agregasi per 5 menit
- **Field:** `avg_value`, `min_value`, `max_value`, `count`, `waktu`
- **Tujuan:** Query lebih cepat untuk historical data

#### Materialized Views (View Terprekomputasi)
- `mv_hourly_avg` - Rata-rata per jam (untuk trending lama)
- `mv_daily_avg` - Rata-rata per hari (untuk reporting)
- `v_latest_data` - View untuk data terbaru (real-time dashboard)

**Koneksi:**
- Docker: `postgres-qdb:5432`
- Local: `localhost:8812`

---

### 2. **MariaDB `das_laravel`** (Database Aplikasi)

**Peran:** Menyimpan data aplikasi, konfigurasi, dan data yang sudah diproses

**Key Tables:**

#### `sensor_data` (Data 5-Menit Terproses)
- **Deskripsi:** Data agregasi 5 menit dengan formula applied
- **Field Penting:**
  - `parameter_code` - Kode parameter
  - `stack_id` - ID cerobong
  - `avg_value` - Rata-rata 5 menit
  - `min_value`, `max_value` - Min/max 5 menit
  - `count` - Jumlah data point
  - `waktu` - Timestamp interval
  - `sent_to_cems` - Flag terkirim ke CEMS
  - `sent_to_klhk` - Flag terkirim ke KLHK

- **Index Penting:**
  ```sql
  CREATE INDEX idx_sensor_data_composite
  ON sensor_data(parameter_code, stack_id, waktu DESC);
  ```

- **Unique Constraint:** Mencegah data duplikat untuk interval yang sama

#### `cerobongs` (Konfigurasi Cerobong)
- **Deskripsi:** Master data cerobong/chimney
- **Field:** `code`, `name`, `stack_id`, `status`, `maintenance_from`, `maintenance_to`
- **Hubungan:** Satu cerobong bisa punya banyak parameter

#### `parameters` (Definisi Parameter)
- **Deskripsi:** Master data parameter emisi dengan formula
- **Field Penting:**
  - `code` - Kode parameter (SO2, NOx, dll)
  - `name` - Nama parameter
  - `threshold` - Batas ambang (untuk alert)
  - `unit` - Unit pengukuran
  - `formula` - Formula koreksi (misalnya O2 reference)
  - `normalize`, `adjust`, `constant`, `correction` - Pipeline formula
  - `modbus_address` - Address Modbus sensor
  - `cerobong_id` - Foreign key ke cerobongs

#### `configs` (Konfigurasi Sistem)
- **Deskripsi:** Key-value storage untuk konfigurasi sistem
- **Contoh:** Interval pengiriman, URL CEMS, dll

#### Laravel System Tables
- `users` - User authentication
- `sessions` - Session management
- `jobs` - Queue jobs (Laravel Horizon)
- `failed_jobs` - Failed job tracking

**Koneksi:**
- Docker: `mariadb:3306`
- Local: `localhost:3306`

---

## Detail Setiap Tahap

### Tahap 1: Sensor Hardware → sensor_collector

**File:** `sensor_collector/modbus_collector.py`

**Proses:**
1. Koneksi ke Beijer Box2Base via Modbus TCP (IP: 172.16.201.132:502)
2. Baca 14 parameter emisi dari register 3100-3150
3. Konversi data Modbus (2 registers) ke FLOAT (32-bit IEEE 754)
4. INSERT langsung ke PostgreSQL qdb.data_realtime

**14 Parameter yang Dibaca:**
- SO2 (Register 3150) - mg/Nm³
- NOx (Register 3112) - mg/Nm³
- O2 (Register 3114) - %
- PM (Register 3100) - mg/Nm³
- Hg (Register 3106) - mg/Nm³
- CO2 (Register 3124) - %
- Laju_alir (Register 3102) - m³/s
- NO (Register 3108) - mg/Nm³
- NO2 (Register 3110) - mg/Nm³
- CO (Register 3126) - mg/Nm³
- Flow (Register 3102) - m/s
- Temp (Register 3122) - °C
- Humidity (Register 3104) - %
- Pressure (Register 3118) - kPa

**Frekuensi:** Setiap 5 detik (configurable)

**Service:** SystemD service dengan auto-restart

---

### Tahap 2: PostgreSQL qdb → Laravel Job

**File:** `app/Jobs/AggregateSensorData.php`

**Proses:**
1. Trigger oleh Laravel Schedule setiap 5 menit
2. Query data mentah dari PostgreSQL qdb.data_realtime (5 menit terakhir)
3. Terapkan formula evaluation pipeline:
   - **Normalize** - Terapkan formula normalisasi
   - **Adjust** - Kalikan dengan faktor adjust
   - **Constant** - Tambah konstanta offset
   - **Correction** - Terapkan koreksi (misalnya O2 reference)

4. Hitung statistik: `avg`, `min`, `max`, `count`
5. Simpan ke MariaDB das_laravel.sensor_data

**Formula Pipeline:**
```php
$value = $rawValue;
$value = applyNormalize($value);      // Normalisasi
$value = applyAdjust($value);         // Faktor adjust
$value = applyConstant($value);       // Tambah konstanta
$value = applyCorrection($value);     // Koreksi kontekstual
```

**Contoh Koreksi O2:**
```php
// Correction formula untuk SO2 dengan O2 reference
$corrected = $rawValue * ((21 - $O2_ref) / (21 - $O2_measured));
```

---

### Tahap 3: Laravel Job → Eksternal

**File:** `app/Jobs/SendDataToCEMS.php`

**Proses:**
1. Trigger setelah AggregateSensorData selesai
2. Ambil data dari MariaDB sensor_data
3. Format sesuai spesifikasi CEMS (KLHK)
4. Kirim via HTTP POST ke external CEMS endpoint
5. Update flag `sent_to_cems` dan `sent_to_klhk`

**Tujuan:** Sistem monitoring lingkungan KLHK

---

### Tahap 4: Database → Dashboard API

**File:** `app/Http/Controllers/Api/V1/DashboardController.php`

**API Endpoints:**

1. **`GET /api/v1/dashboard/summary`** (Main endpoint)
   - Query: PostgreSQL qdb untuk data terbaru
   - Method: `DISTINCT ON (stack_id, parameter_code)` untuk avoid duplicates
   - Cache: Redis 1 menit
   - Return: Overview data untuk semua cerobongs

2. **`GET /api/v1/dashboard/realtime`**
   - Query: PostgreSQL qdb.data_realtime
   - Cache: Redis 1 menit
   - Return: Real-time readings

3. **`GET /api/v1/dashboard/status`**
   - Query: MariaDB untuk threshold checking
   - Cache: Redis 5 menit
   - Return: System health & alerts

4. **`GET /api/v1/dashboard/raw`**
   - Query: PostgreSQL qdb untuk raw vs corrected comparison
   - Return: Data mentah vs data terkoreksi

**Query Contoh (summary endpoint):**
```php
DB::connection('pgsql_qdb')
    ->table('data_realtime')
    ->selectRaw('DISTINCT ON (stack_id, parameter_code)
                 stack_id, parameter_code, value_final, waktu')
    ->whereIn('stack_id', $stackIds)
    ->whereIn('parameter_code', $parameters)
    ->orderBy('stack_id')
    ->orderBy('parameter_code')
    ->orderBy('waktu', 'desc')
    ->get();
```

**Optimasi:** Menggunakan composite index untuk query 100-1000x lebih cepat

---

### Tahap 5: Dashboard API → Vue 3 Frontend

**File:** `resources/js/composables/useDashboard.ts`

**Proses:**
1. Composable `useDashboard()` fetch data dari `/api/v1/dashboard/summary`
2. State reactive dengan `loading`, `error`, `summary`
3. Polling setiap 10 detik (optimized dari 5 detik)
4. Data di-render di `Dashboard.vue`

**Component Hierarchy:**
```
Dashboard.vue
└── CerobongGrid.vue (per cerobong)
    └── GaugeParameterCard.vue (per parameter)
        └── ApexChart (radialBar gauge)
```

**Polling Flow:**
```javascript
const refreshAll = async () => {
    await refresh();  // Fetch from /api/v1/dashboard/summary
    refreshTrigger.value++;  // Trigger child components update
};

usePolling(refreshAll, 10000);  // 10 seconds
```

---

## Ringkasan Database

| Database | Peran | Tabel Utama | Frekuensi Data |
|----------|------|-------------|----------------|
| **PostgreSQL qdb** | Raw sensor data | `data_realtime`, `data_5min` | 1 detik/record |
| **MariaDB das_laravel** | Application data | `sensor_data`, `cerobongs`, `parameters` | 5 menit/record |

**Hubungan Antar Database:**
- Linked via `stack_id` dan `parameter_code`
- PostgreSQL = Source of truth untuk raw data
- MariaDB = Processed data untuk aplikasi & external systems

---

## Performa & Optimasi

### Composite Index (Critical)
```sql
-- PostgreSQL qdb
CREATE INDEX idx_realtime_composite
ON data_realtime(parameter_code, stack_id, waktu DESC);

-- MariaDB das_laravel
CREATE INDEX idx_sensor_data_composite
ON sensor_data(parameter_code, stack_id, waktu DESC);
```

**Impact:** 100-1000x query performance improvement

### Caching Strategy
- Real-time data: 1 menit Redis cache
- Status data: 5 menit Redis cache
- Sparkline data: 5 menit cache per stack_id

### Polling Optimization
- Dashboard: 10 detik (50% reduction dari 5 detik)
- Menggunakan composable pattern untuk efficient state management

---

## File Penting

**Sensor Collector:**
- `sensor_collector/modbus_collector.py` - Main collector
- `sensor_collector/config.yaml` - Configuration
- `sensor_collector/sensor_collector.service` - SystemD service

**Backend (Laravel):**
- `app/Jobs/AggregateSensorData.php` - Aggregation job
- `app/Jobs/SendDataToCEMS.php` - CEMS sender job
- `app/Http/Controllers/Api/V1/DashboardController.php` - Dashboard API
- `routes/api.php` - API routes

**Frontend (Vue 3):**
- `resources/js/pages/Dashboard.vue` - Dashboard page
- `resources/js/composables/useDashboard.ts` - Data fetching composable
- `resources/js/components/dashboard/CerobongGrid.vue` - Cerobong grid
- `resources/js/components/dashboard/GaugeParameterCard.vue` - Parameter card

**Database:**
- `docker/sql/init-postgres.sql` - PostgreSQL qdb initialization
- `database/migrations/2026_03_07_051853_create_sensor_data_table.php` - sensor_data table
- `database/migrations/2026_03_07_133000_create_optimized_indexes_for_postgresql_qdb.php` - Composite indexes
- `database/migrations/2026_03_07_133100_create_materialized_views_for_performance.php` - Materialized views

---

## Monitoring & Debugging

**Cek sensor_collector:**
```bash
sudo systemctl status sensor_collector
journalctl -u sensor_collector -f
tail -f sensor_collector/logs/collector.log
```

**Cek Laravel Jobs:**
```bash
docker compose -f docker-compose.app.yml exec daz-app php artisan horizon:status
docker compose -f docker-compose.app.yml logs -f daz-horizon
```

**Cek Database:**
```bash
# PostgreSQL qdb - data mentah terbaru
docker compose -f docker-compose.data.yml exec postgres-qdb psql -U admin -d qdb -c \
  "SELECT parameter_code, stack_id, value_final, waktu FROM data_realtime ORDER BY waktu DESC LIMIT 10;"

# MariaDB - data teragregasi
docker compose -f docker-compose.data.yml exec mariadb mysql -u root -proot das_laravel -e \
  "SELECT parameter_code, stack_id, avg_value, waktu FROM sensor_data ORDER BY waktu DESC LIMIT 10;"
```

**Cek Redis Cache:**
```bash
docker compose -f docker-compose.data.yml exec redis redis-cli
> KEYS dashboard:*
> GET dashboard:summary
> TTL dashboard:summary
```

---

## Kesimpulan

Alur data dari sensor ke dashboard melibatkan:

1. **2 Database:**
   - PostgreSQL qdb (raw sensor data, high-frequency)
   - MariaDB das_laravel (application data, processed data)

2. **5 Tahap Proses:**
   - Sensor Hardware → sensor_collector (Modbus TCP)
   - sensor_collector → PostgreSQL qdb (INSERT setiap 5 detik)
   - PostgreSQL qdb → Laravel Job → MariaDB (agregasi 5 menit)
   - Database → Dashboard API (dengan caching)
   - Dashboard API → Vue 3 Frontend (polling 10 detik)

3. **Background Jobs:**
   - AggregateSensorData (formula evaluation + statistik)
   - SendDataToCEMS (kirim ke external KLHK)

4. **Optimasi Performa:**
   - Composite indexes (100-1000x faster queries)
   - Redis caching (reduce database load)
   - Materialized views (pre-computed aggregations)
   - Efficient polling (10-second interval)

Arsitektur ini dirancang untuk menangani high-frequency sensor data sambil menjaga performa dashboard tetap cepat dan responsive.
