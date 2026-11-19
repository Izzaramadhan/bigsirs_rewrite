# Image development backend. Kode di-mount dari host (lihat docker-compose.yml di root repo),
# jadi perubahan file langsung terpakai tanpa build ulang.
FROM php:8.3-cli-bookworm

# default-mysql-client dipakai Laravel untuk memuat database/schema/mysql-schema.sql saat migrate.
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libicu-dev default-mysql-client \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip intl bcmath pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/entrypoint.sh /usr/local/bin/bigsirs-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/bigsirs-entrypoint && chmod +x /usr/local/bin/bigsirs-entrypoint

WORKDIR /var/www/html
EXPOSE 8000

ENTRYPOINT ["bigsirs-entrypoint"]
# --no-reload wajib: tanpanya artisan serve membuang environment variable dari docker-compose
# (DB_HOST=mysql) dan memakai nilai di .env. Setelah mengubah .env: docker compose restart backend.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]
