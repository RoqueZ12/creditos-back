# Guía de Despliegue en Producción

## Preparación del Servidor

### Requisitos del Servidor

- Ubuntu 20.04+ o similar
- PHP 8.2+
- PostgreSQL 15+
- Nginx o Apache
- Composer
- Supervisor (para queue workers)

## Instalación en Servidor Ubuntu

### 1. Actualizar el sistema

```bash
sudo apt update && sudo apt upgrade -y
```

### 2. Instalar PHP 8.2 y extensiones

```bash
sudo apt install -y software-properties-common
sudo add-apt-repository ppa:ondrej/php
sudo apt update
sudo apt install -y php8.2 php8.2-fpm php8.2-cli php8.2-common \
    php8.2-pgsql php8.2-mbstring php8.2-xml php8.2-curl \
    php8.2-zip php8.2-gd php8.2-bcmath php8.2-intl
```

### 3. Instalar PostgreSQL

```bash
sudo apt install -y postgresql postgresql-contrib
sudo systemctl start postgresql
sudo systemctl enable postgresql
```

### 4. Configurar base de datos

```bash
sudo -u postgres psql

CREATE DATABASE creditos_db;
CREATE USER creditos_user WITH ENCRYPTED PASSWORD 'tu_contraseña_segura';
GRANT ALL PRIVILEGES ON DATABASE creditos_db TO creditos_user;
\q
```

### 5. Instalar Composer

```bash
cd ~
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

### 6. Instalar Nginx

```bash
sudo apt install -y nginx
sudo systemctl start nginx
sudo systemctl enable nginx
```

## Despliegue de la Aplicación

### 1. Clonar el repositorio

```bash
cd /var/www
sudo git clone <repository-url> creditos-api
sudo chown -R www-data:www-data creditos-api
cd creditos-api
```

### 2. Instalar dependencias

```bash
sudo -u www-data composer install --optimize-autoloader --no-dev
```

### 3. Configurar .env

```bash
sudo -u www-data cp .env.example .env
sudo -u www-data nano .env
```

Configurar las siguientes variables:

```env
APP_ENV=local
APP_DEBUG=true

APP_URL=https://tu-dominio.com

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=creditos_db
DB_USERNAME=creditos_user
DB_PASSWORD=tu_contraseña_segura

QUEUE_CONNECTION=database

# Configurar mail para recordatorios
MAIL_MAILER=smtp
MAIL_HOST=smtp.tu-servidor.com
MAIL_PORT=587
MAIL_USERNAME=tu_email
MAIL_PASSWORD=tu_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@tu-dominio.com
```

### 4. Generar clave y ejecutar migraciones

```bash
sudo -u www-data php artisan key:generate
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan db:seed --force
```

### 5. Optimizar aplicación

```bash
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache
```

### 6. Configurar permisos

```bash
sudo chown -R www-data:www-data /var/www/creditos-api
sudo chmod -R 755 /var/www/creditos-api
sudo chmod -R 775 /var/www/creditos-api/storage
sudo chmod -R 775 /var/www/creditos-api/bootstrap/cache
```

## Configuración de Nginx

### Crear archivo de configuración

```bash
sudo nano /etc/nginx/sites-available/creditos-api
```

Contenido:

```nginx
server {
    listen 80;
    server_name tu-dominio.com;
    root /var/www/creditos-api/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Activar sitio

```bash
sudo ln -s /etc/nginx/sites-available/creditos-api /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

## Configuración de SSL con Let's Encrypt

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d tu-dominio.com
sudo systemctl reload nginx
```

## Configuración de Supervisor (Queue Workers)

### 1. Instalar Supervisor

```bash
sudo apt install -y supervisor
```

### 2. Crear configuración

```bash
sudo nano /etc/supervisor/conf.d/creditos-worker.conf
```

Contenido:

```ini
[program:creditos-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/creditos-api/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/creditos-api/storage/logs/worker.log
stopwaitsecs=3600
```

### 3. Activar y ejecutar

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start creditos-worker:*
sudo supervisorctl status
```

## Configuración del Scheduler

### Agregar al crontab

```bash
sudo crontab -e -u www-data
```

Agregar:

```
* * * * * cd /var/www/creditos-api && php artisan schedule:run >> /dev/null 2>&1
```

## Monitoreo y Logs

### Ver logs de la aplicación

```bash
tail -f /var/www/creditos-api/storage/logs/laravel.log
```

### Ver logs de workers

```bash
tail -f /var/www/creditos-api/storage/logs/worker.log
```

### Ver logs de Nginx

```bash
sudo tail -f /var/log/nginx/error.log
sudo tail -f /var/log/nginx/access.log
```

## Backup de la Base de Datos

### Script de backup diario

```bash
sudo nano /usr/local/bin/backup-creditos-db.sh
```

Contenido:

```bash
#!/bin/bash
BACKUP_DIR="/var/backups/creditos"
DATE=$(date +%Y%m%d_%H%M%S)
mkdir -p $BACKUP_DIR

pg_dump -U creditos_user -h localhost creditos_db | gzip > $BACKUP_DIR/creditos_db_$DATE.sql.gz

# Mantener solo los últimos 30 días
find $BACKUP_DIR -name "*.sql.gz" -mtime +30 -delete
```

Hacer ejecutable y agregar al crontab:

```bash
sudo chmod +x /usr/local/bin/backup-creditos-db.sh
sudo crontab -e
```

Agregar:

```
0 2 * * * /usr/local/bin/backup-creditos-db.sh
```

## Actualización de la Aplicación

### Script de despliegue

```bash
cd /var/www/creditos-api
sudo -u www-data git pull origin main
sudo -u www-data composer install --optimize-autoloader --no-dev
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache
sudo supervisorctl restart creditos-worker:*
```

## Seguridad

### 1. Firewall

```bash
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

### 2. Fail2Ban

```bash
sudo apt install -y fail2ban
sudo systemctl enable fail2ban
sudo systemctl start fail2ban
```

### 3. Actualizar contraseñas de usuarios de prueba

```bash
cd /var/www/creditos-api
php artisan tinker

# Cambiar password del admin
$user = User::where('email', 'admin@creditos.com')->first();
$user->password = bcrypt('nueva_contraseña_segura');
$user->save();
```

## Monitoreo de Rendimiento

### Instalar Laravel Telescope (opcional, solo en staging)

```bash
composer require laravel/telescope --dev
php artisan telescope:install
php artisan migrate
```

## Troubleshooting

### Problema: Queue workers no procesan trabajos

```bash
sudo supervisorctl restart creditos-worker:*
sudo supervisorctl status
```

### Problema: Errores 500

```bash
sudo chmod -R 775 storage bootstrap/cache
sudo chown -R www-data:www-data storage bootstrap/cache
```

### Problema: Base de datos no conecta

```bash
# Verificar PostgreSQL
sudo systemctl status postgresql

# Verificar credenciales
sudo -u postgres psql -c "\l"
```

### Limpiar caché

```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

## Contacto y Soporte

Para problemas o consultas sobre el despliegue, consultar la documentación oficial de Laravel:

- https://laravel.com/docs/11.x/deployment
- https://laravel.com/docs/11.x/queues
