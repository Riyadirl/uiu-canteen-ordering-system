FROM php:8.3-cli-alpine

# pdo_sqlite ships with the official PHP image; pdo_mysql enables the
# optional MySQL mode (DB_DSN) for XAMPP/production parity.
RUN docker-php-ext-install pdo_mysql

WORKDIR /app
COPY . /app
RUN mkdir -p /app/data /app/assets/images/food/uploads \
    && chown -R www-data:www-data /app/data /app/assets/images/food/uploads

ENV PORT=10000
EXPOSE 10000
USER www-data
# Built-in server + router; binds the port Render injects via $PORT.
CMD ["sh", "-c", "php -d upload_max_filesize=4M -d post_max_size=8M -S 0.0.0.0:${PORT:-10000} -t /app /app/router.php"]
