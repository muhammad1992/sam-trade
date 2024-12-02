FROM php:8.3.14-fpm

ARG USER_ID

# Copy composer.lock and composer.json
COPY composer.lock composer.json /var/www/

# Set working directory
WORKDIR /var/www

# Install dependencies
RUN apt-get update && apt-get install -y \
    build-essential \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    locales \
    zip \
    jpegoptim optipng pngquant gifsicle \
    vim \
    unzip \
    git \
    curl \
    libonig-dev \
    libzip-dev \
    libsqlite3-dev \
    libcurl4-openssl-dev \
    libxml2-dev\
    libpq-dev

#RUN apt-get install -y cron

#RUN apt-get install -y --no-install-recommends --quiet \
#    libmagickwand-dev
#
#RUN pecl install imagick \
# && docker-php-ext-enable imagick

ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN set -eux; \
	install-php-extensions \
		Imagick/imagick@28f27044e435a2b203e32675e942eb8de620ee58

RUN pecl install redis && docker-php-ext-enable redis

# Clear cache
RUN apt-get clean && rm -rf /var/lib/apt/lists/*
# Install extensions
RUN docker-php-ext-install pdo pdo_pgsql mbstring pdo_sqlite zip exif intl xml bcmath zip opcache
#     pcntl ctype curl dom fileinfo filter libxml json openssl pcre phar tokenizer xml xmlwriter
# RUN docker-php-ext-configure gd --with-gd --with-freetype-dir=/usr/include/ --with-jpeg-dir=/usr/include/ --with-png-dir=/usr/include/
RUN docker-php-ext-configure gd --with-jpeg --with-freetype
RUN docker-php-ext-install gd

RUN docker-php-ext-configure pcntl --enable-pcntl \
    && docker-php-ext-install pcntl

RUN docker-php-ext-install posix

# Install composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer


# Change user and group id to 1000 that is equal with geenral linux default user id.
# It requires to have synced directories and files permissions.
RUN deluser www-data
RUN adduser -D -H -u $USER_ID -s /bin/bash www-data


## Add the cron job
#RUN crontab -l | { cat; echo "* * * * * cd /var/www && php artisan schedule:run >> /dev/null 2>&1"; } | crontab -
## Run the command on container startup
#CMD cron

# Use www-data user for entrypoint login
# to be the same user as http-server process run user.
USER www-data

# Expose port 9000 and start php-fpm server
EXPOSE 9000
CMD ["php-fpm"]
