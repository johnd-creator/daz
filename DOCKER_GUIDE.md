# 🐳 DAZ Docker Guide

## 📚 Table of Contents
1. [Overview](#overview)
2. [Docker Architecture](#docker-architecture)
3. [Quick Start](#quick-start)
4. [Docker Services](#docker-services)
5. [Common Commands](#common-commands)
6. [Database Operations](#database-operations)
7. [Troubleshooting](#troubleshooting)
8. [Production Deployment](#production-deployment)

---

## 🎯 Overview

DAZ application uses **Docker Compose** for containerization with **6 services**:

```
┌─────────────────────────────────────────────────────────────┐
│                    Docker Network: daz-network              │
│                                                              │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐    │
│  │  PostgreSQL  │  │    MariaDB   │  │    Redis     │    │
│  │   (qdb)      │  │  (cems)     │  │  (Cache)     │    │
│  │  Port: 5432  │  │  Port: 3306  │  │  Port: 6379  │    │
│  └──────────────┘  └──────────────┘  └──────────────┘    │
│                                                              │
│  ┌──────────────┐  ┌──────────────┐                      │
│  │  daz-app     │  │  daz-horizon │                      │
│  │  (Laravel)   │  │  (Queue)     │                      │
│  └──────────────┘  └──────────────┘                      │
│         │                  │                                │
│  ┌──────────────────────────────────────┐                 │
│  │  daz-nginx                          │                 │
│  │  (Reverse Proxy)                    │                 │
│  │  Port: 80                           │                 │
│  └──────────────────────────────────────┘                 │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

---

## 🏗️ Docker Architecture

### **Technology Stack**

| Service | Image | Version | Purpose |
|---------|-------|---------|---------|
| **postgres-qdb** | postgres:16-alpine | 16 | Sensor raw data |
| **mariadb** | mariadb:11 | 11 | Application data |
| **redis** | redis:7-alpine | 7 | Cache & Queue |
| **daz-app** | Custom (PHP 8.4-FPM) | - | Laravel API |
| **daz-nginx** | nginx:alpine | - | Web Server |
| **daz-horizon** | Custom (PHP 8.4-FPM) | - | Queue Worker |

---

## 🚀 Quick Start

### **Prerequisites**
- Docker Engine 20.10+
- Docker Compose 2.0+
- 4GB RAM minimum
- 10GB disk space

### **First Time Setup**

```bash
# 1. Navigate to project directory
cd /path/to/daz

# 2. Start all containers (build & run)
docker compose up -d

# 3. Wait for containers to be healthy (~30-60 seconds)
docker compose ps

# Expected output:
# NAME              STATUS
# daz-postgres-qdb   Up (healthy)
# daz-mariadb        Up (healthy)
# daz-redis          Up (healthy)
# daz-laravel       Up (running)
# daz-nginx          Up (running)
# daz-horizon        Up (running)

# 4. Run database migrations
docker compose exec daz-app php artisan migrate

# 5. Seed database with sample data
docker compose exec daz-app php artisan db:seed

# 6. Access application
# Open browser: http://localhost

# API Endpoints:
# - http://localhost/api/v1/dashboard/summary
# - http://localhost/api/v1/sensor/realtime/1
# - http://localhost/api/v1/trending/data?stack_id=1&parameters[]=SO2&from=2026-03-01&to=2026-03-07
```

---

## 🐳 Docker Services

### **1. PostgreSQL qdb (Sensor Data)**

```yaml
Service: postgres-qdb
Image: postgres:16-alpine
Port: 5432
Database: qdb
User: admin / quest
```

**Purpose:** Menyimpan data mentah dari sensor hardware

**Connect:**
```bash
# Connect via Docker
docker compose exec postgres-qdb psql -U admin -d qdb

# Connect from host
psql -h localhost -p 5432 -U admin -d qdb

# Test query
SELECT * FROM data_realtime ORDER BY waktu DESC LIMIT 5;
```

---

### **2. MariaDB (Application Data)**

```yaml
Service: mariadb
Image: mariadb:11
Port: 3306
Database: das_laravel
User: root / daz_user
Password: root / daz_pass
```

**Purpose:** Menyimpan config aplikasi (cerobong, parameter, user)

**Connect:**
```bash
# Connect via Docker
docker compose exec mariadb mysql -u daz_user -pdaz_pass das_laravel

# Connect from host
mysql -h localhost -P 3306 -u daz_user -pdaz_pass das_laravel

# Test query
SELECT * FROM cerobongs;
SELECT * FROM parameters;
SELECT * FROM configs;
```

---

### **3. Redis (Cache & Queue)**

```yaml
Service: redis
Image: redis:7-alpine
Port: 6379
```

**Purpose:** Cache query results & queue background jobs

**Connect:**
```bash
# Connect via Docker
docker compose exec redis redis-cli

# Test connection
PING

# Check cache keys
KEYS trending:*

# Check queue
LRANGE queues:default:pending 0 -10
```

---

### **4. daz-app (Laravel API)**

```yaml
Service: daz-app
Image: Custom (PHP 8.4-FPM)
Working Dir: /var/www
```

**Purpose:** API server utama

**Logs:**
```bash
# View logs
docker compose logs -f daz-app

# Enter container shell
docker compose exec daz-app sh

# Run artisan command
docker compose exec daz-app php artisan tinker
```

---

### **5. daz-nginx (Web Server)**

```yaml
Service: daz-nginx
Image: nginx:alpine
Port: 80
```

**Purpose:** Reverse proxy untuk Laravel & static files

**Configuration:**
```nginx
location / {
    proxy_pass http://daz-app:9000;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
}

location ~ \.(js|css|png|jpg|jpeg|gif|ico|svg)$ {
    root /var/www/public;
    expires 1y;
    add_header Cache-Control "public, immutable";
}
```

---

### **6. daz-horizon (Queue Worker)**

```yaml
Service: daz-horizon
Command: php artisan horizon
```

**Purpose:** Process background jobs (aggregation, CEMS bridge)

**Logs:**
```bash
docker compose logs -f daz-horizon
```

---

## 🔧 Common Commands

### **Container Management**

```bash
# Start all containers
docker compose up -d

# Stop all containers
docker compose down

# Restart specific service
docker compose restart daz-app

# View logs (all services)
docker compose logs -f

# View logs (specific service)
docker compose logs -f daz-app

# Enter container shell
docker compose exec daz-app sh
```

### **Database Operations**

```bash
# Run migrations
docker compose exec daz-app php artisan migrate

# Fresh migration (WARNING: deletes all data!)
docker compose exec daz-app php artisan migrate:fresh

# Seed database
docker compose exec daz-app php artisan db:seed

# Tinker (Laravel REPL)
docker compose exec daz-app php artisan tinker

# Clear cache
docker compose exec daz-app php artisan cache:clear
docker compose exec daz-app php artisan config:clear
docker compose exec daz-app php artisan route:clear
docker compose exec daz-app php artisan view:clear
docker compose exec daz-app php artisan config:cache:clear
```

### **Queue Operations**

```bash
# Run queue worker (temporary)
docker compose exec daz-app php artisan queue:work

# Run Horizon (production queue worker)
docker compose restart daz-horizon

# Check queue status
docker compose exec daz-app php artisan queue:monitor

# Failed jobs
docker compose exec daz-app php artisan queue:failed
docker compose exec daz-app php artisan queue:retry all
```

### **Manual Jobs**

```bash
# Trigger data aggregation
docker compose exec daz-app php artisan daz:aggregate

# Send data to CEMS
docker compose exec daz-app php artisan daz:send-cems

# Sync cerobong config
docker compose exec daz-app php artisan daz:sync-cerobong

# Refresh materialized views
docker compose exec daz-app php artisan daz:refresh-mv
```

---

## 🗄️ Database Operations

### **PostgreSQL qdb**

```bash
# Backup database
docker compose exec postgres-qdb pg_dump -U admin qdb > backup_qdb_$(date +%Y%m%d).sql

# Restore database
docker compose exec -T postgres-qdb psql -U admin qdb < backup_qdb_20260307.sql

# Create database backup from container
docker compose exec postgres-qdb pg_dumpall -U admin > full_backup.sql

# Check table size
docker compose exec postgres-qdb psql -U admin -d qdb -c "
    SELECT 
        schemaname,
        tablename,
        pg_size_pretty(pg_total_relation_size(schemaname||'.'||tablename)) AS size
    FROM pg_tables
    WHERE schemaname = 'public'
    ORDER BY pg_total_relation_size(schemaname||'.'||tablename) DESC;
"

# Check indexes
docker compose exec postgres-qdb psql -U admin -d qdb -c "\di data_realtime"
```

### **MariaDB**

```bash
# Backup database
docker compose exec mariadb mysqldump -u daz_user -pdaz_pass das_laravel > backup_laravel_$(date +%Y%m%d).sql

# Restore database
docker compose exec -T mariadb mysql -u daz_user -pdaz_pass das_laravel < backup_laravel_20260307.sql

# Check table size
docker compose exec mariadb mysql -u daz_user -pdaz_pass das_laravel -e "
    SELECT 
        table_name AS 'Table',
        table_rows AS 'Rows',
        ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size (MB)'
    FROM information_schema.TABLES
    WHERE table_schema = 'das_laravel'
    ORDER BY (data_length + index_length) DESC;
"
```

### **Redis**

```bash
# Flush all cache
docker compose exec redis redis-cli FLUSHALL

# Check memory usage
docker compose exec redis redis-cli INFO memory

# Save backup
docker compose exec redis redis-cli SAVE

# Monitor commands in real-time
docker compose exec redis redis-cli MONITOR
```

---

## 🔍 Troubleshooting

### **Problem: Container tidak start**

**Symptom:** `docker compose ps` shows empty output

**Solution:**
```bash
# Check logs
docker compose logs

# Rebuild containers
docker compose down
docker compose up -d --build --force-recreate

# Check if ports are already in use
sudo netstat -tulpn | grep -E ':(3306|5432|6379|80)'

# Kill conflicting processes
sudo kill -9 <PID>
```

---

### **Problem: Database connection error**

**Symptom:** `SQLSTATE[HY000] [2002] Connection refused`

**Solution:**
```bash
# Check if database is healthy
docker compose ps

# Restart database
docker compose restart postgres-qdb mariadb redis

# Wait for healthy status
docker compose ps
# All should show "Up (healthy)"

# Test connection from app container
docker compose exec daz-app php artisan tinker
>>> DB::connection('pgsql_qdb')->getPdo();
=> PDO(...)

>>> DB::connection()->getPdo();
=> PDO(...)
```

---

### **Problem: Permission denied on storage**

**Symptom:** `mkdir(): Permission denied`

**Solution:**
```bash
# Fix permissions
docker compose exec daz-app chown -R www-data:www-data /var/www/storage
docker compose exec daz-app chmod -R 775 /var/www/storage

# Or rebuild containers
docker compose down
docker compose up -d --force-recreate
```

---

### **Problem: Queue jobs not processing**

**Symptom:** Jobs stuck in pending status

**Solution:**
```bash
# Check horizon status
docker compose logs -f daz-horizon

# Restart horizon
docker compose restart daz-horizon

# Or run queue worker manually
docker compose exec daz-app php artisan queue:work --tries=3 --timeout=180
```

---

### **Problem: Data tidak masuk ke dashboard**

**Symptom:** Dashboard menampilkan nilai kosong

**Solution:**
```bash
# 1. Cek data di PostgreSQL qdb
docker compose exec postgres-qdb psql -U admin -d qdb -c "
    SELECT * FROM data_realtime ORDER BY waktu DESC LIMIT 5;
"

# 2. Cek apakah agregasi sudah berjalan
docker compose exec daz-app php artisan daz:aggregate

# 3. Cek logs
docker compose logs -f daz-app
docker compose logs -f daz-horizon

# 4. Refresh materialized views
docker compose exec daz-app php artisan daz:refresh-mv
```

---

## 🚀 Production Deployment

### **Environment Variables**

Create `.env.production`:

```bash
# App Configuration
APP_NAME=DAZ
APP_ENV=production
APP_DEBUG=false
APP_KEY=your-generated-key-here
APP_URL=https://your-domain.com

# Database (MariaDB)
DB_CONNECTION=mysql
DB_HOST=mariadb
DB_PORT=3306
DATABASE=das_laravel
USERNAME=daz_user
PASSWORD=secure-random-password-here

# PostgreSQL qdb
DB_POSTGRES_HOST=postgres-qdb
DB_POSTGRES_PORT=5432
DB_POSTGRES_DATABASE=qdb
DB_POSTGRES_USER=admin
DB_POSTGRES_PASSWORD=secure-password-here

# Redis
REDIS_HOST=redis
REDIS_PASSWORD=null

# Cache
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

# CEMS
CEMS_URL=http://192.168.198.22/cems/sandbox/index.php
CLIENT_ID=your-client-id
SECRET_ID=your-secret-id
```

### **Production Build**

```bash
# Build for production
docker compose -f docker-compose.prod.yml build

# Start production containers
docker compose -f docker-compose.prod.yml up -d

# Run production commands
docker compose exec daz-app php artisan key:generate
docker compose exec daz-app php artisan migrate --force
docker compose exec daz-app php artisan db:seed --class=ProductionSeeder
docker compose exec daz-app php artisan config:cache
docker compose exec daz-app php artisan route:cache
docker compose exec daz-app php artisan view:cache
```

### **Security Checklist**

- [ ] Change all default passwords
- [ ] Set `APP_DEBUG=false` in production
- [ ] Use strong database passwords
- [ ] Configure SSL/TLS certificates
- [ ] Set up firewall rules
- [ ] Enable rate limiting
- [ ] Configure backup strategy
- [ ] Set up monitoring (Laravel Telescope, Sentry)
- [ ] Configure log aggregation

---

## 📊 Performance Tuning

### **Redis Cache Configuration**

```php
// config/cache.php
'redis' => [
    'driver' => 'redis',
    'connection' => 'cache',
    'lock_connection' => 'default',
],
```

### **Queue Configuration**

```php
// config/queue.php
'redis' => [
    'driver' => 'redis',
    'connection' => 'default',
    'queue' => [env('REDIS_QUEUE', 'default')],
    'retry_after' => 90,
    'block_for' => null,
    'after_commit' => false,
],
```

### **Horizon Configuration**

```bash
# Publish Horizon config
docker compose exec daz-app php artisan horizon:install

# Configure Horizon
docker compose exec daz-app php artisan horizon:publish

# Run Horizon dashboard
docker compose exec daz-app php artisan horizon
```

---

## 📝 Daily Operations

### **Monitoring Commands**

```bash
# Check container health
docker compose ps

# Check resource usage
docker stats

# Check logs (all services)
docker compose logs

# Check logs (specific service)
docker compose logs -f daz-app
docker compose logs -f daz-horizon

# Check queue status
docker compose exec daz-app php artisan queue:monitor
```

### **Maintenance Tasks**

```bash
# Daily: Refresh materialized views (scheduled automatically)
docker compose exec daz-app php artisan daz:refresh-mv

# Weekly: Clean old cache
docker compose exec daz-app php artisan cache:prune-stale

# Monthly: Optimize database
docker compose exec postgres-qdb psql -U admin -d qdb -c "VACUUM ANALYZE;"
docker compose exec mariadb mysql -u root -proot das_laravel -e "OPTIMIZE TABLE cerobongs, parameters, sensor_data;"

# Monthly: Backup databases
./scripts/backup-all.sh
```

### **Backup Strategy**

```bash
#!/bin/bash
# scripts/backup-all.sh

DATE=$(date +%Y%m%d_%H%M%S)

# PostgreSQL qdb backup
docker compose exec postgres-qdb pg_dump -U admin qdb | gzip > backups/qdb_$DATE.sql.gz

# MariaDB backup
docker compose exec mariadb mysqldump -u daz_user -pdaz_pass das_laravel | gzip > backups/laravel_$DATE.sql.gz

# Redis backup
docker compose exec redis redis-cli SAVE
cp docker-data/dump.rdb backups/redis_$date.rdb

# Keep last 7 days only
find backups/ -mtime +7 -delete
```

---

## 🔗 Useful Links

- **Laravel Documentation**: https://laravel.com/docs/12.x
- **Docker Documentation**: https://docs.docker.com/compose/
- **Docker Compose Reference**: https://docs.docker.com/compose/compose-file/
- **PostgreSQL Documentation**: https://www.postgresql.org/docs/16/
- **Redis Documentation**: https://redis.io/documentation

---

## 🆘 Support

If you encounter issues:

1. Check logs: `docker compose logs -f [service-name]`
2. Check status: `docker compose ps`
3. Check documentation above
4. Ask team: #dev-support

**Happy Dockering! 🐳**
