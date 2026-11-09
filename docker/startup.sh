#!/bin/sh

# Set permissions
chown -R www-data:www-data /var/www/var

# Generate Symfony cache
if [ "$APP_ENV" = "prod" ]; then
    composer install --no-dev --optimize-autoloader
    php bin/console cache:clear --env=prod --no-debug
    php bin/console cache:warmup --env=prod --no-debug
else
    git config --global --add safe.directory /var/www
    composer install
    #php bin/console doctrine:cache:clear-metadata 
    #php bin/console doctrine:cache:clear-query 
    #php bin/console doctrine:cache:clear-result 
    php bin/console cache:clear
    composer dump-autoload
    composer dump-autoload --optimize
    #php bin/console doctrine:schema:update --dump-sql
    php bin/console cache:clear --env=dev

fi

# Start services
exec supervisord -c /etc/supervisor.d/supervisor.ini