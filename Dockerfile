# ==================================================
# DAZ LARAVEL DOCKERFILE
# ==================================================
# KONSEP: Docker image untuk Laravel application
# Base image: PHP 8.4 with FPM (FastCGI Process Manager)
# Why FPM? Lebih cepat & efisien untuk dibandingkan CGI biasa
# ==================================================

FROM php:8.4-fpm

# Set working directory
WORKDIR /var/www

# Install system dependencies
# KONSEP: Install packages yang dibutuhkan untuk Laravel & PostgreSQL
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    postgresql-client \
    libpq-dev \
    libssl-dev \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
# KONSEP: Extensions yang dibutuhkan untuk:
# - pdo_mysql: Koneksi ke MariaDB
# - pdo_pgsql: Koneksi ke PostgreSQL qdb
# - mbstring: Multibyte string (untuk UTF-8)
# - exif: Metadata gambar
# - pcntl: Process control (untuk queue workers)
# - bcmath: Mathematical functions (untuk presisi tinggi)
# - gd: Image processing
# - zip: Zip file handling
# - redis: Koneksi ke Redis untuk cache & queue (REQUIRED by Horizon)
RUN docker-php-ext-install pdo pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd zip \
    && pecl install redis \
    && docker-php-ext-enable redis

# Install Composer
# KONSEP: Composer adalah package manager untuk PHP (seperti npm untuk Node.js)
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copy application files
# KONSEP: Copy semua file dari host ke container
COPY . .

# Set permissions
# KONSEP: PHP-FPM runs as user 'www-data', jadi file harus dimiliki oleh www-data
RUN chown -R www-data:www-data /var/www \
    && chmod -R 755 /var/www/storage

# Expose port 9000 (PHP-FPM default port)
# KONSEP: Nginx akan connect ke port ini untuk menjalankan PHP files
EXPOSE 9000

# Start PHP-FPM
# KONSEP: CMD adalah command yang dijalankan saat container start
CMD ["php-fpm"]
