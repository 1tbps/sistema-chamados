# syntax=docker/dockerfile:1
# Central de Chamados — imagem da aplicação (PHP + Apache)
# © 2026 Fernando José Ardezzoni. Software proprietário, ver LICENSE.

# ---------- 1) Telas: compila CSS e JavaScript (Vite + Tailwind) ----------
FROM node:22-slim AS assets
WORKDIR /app
COPY package.json package-lock.json* .npmrc ./
RUN npm install --no-audit --no-fund
COPY . .
RUN npm run build

# ---------- 2) Aplicação: PHP 8.4 com Apache ----------
FROM php:8.4-apache AS app

# Extensões do PHP que o Laravel e o sistema usam
RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip mariadb-client libzip-dev libicu-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libldap2-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql zip intl gd bcmath opcache exif pcntl ldap \
 && rm -rf /var/lib/apt/lists/*

# Apache: site aponta para a pasta public/ e aceita as regras do .htaccess
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN a2enmod rewrite headers \
 && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && printf '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/laravel.conf \
 && a2enconf laravel \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-chamados.ini"

# Dependências PHP (Composer). COMPOSER_FLAGS="--no-dev" na imagem de produção.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
ARG COMPOSER_FLAGS="--no-dev"
WORKDIR /var/www/html
COPY composer.json composer.lock* ./
RUN composer install --no-interaction --no-scripts --prefer-dist --no-autoloader ${COMPOSER_FLAGS}

# Código do sistema + telas já compiladas
COPY . .
COPY --from=assets /app/public/build ./public/build
# .env vazio: as variáveis reais vêm do docker compose (env_file)
RUN touch .env \
 && composer dump-autoload --optimize ${COMPOSER_FLAGS} \
 && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint
ENTRYPOINT ["entrypoint"]
CMD ["apache2-foreground"]
