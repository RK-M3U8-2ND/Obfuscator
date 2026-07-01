FROM php:8.2-apache

RUN a2enmod rewrite

COPY . /var/www/html/

RUN mkdir -p /var/www/html/temp/uploads \
    /var/www/html/temp/output && \
    chmod -R 777 /var/www/html/temp

EXPOSE 80

CMD ["apache2-foreground"]
