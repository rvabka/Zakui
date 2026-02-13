# ==========================================
# Base stage - rozszerzenia PHP
# ==========================================
FROM php:8.3-fpm-alpine AS base

# ✅ NAJPIERW wyczyść cache Alpine
RUN rm -rf /var/cache/apk/* && \
    apk update

# ✅ Build dependencies w jednej warstwie
RUN apk add --no-cache --virtual .build-deps \
    autoconf \
    g++ \
    make \
    linux-headers \
    postgresql-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    oniguruma-dev \
    && apk add --no-cache \
    postgresql-libs \
    libzip \
    libpng \
    libjpeg-turbo \
    freetype \
    curl \
    git

# ✅ Instaluj wszystkie rozszerzenia w jednej komendzie
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

# ✅ Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# ==========================================
# Development stage
# ==========================================
FROM base AS development

# ✅ Python + TTS dependencies for podcast generation + yt-dlp for YouTube
RUN apk add --no-cache \
    python3 \
    py3-pip \
    ffmpeg \
    yt-dlp \
    && pip3 install --break-system-packages \
        edge-tts \
        pydub

# ✅ NAJPIERW tylko composer files (cache!)
COPY composer.json composer.lock ./

# ✅ Install dependencies (cache warstwa!)
RUN composer install \
    --no-scripts \
    --no-autoloader \
    --prefer-dist

# ✅ DOPIERO TERAZ cała aplikacja
COPY . .

# ✅ Finalizuj autoloader
RUN composer dump-autoload

# User
RUN addgroup -g 1000 -S www && \
    adduser -u 1000 -S www -G www \
    && chown -R www:www /var/www/html \
    && mkdir -p storage/framework/{cache,sessions,views} bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

USER www

EXPOSE 9000

CMD ["php-fpm"]

# ==========================================
# Production stage (bez Xdebug!)
# ==========================================
FROM base AS production

# ✅ Tylko composer files
COPY composer.json composer.lock ./

# ✅ Production dependencies (bez dev)
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --optimize-autoloader

# ✅ Kod
COPY . .

# ✅ Autoloader
RUN composer dump-autoload --optimize

# User
RUN addgroup -g 1000 -S www && \
    adduser -u 1000 -S www -G www \
    && chown -R www:www /var/www/html \
    && mkdir -p storage/framework/{cache,sessions,views} bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

USER www

EXPOSE 9000

CMD ["php-fpm"]