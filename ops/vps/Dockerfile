FROM composer:2 AS dependencies
WORKDIR /app
COPY composer.json composer.lock ./
COPY src/ src/
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts --no-plugins

FROM php:8.5-apache
ARG REVISION
RUN echo "$REVISION" | grep -Eq '^[0-9a-f]{40}$' && test "${#REVISION}" = 40
LABEL org.opencontainers.image.revision="$REVISION"
RUN apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends msmtp ca-certificates \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod rewrite headers env remoteip \
 && printf '%s\n' 'sendmail_path="/usr/bin/msmtp -t"' > /usr/local/etc/php/conf.d/zz-shiva-msmtp.ini \
 && install -d -o www-data -g www-data -m 0700 /var/lib/shiva-contact
WORKDIR /var/www/html
COPY ops/vps/apache.conf /etc/apache2/sites-available/000-default.conf
COPY config/ config/
COPY data/ data/
COPY public/ public/
COPY shiva-nav/ shiva-nav/
COPY src/ src/
COPY translations/ translations/
COPY --from=dependencies /app/vendor/ vendor/
RUN printf '%s\n' "$REVISION" > public/release.txt && apache2ctl -t
