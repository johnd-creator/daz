# Testing Parameter Feature

## 1. Jalankan Docker Container
```bash
cd /home/john-d/Documents/Archive/daz
docker-compose up -d
```

## 2. Jalankan Migration & Seeder (jika belum)
```bash
docker-compose exec daz-app php artisan migrate:fresh --seed
```

## 3. Akses Halaman Parameters
Buka browser dan akses: `http://localhost/parameters`

Atau test API langsung:

### Test API Endpoints

#### 1. Get All Parameters
```bash
curl http://localhost/api/v1/parameters
```

#### 2. Get Parameters by Cerobong
```bash
curl http://localhost/api/v1/parameters/by-cerobong/1
```

#### 3. Get Active Parameters by Cerobong
```bash
curl http://localhost/api/v1/parameters/active/by-cerobong/1
```

#### 4. Test Formula
```bash
curl -X POST http://localhost/api/v1/parameters/1/test-formula \
  -H "Content-Type: application/json" \
  -d '{"value": 500, "context": {"O2": 7}}'
```

#### 5. Bulk Update Status
```bash
curl -X POST http://localhost/api/v1/parameters/bulk-update-status \
  -H "Content-Type: application/json" \
  -d '{"ids": [1,2,3], "status": "maintenance"}'
```

#### 6. Duplicate Parameter
```bash
curl -X POST http://localhost/api/v1/parameters/1/duplicate \
  -H "Content-Type: application/json" \
  -d '{"code": "SO2_COPY", "name": "Sulfur Dioxide Copy"}'
```

## 4. Testing via Frontend

1. Buka `http://localhost` dan login
2. Navigate ke `http://localhost/parameters`
3. Coba edit parameter dengan klik tombol "Edit"
4. Ubah formula/adjust/constant/color
5. Save dan check perubahannya

## 5. Expected Results

- Halaman Parameters menampilkan list semua parameter
- Tabel menampilkan: Code, Name, Cerobong, Threshold, Normalize, Adjust, Constant, Correction
- Tombol Edit membuka dialog untuk edit parameter
- Save berhasil tanpa error
- Data tersimpan ke database dan tampil di frontend setelah refresh

## Troubleshooting

### Jika API tidak accessible:
```bash
# Check container status
docker-compose ps

# Check logs
docker-compose logs -f daz-app
docker-compose logs -f daz-nginx

# Check routes
docker-compose exec daz-app php artisan route:list --path=parameters
```

### Jika data tidak muncul:
```bash
# Check database
docker-compose exec daz-app php artisan tinker
>>> \App\Models\Parameter::count();
>>> \App\Models\Parameter::with('cerobong')->get();
```

### Jika error 404:
```bash
# Clear cache
docker-compose exec daz-app php artisan config:clear
docker-compose exec daz-app php artisan route:clear
docker-compose exec daz-app php artisan cache:clear
```
