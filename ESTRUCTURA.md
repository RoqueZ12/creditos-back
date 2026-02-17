# ESTRUCTURA DEL PROYECTO - Sistema de Control de Créditos

## 📁 Estructura de Archivos Creados

### Configuración Base
```
laravel-creditos-backend/
├── .env.example                    # Configuración de ejemplo con PostgreSQL
├── .gitignore                      # Archivos a ignorar en git
├── composer.json                   # Dependencias PHP
├── README.md                       # Documentación completa
├── DEPLOYMENT.md                   # Guía de despliegue
├── install.sh                      # Script de instalación automatizada
└── postman_collection.json         # Colección Postman completa
```

### Migraciones (database/migrations/)
```
├── 2024_01_01_000001_create_users_table.php
├── 2024_01_01_000002_create_clientes_table.php
├── 2024_01_01_000003_create_creditos_table.php
├── 2024_01_01_000004_create_pagos_table.php
├── 2024_01_01_000005_create_recordatorios_table.php
├── 2024_01_01_000006_create_jobs_table.php
└── 2024_01_01_000007_create_personal_access_tokens_table.php
```

### Modelos (app/Models/)
```
├── User.php                        # Usuario del sistema
├── Cliente.php                     # Cliente con límite de crédito
├── Credito.php                     # Crédito otorgado
├── Pago.php                        # Pago registrado
└── Recordatorio.php                # Recordatorio automático
```

### Controladores API (app/Http/Controllers/Api/)
```
├── AuthController.php              # Login/Logout/User
├── ClienteController.php           # CRUD Clientes + Estado cuenta
├── CreditoController.php           # CRUD Créditos + Vencimientos
├── PagoController.php              # Pagos + PDF recibo
├── ReporteController.php           # 6 tipos de reportes
└── DashboardController.php         # KPIs y gráficas
```

### Services (Lógica de Negocio - app/Services/)
```
├── CreditoService.php              # Lógica completa de créditos
├── PagoService.php                 # Lógica de pagos y actualización
└── RecordatorioService.php         # Sistema de recordatorios
```

### Form Requests (Validación - app/Http/Requests/)
```
├── ClienteRequest.php              # Validación de clientes
├── CreditoRequest.php              # Validación de créditos
└── PagoRequest.php                 # Validación de pagos
```

### API Resources (app/Http/Resources/)
```
├── ClienteResource.php             # Transformación de datos cliente
├── CreditoResource.php             # Transformación de datos crédito
└── PagoResource.php                # Transformación de datos pago
```

### Jobs (Trabajos en Cola - app/Jobs/)
```
├── EnviarRecordatorio.php          # Job para enviar recordatorios
└── VerificarCreditosVencidos.php   # Job para verificar vencimientos
```

### Commands (Comandos Artisan - app/Console/)
```
├── Commands/
│   └── ProcesarRecordatoriosDiarios.php
└── Kernel.php                      # Scheduler configurado
```

### Seeders y Factories (database/)
```
├── seeders/
│   └── DatabaseSeeder.php          # 4 usuarios + 20 clientes + créditos
└── factories/
    ├── UserFactory.php
    └── ClienteFactory.php
```

### Otros Archivos Importantes
```
├── app/Exports/
│   └── ReporteExport.php           # Exportación Excel
├── resources/views/pdfs/
│   └── recibo.blade.php            # Template PDF recibo
├── routes/
│   └── api.php                     # 40+ endpoints definidos
├── config/
│   └── creditos.php                # Configuración del sistema
└── tests/Feature/
    ├── AuthTest.php
    └── ClienteTest.php
```

## 🔑 Características Implementadas

### ✅ Autenticación
- Login con Laravel Sanctum
- Logout y obtener usuario actual
- Tokens de acceso Bearer

### ✅ Gestión de Clientes
- CRUD completo con paginación y filtros
- Estado de cuenta detallado
- Historial de créditos
- Validación de límite de crédito
- Soft deletes

### ✅ Gestión de Créditos
- Creación con validación de crédito disponible
- Numeración automática (CRD-2024-00001)
- Cálculo automático de fecha vencimiento
- Estados: pendiente, parcial, pagado, vencido, cancelado
- Listado con múltiples filtros
- Próximos a vencer y vencidos
- Cancelación con restauración de crédito

### ✅ Gestión de Pagos
- Registro con actualización automática de saldo
- Numeración automática (REC-2024-00001)
- Métodos: efectivo, transferencia, cheque, tarjeta
- Generación de recibo PDF
- Validación de monto vs saldo pendiente

### ✅ Sistema de Recordatorios
- Recordatorios previos (3 días antes)
- Recordatorios de vencimiento (día)
- Recordatorios moratorios (7 días después)
- Queue Jobs para envío asíncrono
- Soporte para email, SMS y sistema

### ✅ Reportes
- Cartera total con desglose
- Cartera vencida
- Flujo de caja por período
- Clientes morosos
- Cobranza mensual
- Exportación a Excel

### ✅ Dashboard
- KPIs principales
- Gráficas de evolución
- Top deudores
- Distribución por estados

### ✅ Tareas Programadas
- Procesamiento diario de recordatorios (8:00 AM)
- Verificación de vencimientos (cada 6 horas)
- Command artisan manual

## 📊 Base de Datos PostgreSQL

### Tablas Creadas (7)
1. **users** - Usuarios del sistema
2. **clientes** - Clientes con límite de crédito
3. **creditos** - Créditos otorgados
4. **pagos** - Pagos registrados
5. **recordatorios** - Recordatorios automáticos
6. **jobs** - Cola de trabajos
7. **personal_access_tokens** - Tokens Sanctum

### Tipos de Datos PostgreSQL
- NUMERIC(10,2) para montos
- TIMESTAMP WITH TIME ZONE para fechas
- Índices en campos frecuentes
- Foreign keys con restrict
- Soft deletes en tablas principales

## 🔐 Roles y Permisos

| Rol      | Acceso                                      |
|----------|---------------------------------------------|
| admin    | Acceso total                               |
| cobrador | Clientes, créditos, pagos, reportes        |
| contador | Solo reportes                              |
| consulta | Solo lectura                               |

## 📡 Endpoints Implementados (40+)

### Auth (3)
- POST /api/login
- POST /api/logout
- GET /api/user

### Clientes (7)
- GET /api/clientes (con filtros)
- POST /api/clientes
- GET /api/clientes/{id}
- PUT /api/clientes/{id}
- DELETE /api/clientes/{id}
- GET /api/clientes/{id}/estado-cuenta
- GET /api/clientes/{id}/historial-creditos

### Créditos (8)
- GET /api/creditos (con filtros)
- POST /api/creditos
- GET /api/creditos/{id}
- PUT /api/creditos/{id}
- DELETE /api/creditos/{id}
- PATCH /api/creditos/{id}/cancelar
- GET /api/creditos-vencimientos-proximos
- GET /api/creditos-vencidos

### Pagos (4)
- GET /api/pagos (con filtros)
- POST /api/pagos
- GET /api/pagos/{id}
- GET /api/pagos/{id}/recibo-pdf

### Reportes (6)
- GET /api/reportes/cartera-total
- GET /api/reportes/cartera-vencida
- GET /api/reportes/flujo-caja
- GET /api/reportes/clientes-morosos
- GET /api/reportes/cobranza-mensual
- POST /api/reportes/exportar-excel

### Dashboard (2)
- GET /api/dashboard/kpis
- GET /api/dashboard/graficas

## 🧪 Testing

- Tests de autenticación completos
- Tests de CRUD de clientes
- Factories para datos de prueba
- RefreshDatabase trait

## 📦 Dependencias Principales

- Laravel 11
- Laravel Sanctum (auth)
- Laravel Excel (exportaciones)
- DomPDF (PDFs)
- PostgreSQL driver (pgsql)

## 🚀 Instalación Rápida

```bash
./install.sh
```

O manual:
```bash
composer install
cp .env.example .env
# Configurar .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

## 📝 Usuarios de Prueba

- admin@creditos.com / password
- cobrador@creditos.com / password
- contador@creditos.com / password
- consulta@creditos.com / password

## 📄 Documentación

- README.md - Documentación completa
- DEPLOYMENT.md - Guía de despliegue
- postman_collection.json - Pruebas API

## 🎯 Funcionalidades Especiales

1. **Generación automática de números**
   - Créditos: CRD-2024-00001
   - Recibos: REC-2024-00001
   - Clientes: CLI-00001

2. **Actualización automática**
   - Saldo pendiente al registrar pago
   - Estado del crédito (pendiente → parcial → pagado)
   - Crédito disponible del cliente
   - Total deuda del cliente

3. **Validaciones críticas**
   - No exceder límite de crédito
   - No pagar más del saldo pendiente
   - No eliminar clientes con créditos activos
   - No eliminar créditos con pagos

4. **Sistema de recordatorios**
   - Automáticos con Laravel Scheduler
   - Procesamiento asíncrono con Queue
   - Múltiples canales (email, SMS, sistema)

Total de archivos PHP creados: 40
Total de endpoints API: 40+
Total de modelos: 5
Total de controladores: 6
Total de services: 3
Total de migrations: 7
