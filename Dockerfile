# 1. Gunakan base image resmi PHP-FPM
FROM php:8.5-fpm

# 2. Instal dependensi sistem & ekstensi PHP yang wajib untuk Laravel
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
	libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

# 3. Ambil Composer resmi dari image Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 4. Tentukan folder kerja di dalam kontainer
WORKDIR /var/www/html

# 5. Salin semua file proyek Laravel Anda ke dalam kontainer
COPY . .

# 6. Instal library vendor Laravel & atur hak akses folder storage
RUN composer install --no-dev --optimize-autoloader \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
