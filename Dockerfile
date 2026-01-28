# 1. Imagen base: PHP 8.2 con Apache
FROM php:8.2-apache

# 2. Instalamos dependencias necesarias y habilitamos extensiones PHP
RUN apt-get update && apt-get install -y \
    libcurl4-openssl-dev \
    && docker-php-ext-install curl

# 3. Copiamos los archivos de la aplicación al contenedor
COPY . /var/www/html

# 4. Permisos para Apache
RUN chown -R www-data:www-data /var/www/html

# 5. Exponemos el puerto 80
EXPOSE 80
