# Use an official PHP image
FROM ghcr.io/roadrunner-server/roadrunner:latest AS roadrunner
FROM php:8.3-cli

COPY --from=roadrunner /usr/bin/rr /usr/local/bin/rr


# Install required PHP extensions and dependencies
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libsodium-dev libsodium23 \
    && docker-php-ext-install opcache sockets sodium

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set the working directory
WORKDIR /app

# Copy the application code
COPY . .

# Install dependencies
#RUN composer install 

# Expose the port RoadRunner will run on
EXPOSE 8080 

# Start RoadRunner
CMD ["rr", "serve"]