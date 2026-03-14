# 🚀 DAZ Setup Guide - Fedora (Hybrid Mode)

## 📋 Table of Contents
1. [Architecture Overview](#architecture-overview)
2. [Prerequisites](#prerequisites)
3. [Step-by-Step Setup](#step-by-step-setup)
4. [Configuration Files](#configuration-files)
5. [Running the Application](#running-the-application)
6. [Troubleshooting](#troubleshooting)

---

## 🏗️ Architecture Overview

### **Hybrid Architecture (Fedora + Docker)**

```
┌─────────────────────────────────────────────────────────┐
│                    Fedora Laptop                          │
│                                                              │
│  ┌──────────────┐  ┌──────────────┐                      │
│  │  Nginx (80)  │  │ MariaDB      │                      │
│  │  (Fedora)    │  │ (3306)       │                      │
│  └──────┬───────┘  └──────┬───────┘                      │
│         │                 │                               │
│         │                 │                               │
└─────────┼─────────────────┼───────────────────────────────┘
          │                 │
          │                 │ (host.docker.internal)
          │                 │
┌─────────┼─────────────────┼───────────────────────────────┐
│         │      Docker Network: daz-network                │
│         ▼                 ▼                                │
│  ┌──────────────────────────────────────┐               │
│  │  Docker Services                        │               │
│  │  ┌──────────────┐                     │               │
│  │  │ PostgreSQL   │  (qdb - sensor data)    │               │
│  │  │   16-alpine  │  Port: 5432             │               │
│  │  └──────────────┘                     │               │
│  │                                       │               │
│  │  ┌──────────────┐                     │               │
│  │  │ Redis        │  (Cache/Queue)         │               │
│  │  │  7-alpine    │  Port: 6379             │               │
│  │  └──────────────┘                     │               │
│  │                                       │               │
│  │  ┌──────────────┐                     │               │
│  │  │ daz-app      │  (Laravel + PHP-FPM)   │               │
│  │  │  Port: 9000   │  Exposed ke host       │               │
│  │  └──────────────┘                     │               │
│  │                                       │               │
│  │  ┌──────────────┐                     │               │
│  │  │ daz-horizon  │  (Queue worker)         │               │
│  │  └──────────────┘                     │               │
│  └──────────────────────────────────────┘               │
└─────────────────────────────────────────────────────────┘
```

---

## ✅ Prerequisites

### **System Requirements:**
- Fedora Linux (tested on Fedora 40+)
- Docker Engine 26.0+
- Docker Compose 2.20+
- 4GB RAM minimum
- 10GB disk space

### **Fedora Services:**
- Nginx (yum install nginx)
- MariaDB (yum install mariadb-server)
- PHP 8.4+ (optional, untuk testing CLI)

---

## 📝 Step-by-Step Setup

### **Phase 1: Start MariaDB Service**

```bash
# 1. Start MariaDB service
sudo systemctl start mariadb
sudo systemctl enable mariadb

# 2. Verify MariaDB running
sudo systemctl status mariadb

# 3. Test connection
mysql -u root -e "SELECT VERSION();"

# Expected output:
# +-------------------+
# | VERSION()         |
# +-------------------+
# | 10.x.x-MariaDB   |
# +-------------------+
```

---

### **Phase 2: Create Database**

```bash
# 1. Create database
mysql -u root -e "CREATE DATABASE IF NOT EXISTS das_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Verify database created
mysql -u root -e "SHOW DATABASES LIKE 'das_laravel';"

# 3. (Optional) Create database user
mysql -u root -e "
CREATE USER IF NOT EXISTS 'daz_user'@'localhost' IDENTIFIED BY 'daz_pass';
GRANT ALL PRIVILEGES ON das_laravel.* TO 'daz_user'@'localhost';
FLUSH PRIVILEGES;
"
```

---

### **Phase 3: Configure Nginx**

```bash
# 1. Copy Nginx config
sudo cp /home/john-d/Documents/Archive/daz/docker/nginx/daz-fedora.conf /etc/nginx/conf.d/daz.conf

# 2. Test Nginx configuration
sudo nginx -t

# Expected output:
# nginx: configuration file /etc/nginx/nginx.conf test is successful

# 3. Start Nginx service
sudo systemctl start nginx
sudo systemctl enable nginx

# 4. Verify Nginx running
sudo systemctl status nginx

# 5. Test Nginx
curl http://localhost
# Should return Laravel 404 or welcome page (normal)
```

---

### **Phase 4: Start Docker Containers**

```bash
# 1. Navigate to project directory
cd /home/john-d/Documents/Archive/daz

# 2. Pull Docker images (opsional, cache for next time)
docker compose pull

# 3. Start Docker services
docker compose up -d

# 4. Wait for containers to be healthy (~30-60 seconds)
docker compose ps

# Expected output:
# NAME              STATUS
# daz-postgres-qdb   Up (healthy)
# daz-redis          Up (healthy)
# daz-laravel       Up (running)
# daz-horizon        Up (running)

# 5. Verify Docker network
docker network ls | grep daz
```

---

### **Phase 5: Setup Laravel Application**

```bash
# 1. Install dependencies (jika pertama kali)
docker compose exec daz-app composer install --optimize-autoloader

# 2. Generate app key (jika belum ada)
docker compose exec daz-app php artisan key:generate

# 3. Run database migrations
docker compose exec daz-app php artisan migrate --force

# Expected output:
#   INFO  Running migrations.
#   2014_10_12_000000_create_users_table
#   2014_10_12_100000_create cerobongs_table
#   ...

# 4. Seed database with sample data
docker compose exec daz-app php artisan db:seed

# Expected output:
#   ✅ CerobongSeeder: Created 2 cerobongs
#   ✅ ParameterSeeder: Created 14 parameters
#   ✅ ConfigSeeder: Created configs

# 5. Clear cache
docker compose exec daz-app php artisan cache:clear
docker compose exec daz-app php artisan config:clear
docker compose exec daz-app php artisan route:clear
```

---

### **Phase 6: Verify Setup**

```bash
# 1. Test koneksi ke MariaDB dari container
docker compose exec daz-app php artisan tinker
>>> DB::connection()->getPdo();
=> PDO(...)

# 2. Test koneksi ke PostgreSQL qdb
docker compose exec daz-app php artisan tinker
>>> DB::connection('pgsql_qdb')->getPdo();
=> PDO(...)

# 3. Test koneksi ke Redis
docker compose exec daz-app php artisan tinker
>>> Cache::put('test', 'hello');
=> true
>>> Cache::get('test');
=> "hello"

# 4. Test API endpoints
curl http://localhost/api/v1/dashboard/summary

# Expected output:
# {"success":true,"data":{...}}

# 5. Test sensor realtime
curl http://localhost/api/v1/sensor/realtime/1

# 6. Test trending
curl "http://localhost/api/v1/trending/data?stack_id=1&parameters[]=SO2&from=2026-03-01&to=2026-03-07&resolution=5min"
```

---

## 🔧 Configuration Files

### **1. `/home/john-d/Documents/Archive/daz/.env`**
```bash
# MariaDB (LOCAL)
DB_CONNECTION=mysql
DB_HOST=host.docker.internal
DB_PORT=3306
DB_DATABASE=das_laravel
DB_USERNAME=root
DB_PASSWORD=

# PostgreSQL qdb (DOCKER)
DB_POSTGRES_HOST=postgres-qdb
DB_POSTGRES_PORT=5432
DB_POSTGRES_DATABASE=qdb
DB_POSTGRES_USER=admin
DB_POSTGRES_PASSWORD=quest

# Redis (DOCKER)
REDIS_HOST=redis
REDIS_PORT=6379
```

### **2. `/etc/nginx/conf.d/daz.conf`**
```nginx
server {
    listen 80;
    server_name localhost;

    location / {
        proxy_pass http://127.0.0.1:9000;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
    }

    location ~* \.(js|css|png|jpg|jpeg|gif|ico)$ {
        alias /home/john-d/Documents/Archive/daz/public;
        expires 1y;
    }
}
```

### **3. Docker Services**
- **postgres-qdb**: Port 5432 (container)
- **redis**: Port 6379 (container)
- **daz-app**: Port 9000 (exposed to host)
- **daz-horizon**: Queue worker

---

## 🚀 Running the Application

### **Start Services**

```bash
# 1. Start MariaDB
sudo systemctl start mariadb

# 2. Start Nginx
sudo systemctl start nginx

# 3. Start Docker containers
cd /home/john-d/Documents/Archive/daz
docker compose up -d

# 4. Wait for healthy status
docker compose ps
```

### **Stop Services**

```bash
# Stop Docker containers
docker compose down

# Stop Nginx
sudo systemctl stop nginx

# Stop MariaDB (optional, jika tidak dibutuhkan)
sudo systemctl stop mariadb
```

### **Restart Services**

```bash
# Restart Docker containers
docker compose restart

# Restart Nginx
sudo systemctl restart nginx

# Restart MariaDB
sudo systemctl restart mariadb
```

---

## 🔍 Troubleshooting

### **Problem: Nginx 502 Bad Gateway**

**Symptom:** `curl http://localhost` returns `502 Bad Gateway`

**Solution:**
```bash
# 1. Check if daz-app container is running
docker compose ps

# 2. Check if daz-app port 9000 is accessible
curl http://127.0.0.1:9000

# 3. Check Nginx error log
sudo tail -f /var/log/nginx/daz-error.log

# 4. Restart daz-app
docker compose restart daz-app
```

---

### **Problem: Database Connection Failed**

**Symptom:** `SQLSTATE[HY000] [2002] Connection refused`

**Solution:**
```bash
# 1. Check MariaDB running
sudo systemctl status mariadb

# 2. Test connection from host
mysql -u root -e "SELECT 1;"

# 3. Test connection from container
docker compose exec daz-app php artisan tinker
>>> DB::connection()->getPdo();

# 4. Check .env configuration
docker compose exec daz-app cat /var/www/.env | grep DB_

# 5. Check if host.docker.internal resolves
docker compose exec daz-app ping -c 1 host.docker.internal
```

---

### **Problem: PostgreSQL Connection Failed**

**Symptom:** `Connection to PostgreSQL qdb failed`

**Solution:**
```bash
# 1. Check postgres container running
docker compose ps

# 2. Check postgres logs
docker compose logs postgres-qdb

# 3. Test connection from container
docker compose exec daz-app php artisan tinker
>>> DB::connection('pgsql_qdb')->getPdo();

# 4. Test postgres directly
docker compose exec postgres-qdb psql -U admin -d qdb -c "SELECT 1;"
```

---

### **Problem: Container Not Starting**

**Symptom:** `docker compose ps` shows empty output

**Solution:**
```bash
# 1. Check Docker is running
systemctl status docker

# 2. Check Docker build logs
cat /tmp/docker-compose.log

# 3. Rebuild containers
docker compose down
docker compose up -d --build

# 4. Check for port conflicts
sudo netstat -tulpn | grep -E ':(3306|5432|6379|9000|80)'

# 5. Check disk space
df -h
```

---

### **Problem: Static Files Not Loading**

**Symptom:** CSS/JS files return 404

**Solution:**
```bash
# 1. Check nginx config
sudo cat /etc/nginx/conf.d/daz.conf | grep alias

# 2. Check if public directory exists
ls -la /home/john-d/Documents/Archive/daz/public

# 3. Check nginx permissions
sudo chown -R nginx:nginx /home/john-d/Documents/Archive/daz/public

# 4. Test static file directly
curl -I http://localhost/css/app.css

# 5. Restart nginx
sudo systemctl restart nginx
```

---

## 📝 Daily Operations

### **View Logs**

```bash
# Laravel logs
docker compose logs -f daz-app

# Horizon logs
docker compose logs -f daz-horizon

# Nginx logs
sudo tail -f /var/log/nginx/daz-error.log
sudo tail -f /var/log/nginx/daz-access.log

# MariaDB slow query log
sudo tail -f /var/log/mariadb/slow-query.log
```

### **Run Manual Jobs**

```bash
# Trigger data aggregation
docker compose exec daz-app php artisan daz:aggregate

# Send data to CEMS
docker compose exec daz-app php artisan daz:send-cems

# Refresh materialized views
docker compose exec daz-app php artisan daz:refresh-mv all
```

### **Database Backup**

```bash
# MariaDB backup
mysqldump -u root das_laravel | gzip > ~/backup_laravel_$(date +%Y%m%d).sql.gz

# PostgreSQL backup
docker compose exec postgres-qdb pg_dump -U admin qdb | gzip > ~/backup_qdb_$(date +%Y%m%d).sql.gz
```

---

## 🔗 Useful Commands Reference

```bash
# Docker commands
docker compose up -d                    # Start containers
docker compose down                    # Stop containers
docker compose ps                      # Show status
docker compose logs -f [service]       # View logs
docker compose exec daz-app sh        # Shell into container

# MariaDB commands
sudo systemctl start mariadb         # Start service
sudo systemctl stop mariadb          # Stop service
mysql -u root -e "QUERY"            # Run SQL

# Nginx commands
sudo systemctl start nginx            # Start service
sudo systemctl stop nginx             # Stop service
sudo nginx -t                        # Test config
sudo systemctl reload nginx          # Reload config

# Laravel commands
docker compose exec daz-app php artisan migrate
docker compose exec daz-app php artisan db:seed
docker compose exec daz-app php artisan tinker
docker compose exec daz-app php artisan cache:clear
```

---

## ✅ Verification Checklist

Setelah setup selesai, verifikasi:

- [ ] MariaDB service running (port 3306)
- [ ] Nginx service running (port 80)
- [ ] PostgreSQL container healthy (port 5432)
- [ ] Redis container healthy (port 6379)
- [ ] daz-app container running (port 9000)
- [ ] daz-horizon container running
- [ ] Database migrations executed
- [ ] Database seeded
- [ ] API endpoints accessible
- [ ] Background jobs processing

---

**🎯 Next Steps After Setup:**
1. Configure firewall untuk ports 80, 3306, 5432, 6379
2. Setup SSL/TLS untuk production HTTPS
3. Configure logrotate untuk log management
4. Setup systemd services untuk auto-start on boot
5. Monitor aplikasi dengan Laravel Telescope

**Happy Coding with Fedora + Docker! 🐧**
