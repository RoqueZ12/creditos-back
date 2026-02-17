#!/bin/bash

echo "======================================"
echo "Sistema de Control de Créditos"
echo "Script de Instalación Rápida"
echo "======================================"
echo ""

# Colores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Verificar si composer está instalado
if ! command -v composer &> /dev/null; then
    echo -e "${RED}Error: Composer no está instalado${NC}"
    echo "Por favor instala Composer desde https://getcomposer.org/"
    exit 1
fi

# Verificar si PostgreSQL está instalado
if ! command -v psql &> /dev/null; then
    echo -e "${YELLOW}Advertencia: PostgreSQL no detectado${NC}"
    echo "Asegúrate de tener PostgreSQL instalado y en ejecución"
fi

echo -e "${GREEN}1. Instalando dependencias de Composer...${NC}"
composer install
if [ $? -ne 0 ]; then
    echo -e "${RED}Error al instalar dependencias${NC}"
    exit 1
fi

echo ""
echo -e "${GREEN}2. Configurando archivo .env...${NC}"
if [ ! -f .env ]; then
    cp .env.example .env
    echo -e "${YELLOW}Archivo .env creado. Por favor configura tus credenciales de base de datos.${NC}"
else
    echo -e "${YELLOW}.env ya existe, saltando...${NC}"
fi

echo ""
echo -e "${GREEN}3. Generando clave de aplicación...${NC}"
php artisan key:generate

echo ""
echo -e "${GREEN}4. Configuración de Base de Datos${NC}"
read -p "¿Nombre de la base de datos? (default: creditos_db): " DB_NAME
DB_NAME=${DB_NAME:-creditos_db}

read -p "¿Usuario de PostgreSQL? (default: postgres): " DB_USER
DB_USER=${DB_USER:-postgres}

read -sp "¿Contraseña de PostgreSQL?: " DB_PASS
echo ""

# Actualizar .env
sed -i "s/DB_DATABASE=.*/DB_DATABASE=$DB_NAME/" .env
sed -i "s/DB_USERNAME=.*/DB_USERNAME=$DB_USER/" .env
sed -i "s/DB_PASSWORD=.*/DB_PASSWORD=$DB_PASS/" .env

echo ""
echo -e "${GREEN}5. ¿Deseas crear la base de datos ahora? (s/n)${NC}"
read -p "> " CREATE_DB

if [ "$CREATE_DB" = "s" ] || [ "$CREATE_DB" = "S" ]; then
    PGPASSWORD=$DB_PASS psql -U $DB_USER -c "CREATE DATABASE $DB_NAME;"
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}Base de datos creada exitosamente${NC}"
    else
        echo -e "${YELLOW}La base de datos podría ya existir o hubo un error${NC}"
    fi
fi

echo ""
echo -e "${GREEN}6. Ejecutando migraciones...${NC}"
php artisan migrate
if [ $? -ne 0 ]; then
    echo -e "${RED}Error al ejecutar migraciones${NC}"
    exit 1
fi

echo ""
echo -e "${GREEN}7. ¿Deseas cargar datos de prueba? (s/n)${NC}"
read -p "> " LOAD_SEEDERS

if [ "$LOAD_SEEDERS" = "s" ] || [ "$LOAD_SEEDERS" = "S" ]; then
    php artisan db:seed
    echo -e "${GREEN}Datos de prueba cargados${NC}"
    echo ""
    echo -e "${YELLOW}Usuarios creados:${NC}"
    echo "  Admin:    admin@creditos.com / password"
    echo "  Cobrador: cobrador@creditos.com / password"
    echo "  Contador: contador@creditos.com / password"
    echo "  Consulta: consulta@creditos.com / password"
fi

echo ""
echo -e "${GREEN}8. Creando directorios necesarios...${NC}"
mkdir -p storage/app/public
mkdir -p storage/framework/{sessions,views,cache}
mkdir -p storage/logs
chmod -R 775 storage bootstrap/cache

echo ""
echo -e "${GREEN}9. Optimizando aplicación...${NC}"
php artisan config:cache
php artisan route:cache

echo ""
echo "======================================"
echo -e "${GREEN}¡Instalación completada!${NC}"
echo "======================================"
echo ""
echo "Para iniciar el servidor de desarrollo:"
echo "  php artisan serve"
echo ""
echo "Para procesar trabajos en cola:"
echo "  php artisan queue:work"
echo ""
echo "Para procesar recordatorios manualmente:"
echo "  php artisan recordatorios:procesar"
echo ""
echo "La API estará disponible en:"
echo "  http://localhost:8000/api"
echo ""
echo "Documentación de endpoints:"
echo "  Ver README.md"
echo ""
