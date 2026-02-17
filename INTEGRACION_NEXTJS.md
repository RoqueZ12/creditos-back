# 🔗 Guía de Integración: Laravel Backend con Next.js React

Esta guía te ayudará a conectar tu frontend Next.js React con el backend Laravel usando Laravel Sanctum para autenticación.

## 📋 Requisitos Previos

- Backend Laravel ejecutándose en `http://localhost:8000`
- Frontend Next.js ejecutándose en `http://localhost:3000`
- Laravel Sanctum configurado en el backend

## ⚙️ Configuración del Backend

### 1. Variables de Entorno (.env)

Asegúrate de tener estas configuraciones en tu archivo `.env`:

```env
APP_URL=http://localhost:8000

# CORS - Permite conexiones desde Next.js
CORS_ALLOWED_ORIGINS=http://localhost:3000,http://127.0.0.1:3000

# Sanctum - Dominios permitidos para autenticación stateful
SANCTUM_STATEFUL_DOMAINS=localhost,localhost:3000,127.0.0.1,127.0.0.1:3000
```

### 2. Verificar Configuración

El backend ya está configurado con:
- ✅ Rutas API habilitadas en `bootstrap/app.php`
- ✅ CORS configurado para permitir credenciales
- ✅ Sanctum configurado para autenticación con tokens Bearer

## 🚀 Configuración del Frontend Next.js

### 1. Instalar Dependencias

En tu proyecto Next.js, instala las dependencias necesarias:

```bash
npm install axios
# o
yarn add axios
```

### 2. Crear Cliente API

Crea un archivo `lib/api.ts` (o `lib/api.js`) en tu proyecto Next.js:

```typescript
import axios from 'axios';

// URL base de tu API Laravel
const API_URL = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000/api';

// Crear instancia de axios
const api = axios.create({
  baseURL: API_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
  withCredentials: false, // No necesario para tokens Bearer
});

// Interceptor para agregar el token de autenticación
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('access_token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Interceptor para manejar errores de autenticación
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      // Token expirado o inválido
      localStorage.removeItem('access_token');
      localStorage.removeItem('user');
      // Redirigir al login
      if (typeof window !== 'undefined') {
        window.location.href = '/login';
      }
    }
    return Promise.reject(error);
  }
);

export default api;
```

### 3. Crear Servicio de Autenticación

Crea `lib/auth.ts`:

```typescript
import api from './api';

export interface LoginCredentials {
  email: string;
  password: string;
}

export interface User {
  id: number;
  name: string;
  email: string;
  role: string;
}

export interface AuthResponse {
  message: string;
  access_token: string;
  token_type: string;
  user: User;
}

export const authService = {
  // Login
  async login(credentials: LoginCredentials): Promise<AuthResponse> {
    const response = await api.post<AuthResponse>('/login', credentials);
    const { access_token, user } = response.data;
    
    // Guardar token y usuario en localStorage
    localStorage.setItem('access_token', access_token);
    localStorage.setItem('user', JSON.stringify(user));
    
    return response.data;
  },

  // Logout
  async logout(): Promise<void> {
    try {
      await api.post('/logout');
    } finally {
      // Limpiar localStorage
      localStorage.removeItem('access_token');
      localStorage.removeItem('user');
    }
  },

  // Obtener usuario actual
  async getCurrentUser(): Promise<User> {
    const response = await api.get<{ user: User }>('/user');
    return response.data.user;
  },

  // Verificar si está autenticado
  isAuthenticated(): boolean {
    return !!localStorage.getItem('access_token');
  },

  // Obtener usuario del localStorage
  getStoredUser(): User | null {
    const userStr = localStorage.getItem('user');
    return userStr ? JSON.parse(userStr) : null;
  },
};
```

### 4. Crear Hook de Autenticación

Crea `hooks/useAuth.ts`:

```typescript
import { useState, useEffect } from 'react';
import { authService, User } from '@/lib/auth';

export const useAuth = () => {
  const [user, setUser] = useState<User | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const storedUser = authService.getStoredUser();
    if (storedUser && authService.isAuthenticated()) {
      setUser(storedUser);
      // Verificar token válido obteniendo el usuario actual
      authService.getCurrentUser()
        .then((currentUser) => setUser(currentUser))
        .catch(() => {
          // Token inválido, limpiar
          authService.logout();
          setUser(null);
        })
        .finally(() => setLoading(false));
    } else {
      setLoading(false);
    }
  }, []);

  const login = async (email: string, password: string) => {
    const response = await authService.login({ email, password });
    setUser(response.user);
    return response;
  };

  const logout = async () => {
    await authService.logout();
    setUser(null);
  };

  return {
    user,
    loading,
    login,
    logout,
    isAuthenticated: !!user,
  };
};
```

### 5. Ejemplo de Componente de Login

Crea `components/LoginForm.tsx`:

```typescript
'use client';

import { useState } from 'react';
import { useAuth } from '@/hooks/useAuth';
import { useRouter } from 'next/navigation';

export default function LoginForm() {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);
  const { login } = useAuth();
  const router = useRouter();

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setLoading(true);

    try {
      await login(email, password);
      router.push('/dashboard');
    } catch (err: any) {
      setError(
        err.response?.data?.message || 
        err.response?.data?.email?.[0] || 
        'Error al iniciar sesión'
      );
    } finally {
      setLoading(false);
    }
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      {error && (
        <div className="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
          {error}
        </div>
      )}
      
      <div>
        <label htmlFor="email" className="block text-sm font-medium">
          Email
        </label>
        <input
          id="email"
          type="email"
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          required
          className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
        />
      </div>

      <div>
        <label htmlFor="password" className="block text-sm font-medium">
          Contraseña
        </label>
        <input
          id="password"
          type="password"
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          required
          className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
        />
      </div>

      <button
        type="submit"
        disabled={loading}
        className="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 disabled:opacity-50"
      >
        {loading ? 'Iniciando sesión...' : 'Iniciar Sesión'}
      </button>
    </form>
  );
}
```

### 6. Ejemplo de Uso de la API

Crea `lib/clientes.ts`:

```typescript
import api from './api';

export interface Cliente {
  id: number;
  nombre: string;
  email: string;
  telefono: string;
  direccion: string;
  estado: string;
  created_at: string;
  updated_at: string;
}

export const clientesService = {
  // Obtener todos los clientes
  async getAll(params?: Record<string, any>) {
    const response = await api.get<{ data: Cliente[] }>('/clientes', { params });
    return response.data;
  },

  // Obtener un cliente por ID
  async getById(id: number) {
    const response = await api.get<{ data: Cliente }>(`/clientes/${id}`);
    return response.data;
  },

  // Crear cliente
  async create(data: Partial<Cliente>) {
    const response = await api.post<{ data: Cliente }>('/clientes', data);
    return response.data;
  },

  // Actualizar cliente
  async update(id: number, data: Partial<Cliente>) {
    const response = await api.put<{ data: Cliente }>(`/clientes/${id}`, data);
    return response.data;
  },

  // Eliminar cliente
  async delete(id: number) {
    await api.delete(`/clientes/${id}`);
  },

  // Estado de cuenta
  async getEstadoCuenta(id: number) {
    const response = await api.get(`/clientes/${id}/estado-cuenta`);
    return response.data;
  },

  // Historial de créditos
  async getHistorialCreditos(id: number) {
    const response = await api.get(`/clientes/${id}/historial-creditos`);
    return response.data;
  },
};
```

### 7. Ejemplo de Componente que Usa la API

```typescript
'use client';

import { useEffect, useState } from 'react';
import { clientesService, Cliente } from '@/lib/clientes';

export default function ClientesList() {
  const [clientes, setClientes] = useState<Cliente[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    loadClientes();
  }, []);

  const loadClientes = async () => {
    try {
      setLoading(true);
      const response = await clientesService.getAll();
      setClientes(response.data);
    } catch (error) {
      console.error('Error al cargar clientes:', error);
    } finally {
      setLoading(false);
    }
  };

  if (loading) {
    return <div>Cargando clientes...</div>;
  }

  return (
    <div>
      <h1>Lista de Clientes</h1>
      <ul>
        {clientes.map((cliente) => (
          <li key={cliente.id}>
            {cliente.nombre} - {cliente.email}
          </li>
        ))}
      </ul>
    </div>
  );
}
```

## 🔒 Protección de Rutas

Crea un componente `components/ProtectedRoute.tsx`:

```typescript
'use client';

import { useEffect } from 'react';
import { useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/useAuth';

export default function ProtectedRoute({ children }: { children: React.ReactNode }) {
  const { isAuthenticated, loading } = useAuth();
  const router = useRouter();

  useEffect(() => {
    if (!loading && !isAuthenticated) {
      router.push('/login');
    }
  }, [isAuthenticated, loading, router]);

  if (loading) {
    return <div>Cargando...</div>;
  }

  if (!isAuthenticated) {
    return null;
  }

  return <>{children}</>;
}
```

## 🌐 Variables de Entorno Next.js

Crea o actualiza `.env.local` en tu proyecto Next.js:

```env
NEXT_PUBLIC_API_URL=http://localhost:8000/api
```

## 📡 Endpoints Disponibles

### Autenticación
- `POST /api/login` - Iniciar sesión
- `POST /api/logout` - Cerrar sesión
- `GET /api/user` - Obtener usuario actual

### Clientes
- `GET /api/clientes` - Listar clientes
- `POST /api/clientes` - Crear cliente
- `GET /api/clientes/{id}` - Obtener cliente
- `PUT /api/clientes/{id}` - Actualizar cliente
- `DELETE /api/clientes/{id}` - Eliminar cliente
- `GET /api/clientes/{id}/estado-cuenta` - Estado de cuenta
- `GET /api/clientes/{id}/historial-creditos` - Historial de créditos

### Créditos
- `GET /api/creditos` - Listar créditos
- `POST /api/creditos` - Crear crédito
- `GET /api/creditos/{id}` - Obtener crédito
- `PUT /api/creditos/{id}` - Actualizar crédito
- `DELETE /api/creditos/{id}` - Eliminar crédito
- `PATCH /api/creditos/{id}/cancelar` - Cancelar crédito
- `GET /api/creditos-vencimientos-proximos` - Vencimientos próximos
- `GET /api/creditos-vencidos` - Créditos vencidos

### Pagos
- `GET /api/pagos` - Listar pagos
- `POST /api/pagos` - Crear pago
- `GET /api/pagos/{id}` - Obtener pago
- `GET /api/pagos/{id}/recibo-pdf` - Descargar recibo PDF

### Reportes
- `GET /api/reportes/cartera-total` - Cartera total
- `GET /api/reportes/cartera-vencida` - Cartera vencida
- `GET /api/reportes/flujo-caja` - Flujo de caja
- `GET /api/reportes/clientes-morosos` - Clientes morosos
- `GET /api/reportes/cobranza-mensual` - Cobranza mensual
- `POST /api/reportes/exportar-excel` - Exportar a Excel

### Dashboard
- `GET /api/dashboard/kpis` - KPIs del dashboard
- `GET /api/dashboard/graficas` - Datos para gráficas

## 🧪 Pruebas

### Usuarios de Prueba
- **Admin**: `admin@creditos.com` / `password`
- **Cobrador**: `cobrador@creditos.com` / `password`

## ⚠️ Notas Importantes

1. **Tokens Bearer**: El backend usa autenticación con tokens Bearer. El token se envía en el header `Authorization: Bearer {token}`.

2. **CORS**: El backend está configurado para aceptar peticiones desde `http://localhost:3000`. Si tu frontend corre en otro puerto, actualiza `CORS_ALLOWED_ORIGINS` en el `.env` del backend.

3. **Almacenamiento de Tokens**: Los tokens se guardan en `localStorage`. Para producción, considera usar cookies httpOnly o un almacenamiento más seguro.

4. **Manejo de Errores**: El interceptor de axios maneja automáticamente los errores 401 (no autorizado) y redirige al login.

5. **TypeScript**: Los ejemplos están en TypeScript. Si usas JavaScript, elimina las anotaciones de tipo.

## 🚀 Siguiente Paso

Una vez configurado, puedes empezar a usar los servicios en tus componentes de Next.js. Recuerda proteger las rutas que requieren autenticación usando el componente `ProtectedRoute`.
