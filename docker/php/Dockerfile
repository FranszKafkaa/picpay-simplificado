FROM php:8.4-fpm-alpine

ARG WWWUSER=1000
ARG WWWGROUP=1000

ENV ASUSER= \
    UID= \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_MEMORY_LIMIT=-1 \
    ENABLE_XDEBUG=false \
    PHP_DATE_TIMEZONE=UTC \
    PHP_MEMORY_LIMIT=256M \
    PHP_MAX_INPUT_VARS=1000 \
    PHP_UPLOAD_MAX_FILESIZE=25M \
    PHP_POST_MAX_SIZE=25M \
    PHP_MAX_EXECUTION_TIME=30 \
    PHP_FPM_LISTEN=9000 \
    PHP_FPM_MAX_CHILDREN=10 \
    PHP_FPM_REQUEST_TERMINATE_TIMEOUT=60 \
    ENTRYPOINT=entrypoint.php.sh

WORKDIR /var/www/html

RUN set -eux; \
    addgroup -g "${WWWGROUP}" -S sail 2>/dev/null || addgroup -S sail; \
    adduser  -S -D -u "${WWWUSER}" -G sail sail; \
    sed -i 's/^user = .*/user = sail/'  /usr/local/etc/php-fpm.d/www.conf; \
    sed -i 's/^group = .*/group = sail/' /usr/local/etc/php-fpm.d/www.conf


RUN set -eux; \
    \
    # deps (curl needed before dockerize/composer)
    apk add --no-cache \
    curl tar bash sed git openssh-client su-exec icu shadow procps \
    freetype libpng libjpeg-turbo libzip-dev ghostscript imagemagick \
    jpegoptim optipng pngquant gifsicle libldap \
    libpq less \
    ; \
    \
    # Create group/user that matches host UID/GID (THIS is what fixes bind-mount perms)
    #    addgroup -g "${WWWGROUP}" -S kool 2>/dev/null || addgroup -S kool; \
    #   adduser  -S -D -u "${WWWUSER}" -G kool kool; \
    \
    # Optional: provide a "sail" command for convenience (NOT a user)
    # This prevents "unable to find user sail" confusion without breaking BusyBox UID rules.
    printf '%s\n' '#!/bin/sh' 'exec su-exec sail "$@"' > /usr/local/bin/sail; \
    chmod +x /usr/local/bin/sail; \
    \
    # php.ini
    cp "/usr/local/etc/php/php.ini-development" "/usr/local/etc/php/php.ini"; \
    \
    # build deps
    apk add --no-cache --virtual .build-deps \
    $PHPIZE_DEPS \
    freetype-dev libpng-dev libjpeg-turbo-dev \
    icu-dev libedit-dev libxml2-dev \
    imagemagick-dev openldap-dev oniguruma-dev libwebp-dev \
    postgresql-dev \
    linux-headers \
    ; \
    \
    # PHP extensions
    docker-php-ext-configure gd --with-freetype --with-webp --with-jpeg; \
    export CFLAGS="$PHP_CFLAGS" CPPFLAGS="$PHP_CPPFLAGS" LDFLAGS="$PHP_LDFLAGS"; \
    docker-php-ext-install -j"$(nproc)" \
    bcmath \
    calendar \
    exif \
    gd \
    intl \
    ldap \
    mbstring \
    pcntl \
    pdo \
    pdo_mysql \
    pdo_pgsql \
    soap \
    xml \
    zip \
    sockets \
    mysqli \
    ftp \
    ; \
    \
    # PECL extensions
    pecl install redis; \
    pecl install xdebug; \
    pecl install pcov; \
    pecl install imagick; \
    docker-php-ext-enable redis pcov imagick; \
    \
    # Ensure php-fpm pool user/group are valid (match your entrypoint expectations)
    sed -i 's/^user = .*/user = sail/'  /usr/local/etc/php-fpm.d/www.conf; \
    sed -i 's/^group = .*/group = sail/' /usr/local/etc/php-fpm.d/www.conf; \
    \
    # dockerize
    DOCKERIZE_ARCH="$( [ "$(uname -m)" = "aarch64" ] && echo arm64 || echo amd64 )"; \
    curl -L "https://github.com/jwilder/dockerize/releases/download/v0.9.3/dockerize-linux-${DOCKERIZE_ARCH}-v0.9.3.tar.gz" | tar xz; \
    mv dockerize /usr/local/bin/dockerize; \
    \
    # composer
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer; \
    curl -sS https://getcomposer.org/installer | php -- --1 --install-dir=/usr/local/bin --filename=composer1; \
    \
    # cleanup
    apk del .build-deps; \
    rm -rf /var/cache/apk/* /tmp/*

COPY kool.ini /kool/kool.tmpl
COPY zz-docker.conf /kool/zz-docker.tmpl
COPY entrypoint /kool/entrypoint
RUN chmod +x /kool/entrypoint

EXPOSE 9000
ENTRYPOINT [ "/kool/entrypoint" ]
CMD [ "php-fpm" ]
