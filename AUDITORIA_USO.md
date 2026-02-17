# Uso del sistema de auditoría

## Qué hace

Cada **creación**, **actualización**, **eliminación** y **restauración** en:

- **Clientes**
- **Créditos**
- **Pagos**

se registra en la tabla `actividad_logs` con:

- Usuario que hizo el cambio
- Modelo e ID afectado
- Acción (created, updated, deleted, restored)
- Valores anteriores y nuevos (en updates)
- IP y user agent
- Fecha y hora

## Endpoints

Requieren autenticación (Bearer token).

### Listar actividad (con filtros)

```http
GET /api/auditoria?modelo_type=creditos&accion=created&user_id=1&fecha_desde=2026-01-01&fecha_hasta=2026-02-28&per_page=20
```

**Query params opcionales:**

| Parámetro    | Descripción                                      |
|-------------|---------------------------------------------------|
| modelo_type | `clientes`, `creditos` o `pagos`                 |
| modelo_id   | ID del registro                                  |
| accion      | `created`, `updated`, `deleted`, `restored`      |
| user_id     | ID del usuario que realizó la acción             |
| fecha_desde | Fecha inicio (YYYY-MM-DD)                         |
| fecha_hasta | Fecha fin (YYYY-MM-DD)                            |
| per_page    | Resultados por página (máx. 100, default 15)      |

### Historial de un registro

```http
GET /api/auditoria/clientes/1
GET /api/auditoria/creditos/5
GET /api/auditoria/pagos/10
```

Devuelve todos los logs del cliente, crédito o pago indicado.

## Ejemplo de respuesta (show)

```json
{
  "data": [
    {
      "id": 3,
      "user_id": 1,
      "modelo_type": "App\\Models\\Credito",
      "modelo_id": 5,
      "accion": "updated",
      "campos_anteriores": {
        "estado": "pendiente",
        "saldo_pendiente": "1000.00"
      },
      "campos_nuevos": {
        "estado": "parcial",
        "saldo_pendiente": "500.00"
      },
      "ip_address": "127.0.0.1",
      "descripcion": "Se actualizó Credito #5",
      "created_at": "2026-02-13T19:30:00.000000Z",
      "usuario": {
        "id": 1,
        "name": "Administrador",
        "email": "admin@creditos.com",
        "role": "admin"
      }
    }
  ]
}
```

## Cómo probar

1. Iniciar sesión y obtener un token.
2. Crear o editar un cliente, crédito o pago.
3. Llamar a `GET /api/auditoria` o `GET /api/auditoria/clientes/{id}` y comprobar que aparece el log.

## Desactivar auditoría en un modelo

Quita el trait `RegistraActividad` del modelo; no es necesario cambiar nada más.
