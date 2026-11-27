FROM php:8.2-apache

# Instala las extensiones necesarias para conectar PHP con MySQL
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Habilita mod_rewrite de Apache (útil para rutas limpias o APIs)
RUN a2enmod rewrite

# Copia todo tu proyecto a la carpeta pública de Apache
COPY . /var/www/html/

# Ajusta permisos de lectura/escritura
RUN chown -R www-data:www-data /var/www/html