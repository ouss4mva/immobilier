# Rôle : image Docker du service biens (Laravel 13, PHP 8.4, Apache).
# Tickets Jira : IMMO-22 (image), IMMO-47 (volume des photos)
#
# Une seule image pour deux conteneurs : le web (Apache, port 8080) et la file d'attente (php artisan queue:work).
# Aucun secret dedans : .env et .env.docker sont exclus (.dockerignore) ; les variables arrivent au démarrage.

# --- Étape 1 : dépendances PHP, sans les paquets de développement (tests, Pint) ---
FROM composer:2 AS dependances
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# --- Étape 2 : image finale ---
FROM php:8.4-apache

# Extensions PHP : MySQL, GD (JPEG, WebP, FreeType) pour les photos, bcmath et opcache.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd bcmath opcache \
    && rm -rf /var/lib/apt/lists/*

# Réglages PHP de production, limites d'envoi des photos (php/uploads.ini) et opcache.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY php/uploads.ini php/opcache.ini /usr/local/etc/php/conf.d/

# Apache écoute sur 8080 : un utilisateur non-root ne peut pas ouvrir le port 80.
COPY docker/apache-biens.conf /etc/apache2/sites-available/000-default.conf
RUN sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
    && chown -R www-data:www-data /var/run/apache2 /var/lock/apache2 /var/log/apache2

# Le code et les dépendances. storage/app/public reçoit le volume des photos (biens_photos).
WORKDIR /var/www/html
COPY --from=dependances /app /var/www/html
RUN sed -i 's/\r$//' docker/demarrer.sh \
    && chmod +x docker/demarrer.sh \
    && php artisan package:discover \
    && mkdir -p storage/app/public storage/framework/cache storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data
EXPOSE 8080

# Santé : /up répond 200 si Laravel démarre et si la base répond (SanteServiceProvider).
HEALTHCHECK --interval=15s --timeout=5s --start-period=60s --retries=3 \
    CMD curl -fsS http://localhost:8080/up > /dev/null || exit 1

ENTRYPOINT ["docker/demarrer.sh"]
CMD ["apache2-foreground"]
