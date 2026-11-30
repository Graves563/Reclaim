# ============================================================
# ReClaim: Lost & Found System. Dockerfile
# Builds an image with Apache + PHP 8.3 + the ReClaim source code.
# ============================================================

# 1. Base image: official PHP 8.3 with the Apache web server built in
FROM php:8.3-apache

# 2. Install the MySQLi extension (our code uses mysqli to talk to MySQL)
RUN docker-php-ext-install mysqli

# 3. PHP settings: production defaults + our own (timezone, upload size limits)
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/reclaim.ini"

# 4. Apache security settings (no PHP in uploads/, block includes/, no directory listing)
COPY docker/apache-reclaim.conf /etc/apache2/conf-available/zz-reclaim.conf
RUN a2enconf zz-reclaim

# 5. Default environment variables (docker-compose.yml / .env override these)
ENV APP_TIMEZONE=Asia/Manila \
    DB_HOST=db \
    DB_PORT=3306 \
    DB_NAME=reclaim \
    DB_USER=reclaim \
    MAIL_HOST=mailpit \
    MAIL_PORT=1025

# 6. Copy the application into Apache's web root
COPY src/ /var/www/html/

# 7. Apache runs as www-data; it must be able to write uploaded photos
RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html \
    && chmod 775 /var/www/html/uploads

# 8. The container listens on port 80
EXPOSE 80

# 9. Docker checks health.php every 30 seconds (PHP + database working?)
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fs http://localhost/health.php || exit 1

# (CMD is inherited from the base image: apache2-foreground)
