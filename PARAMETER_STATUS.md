# Feature Parameter - Status & Testing Guide

## ✅ Backend Status: WORKING

### API Test Results:
```bash
# Test API endpoint
curl http://localhost:8081/api/v1/parameters | jq '.data | length'
# Output: 28 ✓

# Test specific endpoint
curl http://localhost:8081/api/v1/parameters/by-cerobong/1 | jq '.data | length'
# Output: 14 ✓
```

### Database Status:
- Total Parameters: **28**
- Total Cerobongs: **2**
- Parameters per cerobong: **14**

### Available API Endpoints:
- GET `/api/v1/parameters` - List all parameters
- GET `/api/v1/parameters/{id}` - Get detail
- PUT `/api/v1/parameters/{id}` - Update parameter
- GET `/api/v1/parameters/by-cerobong/{id}` - Filter by cerobong
- GET `/api/v1/parameters/active/by-cerobong/{id}` - Active parameters
- POST `/api/v1/parameters/{id}/test-formula` - Test formula
- POST `/api/v1/parameters/bulk-update-status` - Bulk update
- POST `/api/v1/parameters/{id}/duplicate` - Duplicate parameter

## 🔍 Frontend Testing

### Option 1: Browser Testing (Recommended)

1. **Login ke aplikasi:**
   ```
   URL: http://localhost:8081/login
   Email: john@d.co (or test@example.com)
   Password: (your password)
   ```

2. **Access halaman Parameters:**
   ```
   URL: http://localhost:8081/parameters
   ```

3. **Access test page (tanpa auth):**
   ```
   URL: http://localhost:8081/test-parameters
   ```

### Option 2: API Testing via cURL

```bash
# Get all parameters
curl http://localhost:8081/api/v1/parameters | jq

# Get specific parameter
curl http://localhost:8081/api/v1/parameters/1 | jq

# Update parameter (example)
curl -X PUT http://localhost:8081/api/v1/parameters/1 \
  -H "Content-Type: application/json" \
  -d '{
    "code": "SO2",
    "name": "Sulfur Dioxide",
    "threshold": 550.00,
    "unit": "mg/Nm³",
    "status": "active",
    "cerobong_id": 1,
    "normalize": "$value * 0.95",
    "color": "#FF0000"
  }' | jq
```

## 🐛 Troubleshooting

### Jika halaman Parameters masih 500:

1. **Check browser console:**
   - Buka http://localhost:8081/login
   - Login
   - Buka http://localhost:8081/parameters
   - Buka Developer Tools (F12) → Console
   - Lihat error JavaScript

2. **Check network tab:**
   - Developer Tools → Network
   - Lihat request ke `/api/v1/parameters`
   - Check response code dan data

3. **Clear cache:**
   ```bash
   docker compose exec daz-app php artisan config:clear
   docker compose exec daz-app php artisan route:clear
   docker compose exec daz-app php artisan view:clear
   docker compose exec daz-app php artisan cache:clear
   ```

### Expected Results:

Frontend seharusnya menampilkan:
- Tabel dengan 28 parameter
- Kolom: Code, Name, Cerobong, Threshold, Normalize, Adjust, Constant, Correction
- Tombol Edit untuk setiap parameter
- Dialog edit dengan form untuk update formula dan settings

## 📝 Next Steps:

1. ✅ Backend sudah working
2. ⏳ Frontend perlu ditest via browser untuk melihat error detail
3. ⏳ Jika ada error JavaScript, perlu fix import statements atau components

## 🎯 Files Created/Modified:

1. `app/Http/Controllers/Api/V1/ParameterController.php` - **NEW**
2. `app/Http/Requests/Api/V1/ParameterRequest.php` - **NEW**
3. `app/Http/Middleware/HandleInertiaRequests.php` - **MODIFIED**
4. `app/Http/Controllers/TestController.php` - **NEW** (for testing)
5. `routes/web.php` - **MODIFIED** (added test routes)
