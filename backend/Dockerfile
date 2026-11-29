FROM php:8.3-apache

RUN apt-get update \
	&& apt-get install -y --no-install-recommends git unzip libzip-dev \
	&& docker-php-ext-install pdo_mysql mysqli zip opcache \
	&& a2enmod rewrite \
	&& rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN sed -ri 's!DocumentRoot /var/www/html!DocumentRoot /var/www/html/www!' /etc/apache2/sites-available/000-default.conf \
	&& printf '<Directory /var/www/html/www>\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/app.conf \
	&& a2enconf app \
	&& printf 'date.timezone = Europe/Prague\nmemory_limit = 512M\nopcache.enable = 1\nopcache.validate_timestamps = 1\nopcache.revalidate_freq = 2\nrealpath_cache_size = 4096K\nrealpath_cache_ttl = 600\n' > /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html

CMD ["sh", "-c", "[ -f vendor/autoload.php ] || composer install --no-interaction --no-progress; mkdir -p temp log && chmod -R 777 temp log && exec apache2-foreground"]
