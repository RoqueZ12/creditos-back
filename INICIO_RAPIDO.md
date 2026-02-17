# ⚡ Inicio Rápido - Frontend y Backend

## 🎯 Resumen de Pasos

### Backend Laravel (Terminal 1)

```powershell
# 1. Ir al directorio del backend
cd d:\Laravel\laravel-creditos-backend

# 2. Verificar configuración (opcional pero recomendado)
.\verificar-config.ps1

# 3. Generar APP_KEY si no lo tienes
php artisan key:generate

# 4. Ejecutar migraciones (si es primera vez)
php artisan migrate

# 5. Cargar datos de prueba (opcional)
php artisan db:seed

# 6. Iniciar servidor
.\start-backend.ps1
# O simplemente:
php artisan serve
```

**El backend estará disponible en:** http://localhost:8000/api

### Frontend Next.js (Terminal 2)

```powershell
# 1. Ir al directorio del frontend
cd ruta\a\tu\proyecto-nextjs

# 2. Instalar dependencias (si es primera vez)
npm install
# o
yarn install

# 3. Crear archivo .env.local con:
# NEXT_PUBLIC_API_URL=http://localhost:8000/api

# 4. Iniciar servidor
npm run dev
# o
yarn dev
```

**El frontend estará disponible en:** http://localhost:3000

## 🔑 Credenciales de Prueba

Después de ejecutar `php artisan db:seed`:

- **Admin**: `admin@creditos.com` / `password`
- **Cobrador**: `cobrador@creditos.com` / `password`

## ✅ Verificación Rápida

1. **Backend funcionando**: Visita http://localhost:8000/up (debe mostrar "OK")
2. **API funcionando**: Visita http://localhost:8000/api (debe mostrar JSON)
3. **Frontend funcionando**: Visita http://localhost:3000
4. **Login funcionando**: Intenta hacer login desde el frontend

## 🐛 Si algo falla

1. **Backend no inicia**: 
   - Verifica PHP: `php -v`
   - Verifica Composer: `composer -v`
   - Ejecuta: `php artisan config:clear`

2. **Frontend no inicia**:
   - Verifica Node.js: `node -v`
   - Elimina node_modules y reinstala: `rm -rf node_modules && npm install`

3. **Error CORS**:
   - Verifica que `.env` tenga `CORS_ALLOWED_ORIGINS=http://localhost:3000`
   - Ejecuta: `php artisan config:clear`

4. **Error de conexión**:
   - Verifica que ambos servidores estén corriendo
   - Verifica que `.env.local` del frontend tenga `NEXT_PUBLIC_API_URL=http://localhost:8000/api`

## 📚 Documentación Completa

- **Guía detallada**: Ver `LEVANTAR_PROYECTOS.md`
- **Integración Next.js**: Ver `INTEGRACION_NEXTJS.md`
