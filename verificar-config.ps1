# Script para verificar la configuración del backend
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Verificando Configuración Backend" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

$errors = @()

# Verificar PHP
Write-Host "Verificando PHP..." -ForegroundColor Yellow
try {
    $phpVersion = php -v 2>&1 | Select-String -Pattern "PHP (\d+\.\d+)" | ForEach-Object { $_.Matches.Groups[1].Value }
    if ($phpVersion -ge "8.2") {
        Write-Host "  ✓ PHP $phpVersion instalado" -ForegroundColor Green
    } else {
        Write-Host "  ✗ PHP $phpVersion encontrado, se requiere >= 8.2" -ForegroundColor Red
        $errors += "PHP version incorrecta"
    }
} catch {
    Write-Host "  ✗ PHP no encontrado" -ForegroundColor Red
    $errors += "PHP no instalado"
}

# Verificar Composer
Write-Host "Verificando Composer..." -ForegroundColor Yellow
try {
    composer --version | Out-Null
    Write-Host "  ✓ Composer instalado" -ForegroundColor Green
} catch {
    Write-Host "  ✗ Composer no encontrado" -ForegroundColor Red
    $errors += "Composer no instalado"
}

# Verificar archivo .env
Write-Host "Verificando archivo .env..." -ForegroundColor Yellow
if (Test-Path ".env") {
    Write-Host "  ✓ Archivo .env existe" -ForegroundColor Green
    
    # Verificar variables importantes
    $envContent = Get-Content ".env" -Raw
    
    if ($envContent -match "APP_KEY=") {
        if ($envContent -match "APP_KEY=\s*$") {
            Write-Host "  ⚠ APP_KEY no está configurado" -ForegroundColor Yellow
            Write-Host "    Ejecuta: php artisan key:generate" -ForegroundColor Yellow
        } else {
            Write-Host "  ✓ APP_KEY configurado" -ForegroundColor Green
        }
    }
    
    if ($envContent -match "CORS_ALLOWED_ORIGINS") {
        Write-Host "  ✓ CORS_ALLOWED_ORIGINS configurado" -ForegroundColor Green
    } else {
        Write-Host "  ⚠ CORS_ALLOWED_ORIGINS no encontrado" -ForegroundColor Yellow
        Write-Host "    Agrega: CORS_ALLOWED_ORIGINS=http://localhost:3000,http://127.0.0.1:3000" -ForegroundColor Yellow
    }
    
    if ($envContent -match "SANCTUM_STATEFUL_DOMAINS") {
        Write-Host "  ✓ SANCTUM_STATEFUL_DOMAINS configurado" -ForegroundColor Green
    } else {
        Write-Host "  ⚠ SANCTUM_STATEFUL_DOMAINS no encontrado" -ForegroundColor Yellow
    }
} else {
    Write-Host "  ✗ Archivo .env no existe" -ForegroundColor Red
    Write-Host "    Ejecuta: Copy-Item .env.example .env" -ForegroundColor Yellow
    $errors += "Archivo .env faltante"
}

# Verificar vendor
Write-Host "Verificando dependencias..." -ForegroundColor Yellow
if (Test-Path "vendor") {
    Write-Host "  ✓ Dependencias instaladas" -ForegroundColor Green
} else {
    Write-Host "  ✗ Dependencias no instaladas" -ForegroundColor Red
    Write-Host "    Ejecuta: composer install" -ForegroundColor Yellow
    $errors += "Dependencias faltantes"
}

# Verificar base de datos
Write-Host "Verificando conexión a base de datos..." -ForegroundColor Yellow
try {
    php artisan db:show 2>&1 | Out-Null
    if ($LASTEXITCODE -eq 0) {
        Write-Host "  ✓ Conexión a base de datos OK" -ForegroundColor Green
    } else {
        Write-Host "  ✗ Error de conexión a base de datos" -ForegroundColor Red
        Write-Host "    Verifica tu configuración en .env" -ForegroundColor Yellow
        $errors += "Error de conexión a BD"
    }
} catch {
    Write-Host "  ⚠ No se pudo verificar la conexión" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan

if ($errors.Count -eq 0) {
    Write-Host "  ✓ Configuración correcta" -ForegroundColor Green
    Write-Host "  Puedes iniciar el servidor con: .\start-backend.ps1" -ForegroundColor Cyan
} else {
    Write-Host "  ✗ Se encontraron $($errors.Count) problema(s)" -ForegroundColor Red
    Write-Host ""
    Write-Host "Problemas encontrados:" -ForegroundColor Yellow
    foreach ($error in $errors) {
        Write-Host "  - $error" -ForegroundColor Red
    }
}

Write-Host "========================================" -ForegroundColor Cyan
