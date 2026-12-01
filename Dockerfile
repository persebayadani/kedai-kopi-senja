FROM php:8.2-apache
RUN docker-php-ext-install mysqli pdo pdo_mysql
RUN echo "date.timezone=Asia/Jakarta" > /usr/local/etc/php/conf.d/timezone.ini
COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads && chmod -R 777 /var/www/html/uploads
EXPOSE 80