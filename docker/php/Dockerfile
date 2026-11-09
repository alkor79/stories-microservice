FROM php:8.4-fpm-alpine



RUN apk add --no-cache tzdata
ENV TZ=Europe/Madrid

RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone
# Install system dependencies
RUN apk add --no-cache --virtual .build-deps \
    autoconf \
    g++ \
    make \
    linux-headers \
    && apk add --no-cache \
    nginx \
    supervisor \
    git \
    curl \
    libpng-dev \
    libwebp-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    zip \
    unzip \
    oniguruma-dev \
    icu-dev cmake \
    make \
    gcc \
    g++ \
    openssl-dev \
    rabbitmq-c-dev \
    php83-sockets \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp
RUN docker-php-ext-install \
    pdo_mysql \
    mysqli \
    zip \
    intl \
    mbstring \
    exif \
    pcntl \
    bcmath \
    opcache \
    gd \
    sockets

# APP_ENV is intentionally not set here - it's provided at container-start
# time via docker-compose `environment:`, so the same image works for every
# environment instead of being locked to one at build time.

# Install Redis extension
RUN pecl install redis && docker-php-ext-enable redis

RUN pecl install amqp && docker-php-ext-enable amqp

# Clean up build dependencies
RUN apk del .build-deps

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Configure nginx - remove default config and add ours
RUN rm /etc/nginx/nginx.conf
COPY /project/nl-core/microservices/stories-microservice/docker/nginx/symfony.conf /etc/nginx/nginx.conf

# Configure supervisor
RUN mkdir -p /etc/supervisor.d
COPY /project/nl-core/microservices/stories-microservice/docker/supervisor.ini /etc/supervisor.d/supervisor.ini

# Configure PHP
#COPY /project/nl-core/microservices/stories-microservice/docker/php/php.ini /usr/local/etc/php/conf.d/php.ini

# Create working directory and set permissions
RUN mkdir -p /var/www \
    && chown -R www-data:www-data /var/www \
    && chmod -R 755 /var/www

WORKDIR /var/www

# Expose ports
EXPOSE 8086
#COPY SOURCECODE
COPY /project/nl-core/microservices/stories-microservice/ /var/www
#cleaup 
RUN php bin/console cache:clear
    

# Startup script
COPY /project/nl-core/microservices/stories-microservice/docker/startup.sh /usr/local/bin/startup
RUN chmod +x /usr/local/bin/startup
CMD ["/usr/local/bin/startup"]
