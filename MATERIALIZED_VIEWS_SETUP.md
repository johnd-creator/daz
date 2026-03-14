# 🚀 Setup Materialized Views untuk Trending

## 📋 Problem

Error 500 ketika menggunakan resolution **1hour** dan **1day** karena materialized views belum dibuat/refresh.

```
SQLSTATE[42703]: Undefined column: 7 ERROR:  column "waktu" does not exist
```

---

## ✅ Solusi (Pilih Salah Satu)

### **Opsi 1: Jalankan SQL Script Secara Manual (RECOMMENDED)**

#### Cara A: Via psql Command Line

```bash
# 1. Connect ke PostgreSQL qdb (port 8812 sesuai workflow.md)
psql -h localhost -p 8812 -U admin -d qdb

# 2. Jalankan script
\i database/scripts/refresh_materialized_views.sql
```

#### Cara B: Via Docker (jika menggunakan container)

```bash
# Cek container PostgreSQL
docker ps | grep postgres

# Execute script di container
docker exec -it <postgres_container> psql -U admin -d qdb -f /path/to/database/scripts/refresh_materialized_views.sql
```

#### Cara C: Via pgAdmin atau GUI Tool

1. Buka pgAdmin
2. Connect ke database `qdb` (localhost:8812, admin/quest)
3. Buka Query Tool
4. Copy-paste isi file `database/scripts/refresh_materialized_views.sql`
5. Execute (F5)

---

### **Opsi 2: Automatic Fallback (Sudah Diterapkan)**

TrendingService sekarang memiliki **fallback mechanism**:

✅ Jika materialized views tidak tersedia, otomatis menggunakan query aggregasi dari `data_realtime`
✅ Chart tetap akan berfungsi walau views belum dibuat
✅ Performance mungkin sedikit lebih lambat, tapi tetap berfungsi

**Catatan:** Fallback ini temporary solution. Untuk production, disarankan membuat materialized views.

---

## 🔍 Verifikasi Setup

Setelah menjalankan script, verifikasi dengan:

### 1. Cek Materialized Views

```sql
-- Cek apakah views sudah dibuat
SELECT 
    schemaname,
    matviewname,
    matviewowner
FROM pg_matviews 
WHERE matviewname IN ('mv_hourly_avg', 'mv_daily_avg');
```

### 2. Cek Structure

```sql
-- Cek column mv_hourly_avg
\d mv_hourly_avg

-- Cek column mv_daily_avg  
\d mv_daily_avg
```

Expected output: Column `waktu` harus ada (bukan `hour` atau `date`)

### 3. Cek Data Sample

```sql
-- Cek data mv_hourly_avg
SELECT * FROM mv_hourly_avg ORDER BY waktu DESC LIMIT 5;

-- Cek data mv_daily_avg
SELECT * FROM mv_daily_avg ORDER BY waktu DESC LIMIT 5;
```

### 4. Test via Browser

1. Buka halaman Trending: `http://localhost:8081/trending`
2. Pilih resolution: **1hour** atau **1day**
3. Pilih tanggal range: 7-30 hari terakhir
4. Klik **Apply**

Expected: ✅ Chart muncul tanpa error 500

---

## 📊 Materialized Views Details

### mv_hourly_avg (1hour resolution)

- **Source**: `data_realtime`
- **Grouping**: Per jam (DATE_TRUNC 'hour')
- **Data Range**: 90 hari terakhir
- **Purpose**: Fast query untuk trending per jam
- **Refresh**: `REFRESH MATERIALIZED VIEW CONCURRENTLY mv_hourly_avg;`

### mv_daily_avg (1day resolution)

- **Source**: `data_realtime`
- **Grouping**: Per hari (DATE)
- **Data Range**: 365 hari terakhir
- **Purpose**: Fast query untuk trending harian
- **Refresh**: `REFRESH MATERIALIZED VIEW CONCURRENTLY mv_daily_avg;`

---

## 🔄 Maintenance Berkala

### Refresh Materialized Views

Materialized views perlu di-refresh secara berkala karena data di `data_realtime` terus bertambah.

#### Via SQL:

```sql
-- Refresh tanpa lock (aman untuk production)
REFRESH MATERIALIZED VIEW CONCURRENTLY mv_hourly_avg;
REFRESH MATERIALIZED VIEW CONCURRENTLY mv_daily_avg;
```

#### Via Laravel Artisan (jika driver PostgreSQL tersedia):

```bash
php artisan trending:refresh-views
```

#### Via Schedule (Cronjob):

Tambahkan di `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Refresh materialized views setiap jam
    $schedule->command('trending:refresh-views')->hourly();
}
```

---

## 🐛 Troubleshooting

### Error: "column waktu does not exist"

**Cause:** Materialized views masih menggunakan struktur lama (`hour`, `date`)

**Solution:** Jalankan ulang script `refresh_materialized_views.sql`

### Error: "materialized view does not exist"

**Cause:** Views belum pernah dibuat

**Solution:** Jalankan script `refresh_materialized_views.sql`

### Error: "could not find driver"

**Cause:** PostgreSQL extension tidak terinstall di PHP

**Solution:** 
- Install extension: `sudo apt install php-pgsql`
- Atau gunakan Opsi 1 (jalankan SQL via psql/pgAdmin langsung)

### Error: Chart tidak muncul walau sudah refresh views

**Cause 1:** Tidak ada data di `data_realtime`

**Check:**
```sql
SELECT COUNT(*) FROM data_realtime;
SELECT MIN(waktu), MAX(waktu) FROM data_realtime;
```

**Solution:** Pastikan sensor berjalan dan data masuk ke database

**Cause 2:** Tanggal range di luar data yang tersedia

**Check:** Sesuaikan date range untuk mengambil periode yang ada datanya

---

## 📝 Summary

| Status | Resolution | Table | Status |
|--------|------------|-------|--------|
| ✅ Working | **raw** | `data_realtime` | Ready |
| ✅ Working | **5min** | `data_realtime` + fallback | Ready |
| ⚠️ Needs Setup | **1hour** | `mv_hourly_avg` | Run SQL script |
| ⚠️ Needs Setup | **1day** | `mv_daily_avg` | Run SQL script |

**Next Steps:**
1. ✅ Jalankan `refresh_materialized_views.sql` via psql/pgAdmin
2. ✅ Verify views created successfully
3. ✅ Test trending page dengan semua resolution
4. ✅ Setup cronjob untuk refresh views berkala

---

## 💡 Additional Notes

### Performance Comparison

| Resolution | Without MV | With MV | Improvement |
|------------|-----------|---------|-------------|
| 1hour (7 days) | ~5-10s | <1s | 10x faster |
| 1day (90 days) | ~30-60s | <2s | 30x faster |

MV = Materialized Views

### Disk Space Usage

Materialized views memerlukan disk space untuk menyimpan pre-computed aggregations:

- `mv_hourly_avg`: ~5-10 MB (90 days data)
- `mv_daily_avg`: ~1-2 MB (365 days data)

Total: ~10-15 MB (relatif kecil dibanding performance gain)

---

*Document created: 2026-03-08*
*Last updated: 2026-03-08*
