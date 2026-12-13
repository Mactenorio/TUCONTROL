FROM node:22-bookworm-slim AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY scripts/assets.mjs scripts/assets.mjs
RUN npm run build

FROM composer:2 AS composer-cli

FROM php:8.3-cli-bookworm
RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev unzip \
    && docker-php-ext-install pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*
RUN apt-get update \
    && apt-get install -y --no-install-recommends tesseract-ocr tesseract-ocr-spa tesseract-ocr-eng poppler-utils \
    && rm -rf /var/lib/apt/lists/* \
    && printf 'upload_max_filesize=6M\npost_max_size=8M\n' > /usr/local/etc/php/conf.d/tucontrol-uploads.ini
RUN apt-get update && apt-get install -y --no-install-recommends python3-venv ffmpeg curl \
    && python3 -m venv /opt/voice && /opt/voice/bin/pip install --no-cache-dir vosk==0.3.45 \
    && curl -fsSL --retry 3 https://alphacephei.com/vosk/models/vosk-model-small-es-0.42.zip -o /tmp/spanish.zip \
    && unzip -q /tmp/spanish.zip -d /opt/voice && rm /tmp/spanish.zip && rm -rf /var/lib/apt/lists/*
ENV VOICE_LOCAL=true
COPY --from=composer-cli /usr/bin/composer /usr/local/bin/composer
RUN install -d -o www-data -g www-data /app
WORKDIR /app
COPY --chown=www-data:www-data . .
COPY --from=assets --chown=www-data:www-data /build/public/lib/ public/lib/
USER www-data
RUN composer --no-cache install --no-interaction --prefer-dist --no-progress
EXPOSE 8000
