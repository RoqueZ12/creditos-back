# Sistema de Control de Créditos y Cuentas por Cobrar

Backend API desarrollado en Laravel 11 con PostgreSQL para la gestión completa de créditos, clientes y cobranzas.

## 🚀 Stack Tecnológico

- **Laravel 11** - Framework PHP
- **PostgreSQL 15+** - Base de datos
- **Laravel Sanctum** - Autenticación API
- **Laravel Queue** - Procesamiento de trabajos en segundo plano
- **Laravel Scheduler** - Tareas programadas
- **Laravel Excel** - Exportación de reportes
- **DomPDF** - Generación de PDFs

## 📋 Requisitos Previos

- PHP >= 8.2
- Composer
- PostgreSQL 15 o superior
- Node.js y NPM (opcional, para compilar assets)

## 🔧 Instalación

### 1. Clonar el repositorio

```bash
git clone <repository-url>
cd laravel-creditos-backend
```

### 2. Instalar dependencias

```bash
composer install
```

### 3. Configurar el archivo .env

```bash
cp .env.example .env
```

Editar el archivo `.env` con los datos de tu base de datos PostgreSQL:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=creditos_db
DB_USERNAME=postgres
DB_PASSWORD=tu_contraseña
```

### 4. Generar la clave de la aplicación

```bash
php artisan key:generate
```

### 5. Crear la base de datos en PostgreSQL

```sql
CREATE DATABASE creditos_db;
```

O usando psql:

```bash
psql -U postgres
CREATE DATABASE creditos_db;
\q
```

### 6. Ejecutar las migraciones

```bash
php artisan migrate
```

### 7. Ejecutar los seeders (datos de prueba)

```bash
php artisan db:seed
```

Esto creará:

- 4 usuarios (admin, cobrador, contador, consulta)
- 20 clientes de prueba
- Múltiples créditos y pagos de ejemplo

### 8. Configurar el queue worker

Para procesar los recordatorios en segundo plano:

```bash
php artisan queue:work
```

En producción, usar Supervisor para mantener el worker activo.

### 9. Configurar el scheduler (tareas programadas)

Agregar al crontab:

```bash
crontab -e
```

Agregar esta línea:

```
* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

### 10. Iniciar el servidor

```bash
php artisan serve
```

La API estará disponible en `http://localhost:8000`

## 👤 Usuarios de Prueba

Después de ejecutar los seeders, puedes usar estas credenciales:

| Rol      | Email                 | Password |
| -------- | --------------------- | -------- |
| Admin    | admin@creditos.com    | password |
| Cobrador | cobrador@creditos.com | password |
| Contador | contador@creditos.com | password |
| Consulta | consulta@creditos.com | password |

## 📚 Documentación de la API

### Autenticación

#### Login

```http
POST /api/login
Content-Type: application/json

{
  "email": "admin@creditos.com",
  "password": "password"
}
```

Respuesta:

```json
{
    "message": "Inicio de sesión exitoso",
    "access_token": "1|xxxxx...",
    "token_type": "Bearer",
    "user": {
        "id": 1,
        "name": "Administrador",
        "email": "admin@creditos.com",
        "role": "admin"
    }
}
```

#### Logout

```http
POST /api/logout
Authorization: Bearer {token}
```

#### Usuario actual

```http
GET /api/user
Authorization: Bearer {token}
```

### Clientes

#### Listar clientes

```http
GET /api/clientes?page=1&per_page=15&search=Juan&estado=activo
Authorization: Bearer {token}
```

Parámetros opcionales:

- `search`: Buscar por nombre, apellido, DNI o código
- `estado`: Filtrar por estado (activo, inactivo, bloqueado)
- `ciudad`: Filtrar por ciudad
- `con_deuda`: true/false
- `sort_by`: Campo para ordenar
- `sort_order`: asc/desc
- `per_page`: Registros por página

#### Crear cliente

```http
POST /api/clientes
Authorization: Bearer {token}
Content-Type: application/json

{
  "nombre": "Juan",
  "apellido": "Pérez",
  "dni": "12345678",
  "telefono": "987654321",
  "email": "juan@example.com",
  "direccion": "Av. Lima 123",
  "ciudad": "Piura",
  "departamento": "Piura",
  "limite_credito": 5000.00,
  "estado": "activo",
  "observaciones": "Cliente preferencial"
}
```

#### Ver cliente

```http
GET /api/clientes/{id}
Authorization: Bearer {token}
```

#### Actualizar cliente

```http
PUT /api/clientes/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
  "telefono": "999888777",
  "limite_credito": 7000.00
}
```

#### Eliminar cliente

```http
DELETE /api/clientes/{id}
Authorization: Bearer {token}
```

#### Estado de cuenta

```http
GET /api/clientes/{id}/estado-cuenta
Authorization: Bearer {token}
```

#### Historial de créditos

```http
GET /api/clientes/{id}/historial-creditos
Authorization: Bearer {token}
```

### Créditos

#### Listar créditos

```http
GET /api/creditos?cliente_id=1&estado=pendiente
Authorization: Bearer {token}
```

Parámetros opcionales:

- `cliente_id`: Filtrar por cliente
- `estado`: Filtrar por estado
- `fecha_desde`: Fecha inicio
- `fecha_hasta`: Fecha fin
- `numero_credito`: Buscar por número

#### Crear crédito

```http
POST /api/creditos
Authorization: Bearer {token}
Content-Type: application/json

{
  "cliente_id": 1,
  "monto_total": 1000.00,
  "plazo_dias": 30,
  "tasa_interes": 2.5,
  "fecha_credito": "2024-02-01",
  "concepto": "Compra de mercadería"
}
```

#### Ver crédito

```http
GET /api/creditos/{id}
Authorization: Bearer {token}
```

#### Actualizar crédito

```http
PUT /api/creditos/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
  "plazo_dias": 45,
  "observaciones": "Plazo extendido por buen comportamiento"
}
```

#### Eliminar crédito

```http
DELETE /api/creditos/{id}
Authorization: Bearer {token}
```

#### Cancelar crédito

```http
PATCH /api/creditos/{id}/cancelar
Authorization: Bearer {token}
```

#### Créditos próximos a vencer

```http
GET /api/creditos-vencimientos-proximos?dias=7
Authorization: Bearer {token}
```

#### Créditos vencidos

```http
GET /api/creditos-vencidos
Authorization: Bearer {token}
```

### Pagos

#### Listar pagos

```http
GET /api/pagos?credito_id=1
Authorization: Bearer {token}
```

Parámetros opcionales:

- `credito_id`: Filtrar por crédito
- `cliente_id`: Filtrar por cliente
- `metodo_pago`: Filtrar por método
- `fecha_desde`: Fecha inicio
- `fecha_hasta`: Fecha fin

#### Registrar pago

```http
POST /api/pagos
Authorization: Bearer {token}
Content-Type: application/json

{
  "credito_id": 1,
  "monto": 500.00,
  "fecha_pago": "2024-02-15",
  "metodo_pago": "efectivo",
  "referencia_pago": "REF-12345",
  "observaciones": "Pago parcial"
}
```

#### Ver pago

```http
GET /api/pagos/{id}
Authorization: Bearer {token}
```

#### Descargar recibo PDF

```http
GET /api/pagos/{id}/recibo-pdf
Authorization: Bearer {token}
```

### Reportes

#### Cartera total

```http
GET /api/reportes/cartera-total
Authorization: Bearer {token}
```

#### Cartera vencida

```http
GET /api/reportes/cartera-vencida
Authorization: Bearer {token}
```

#### Flujo de caja

```http
GET /api/reportes/flujo-caja?fecha_inicio=2024-01-01&fecha_fin=2024-01-31
Authorization: Bearer {token}
```

#### Clientes morosos

```http
GET /api/reportes/clientes-morosos
Authorization: Bearer {token}
```

#### Cobranza mensual

```http
GET /api/reportes/cobranza-mensual?mes=1&anio=2024
Authorization: Bearer {token}
```

#### Exportar a Excel

```http
POST /api/reportes/exportar-excel
Authorization: Bearer {token}
Content-Type: application/json

{
  "tipo": "creditos",
  "fecha_inicio": "2024-01-01",
  "fecha_fin": "2024-01-31"
}
```

Tipos disponibles: `creditos`, `pagos`, `clientes`, `cartera_vencida`

### Dashboard

#### KPIs

```http
GET /api/dashboard/kpis
Authorization: Bearer {token}
```

#### Gráficas

```http
GET /api/dashboard/graficas
Authorization: Bearer {token}
```

## 🔐 Roles y Permisos

| Rol      | Permisos                                 |
| -------- | ---------------------------------------- |
| admin    | Acceso total a todas las funcionalidades |
| cobrador | Gestionar clientes, créditos y pagos     |
| contador | Solo visualizar reportes                 |
| consulta | Solo lectura en todas las secciones      |

## 📅 Tareas Programadas

El sistema ejecuta automáticamente:

### Diariamente a las 8:00 AM

- Procesamiento de recordatorios previos (3 días antes del vencimiento)
- Recordatorios de vencimiento (día del vencimiento)
- Recordatorios moratorios (7 días después del vencimiento)

### Cada 6 horas

- Verificación y actualización de créditos vencidos

## 🧪 Testing

Ejecutar pruebas:

```bash
php artisan test
```

## 📊 Base de Datos PostgreSQL

### Tipos de datos utilizados

- `NUMERIC(10,2)` para montos monetarios
- `TIMESTAMP WITH TIME ZONE` para fechas y horas
- Índices en campos frecuentemente consultados
- Soft deletes en tablas principales

### Respaldo de la base de datos

```bash
pg_dump -U postgres creditos_db > backup.sql
```

### Restaurar desde respaldo

```bash
psql -U postgres creditos_db < backup.sql
```

## 🚀 Despliegue en Producción

### 1. Optimizar la aplicación

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
composer install --optimize-autoloader --no-dev
```

### 2. Configurar variables de entorno

```env
APP_ENV=local
APP_DEBUG=true

QUEUE_CONNECTION=database
```

### 3. Configurar Supervisor para el queue worker

Crear archivo `/etc/supervisor/conf.d/creditos-worker.conf`:

```ini
[program:creditos-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /ruta/al/proyecto/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/ruta/al/proyecto/storage/logs/worker.log
```

Activar:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start creditos-worker:*
```

## 📝 Logs

Los logs se encuentran en `storage/logs/laravel.log`

Ver logs en tiempo real:

```bash
tail -f storage/logs/laravel.log
```

## 🤝 Contribuir

1. Fork el proyecto
2. Crear una rama para tu feature (`git checkout -b feature/AmazingFeature`)
3. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abrir un Pull Request

## 📄 Licencia

Este proyecto está bajo la Licencia MIT.

## 👨‍💻 Autor

Desarrollado para el Sistema de Control de Créditos y Cuentas por Cobrar.

## 📞 Soporte

Para soporte o consultas, contactar a través de los issues del repositorio.
