# 🚀 Guía para Levantar Frontend y Backend

Esta guía te ayudará a levantar tanto el backend Laravel como el frontend Next.js para probar la integración.

## 📋 Requisitos Previos

- ✅ PHP >= 8.2 instalado
- ✅ Composer instalado
- ✅ PostgreSQL instalado y corriendo
- ✅ Node.js >= 18 instalado
- ✅ NPM o Yarn instalado

## 🔧 Paso 1: Configurar el Backend Laravel

### 1.1. Verificar y completar el archivo `.env`

Asegúrate de que tu archivo `.env` tenga todas las configuraciones necesarias:

```env
APP_NAME="Sistema Control Créditos"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

LOG_CHANNEL=stack
LOG_LEVEL=debug

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=creditos
DB_USERNAME=postgres
DB_PASSWORD="xxlopesxx12"

SESSION_DRIVER=file
SESSION_LIFETIME=120

# Configuración CORS para Next.js
CORS_ALLOWED_ORIGINS=http://localhost:3000,http://127.0.0.1:3000

# Configuración Sanctum para SPA
SANCTUM_STATEFUL_DOMAINS=localhost,localhost:3000,127.0.0.1,127.0.0.1:3000
```

### 1.2. Instalar dependencias del backend

```bash
cd d:\Laravel\laravel-creditos-backend
composer install
```

### 1.3. Generar clave de aplicación (si no la tienes)

```bash
php artisan key:generate
```

### 1.4. Verificar conexión a la base de datos

Asegúrate de que PostgreSQL esté corriendo y que la base de datos `creditos` exista:

```bash
# Si necesitas crear la base de datos:
psql -U postgres
CREATE DATABASE creditos;
\q
```

### 1.5. Ejecutar migraciones

```bash
php artisan migrate
```

### 1.6. Cargar datos de prueba (opcional pero recomendado)

```bash
php artisan db:seed
```

Esto creará usuarios de prueba:
- **Admin**: `admin@creditos.com` / `password`
- **Cobrador**: `cobrador@creditos.com` / `password`

### 1.7. Limpiar caché de configuración

```bash
php artisan config:clear
php artisan cache:clear
```

## 🎨 Paso 2: Configurar el Frontend Next.js

### 2.1. Navegar al directorio del frontend

```bash
cd ruta\a\tu\proyecto-nextjs
```

### 2.2. Instalar dependencias

```bash
npm install
# o
yarn install
```

### 2.3. Instalar axios (si no lo tienes)

```bash
npm install axios
# o
yarn add axios
```

### 2.4. Crear archivo `.env.local`

Crea un archivo `.env.local` en la raíz de tu proyecto Next.js:

```env
NEXT_PUBLIC_API_URL=http://localhost:8000/api
```

### 2.5. Crear estructura de archivos según la guía

Sigue la guía `INTEGRACION_NEXTJS.md` para crear:
- `lib/api.ts` - Cliente API
- `lib/auth.ts` - Servicio de autenticación
- `hooks/useAuth.ts` - Hook de autenticación
- Componentes necesarios

## 🚀 Paso 3: Levantar los Servidores

### Opción A: Terminales Separadas (Recomendado)

#### Terminal 1 - Backend Laravel:

```bash
cd d:\Laravel\laravel-creditos-backend
php artisan serve
```

Deberías ver:
```
INFO  Server running on [http://127.0.0.1:8000]
```

#### Terminal 2 - Frontend Next.js:

```bash
cd ruta\a\tu\proyecto-nextjs
npm run dev
# o
yarn dev
```

Deberías ver:
```
- ready started server on 0.0.0.0:3000
- Local:        http://localhost:3000
```

### Opción B: Usando PowerShell (Windows)

Puedes usar PowerShell para ejecutar ambos en paralelo:

```powershell
# Terminal 1 - Backend
cd d:\Laravel\laravel-creditos-backend
Start-Process powershell -ArgumentList "-NoExit", "-Command", "php artisan serve"

# Terminal 2 - Frontend (en otra ventana)
cd ruta\a\tu\proyecto-nextjs
npm run dev
```

### Opción C: Script de Inicio Rápido

Crea un archivo `start-backend.ps1` en el backend:

```powershell
# start-backend.ps1
Write-Host "Iniciando servidor Laravel..." -ForegroundColor Green
cd $PSScriptRoot
php artisan serve
```

Y `start-frontend.ps1` en el frontend:

```powershell
# start-frontend.ps1
Write-Host "Iniciando servidor Next.js..." -ForegroundColor Green
cd $PSScriptRoot
npm run dev
```

Luego ejecuta cada uno en su propia terminal.

## ✅ Paso 4: Verificar que Todo Funciona

### 4.1. Verificar Backend

Abre tu navegador y visita:
- **API Health Check**: http://localhost:8000/up
- **API Base**: http://localhost:8000/api

Deberías ver una respuesta JSON o un mensaje de "OK".

### 4.2. Probar Login desde el Frontend

1. Abre http://localhost:3000 en tu navegador
2. Intenta hacer login con:
   - Email: `admin@creditos.com`
   - Password: `password`

### 4.3. Verificar en las DevTools del Navegador

1. Abre las DevTools (F12)
2. Ve a la pestaña **Network**
3. Intenta hacer login
4. Verifica que la petición a `http://localhost:8000/api/login` sea exitosa
5. Verifica que recibas un `access_token` en la respuesta

## 🔍 Solución de Problemas Comunes

### Error: "CORS policy blocked"

**Solución**: Verifica que en tu `.env` del backend tengas:
```env
CORS_ALLOWED_ORIGINS=http://localhost:3000,http://127.0.0.1:3000
```

Luego ejecuta:
```bash
php artisan config:clear
```

### Error: "Connection refused" o "Network Error"

**Solución**: 
1. Verifica que el backend esté corriendo en el puerto 8000
2. Verifica que no haya firewall bloqueando la conexión
3. Verifica que `NEXT_PUBLIC_API_URL` en `.env.local` sea correcto

### Error: "401 Unauthorized"

**Solución**:
1. Verifica que estés enviando el token en el header `Authorization: Bearer {token}`
2. Verifica que el token esté guardado en `localStorage`
3. Verifica que el token no haya expirado

### Error: "500 Internal Server Error"

**Solución**:
1. Revisa los logs de Laravel: `storage/logs/laravel.log`
2. Verifica que la base de datos esté configurada correctamente
3. Ejecuta: `php artisan config:clear` y `php artisan cache:clear`

### El backend no inicia

**Solución**:
1. Verifica que PHP esté instalado: `php -v`
2. Verifica que Composer esté instalado: `composer -v`
3. Verifica que el puerto 8000 no esté en uso
4. Intenta con otro puerto: `php artisan serve --port=8001`

### El frontend no inicia

**Solución**:
1. Verifica que Node.js esté instalado: `node -v`
2. Verifica que NPM esté instalado: `npm -v`
3. Elimina `node_modules` y reinstala: `rm -rf node_modules && npm install`
4. Verifica que el puerto 3000 no esté en uso

## 📝 Comandos Útiles

### Backend

```bash
# Limpiar caché
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

# Ver rutas disponibles
php artisan route:list

# Verificar configuración
php artisan config:show cors
php artisan config:show sanctum

# Reiniciar servidor
# Presiona Ctrl+C y vuelve a ejecutar: php artisan serve
```

### Frontend

```bash
# Limpiar caché de Next.js
rm -rf .next
npm run dev

# Verificar variables de entorno
# Asegúrate de que NEXT_PUBLIC_API_URL esté disponible
```

## 🎯 URLs Importantes

- **Backend API**: http://localhost:8000/api
- **Backend Health**: http://localhost:8000/up
- **Frontend**: http://localhost:3000
- **Login Endpoint**: POST http://localhost:8000/api/login

## 📚 Próximos Pasos

Una vez que ambos servidores estén corriendo:

1. ✅ Prueba el login desde el frontend
2. ✅ Verifica que puedas obtener datos protegidos
3. ✅ Prueba crear/editar/eliminar recursos
4. ✅ Revisa la consola del navegador para errores
5. ✅ Revisa los logs del backend si hay problemas

## 💡 Tips

- **Mantén ambas terminales abiertas** para ver los logs en tiempo real
- **Usa las DevTools del navegador** para depurar peticiones HTTP
- **Revisa los logs de Laravel** en `storage/logs/laravel.log` si hay errores
- **Usa Postman o Insomnia** para probar la API directamente antes de integrarla

¡Listo! Ahora deberías tener ambos proyectos corriendo y comunicándose correctamente. 🎉
