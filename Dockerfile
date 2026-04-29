FROM php:8.2-fpm-alpine

# System deps
RUN apk add --no-cache \
    nginx \
    ffmpeg \
    python3 \
    py3-pip \
    supervisor \
    sqlite \
    && rm -rf /var/cache/apk/*

# PHP extensions
RUN docker-php-ext-install pdo pdo_sqlite

# Install Python deps for local Whisper (optional)
RUN pip3 install --no-cache-dir faster-whisper 2>/dev/null || true

WORKDIR /app

# Copy application
COPY . .

# Create required directories
RUN mkdir -p data public/uploads logs \
    && chmod -R 755 data public/uploads logs

# Nginx config
COPY docker/nginx.conf /etc/nginx/nginx.conf

# Supervisor config (manages nginx + php-fpm + cron worker)
COPY docker/supervisord.conf /etc/supervisord.conf

# Run migration on startup
RUN php migrate.php || true

EXPOSE 80

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]
