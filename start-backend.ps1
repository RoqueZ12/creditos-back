# Script para iniciar el servidor Laravel
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Iniciando Backend Laravel" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Verificar que estamos en el directorio correcto
if (-not (Test-Path "artisan")) {
    Write-Host "Error: No se encontró el archivo artisan" -ForegroundColor Red
    Write-Host "Asegúrate de ejecutar este script desde la raíz del proyecto Laravel" -ForegroundColor Yellow
    exit 1
}

# Verificar que existe el archivo .env
if (-not (Test-Path ".env")) {
    Write-Host "Advertencia: No se encontró el archivo .env" -ForegroundColor Yellow
    Write-Host "Copiando .env.example a .env..." -ForegroundColor Yellow
    Copy-Item ".env.example" ".env"
    Write-Host "Por favor, configura tu archivo .env antes de continuar" -ForegroundColor Yellow
    exit 1
}

# Limpiar caché
Write-Host "Limpiando caché..." -ForegroundColor Yellow
php artisan config:clear | Out-Null
php artisan cache:clear | Out-Null

Write-Host ""
Write-Host "Servidor iniciándose en: http://localhost:8000" -ForegroundColor Green
Write-Host "API disponible en: http://localhost:8000/api" -ForegroundColor Green
Write-Host ""
Write-Host "Presiona Ctrl+C para detener el servidor" -ForegroundColor Yellow
Write-Host ""

# Iniciar el servidor
php artisan serve
