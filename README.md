# 🚗 AutoRent — Sistema de Alquiler de Vehículos

Aplicación web para gestión de alquiler de carros. Desarrollada con PHP, MariaDB y JavaScript vanilla sobre XAMPP.

## Stack tecnológico

| Capa | Tecnología |
|------|-----------|
| Frontend | HTML5 + CSS3 + JavaScript (SPA) |
| Backend | PHP 8.x |
| Base de datos | MariaDB (via XAMPP) |
| Servidor | Apache (XAMPP) |

## Funcionalidades

- Registro e inicio de sesión de usuarios
- Catálogo de vehículos con búsqueda y filtros
- Reserva de vehículos con cálculo de costos en tiempo real
- Historial de reservas con opción de cancelación
- Panel de administración (vehículos, reservas, estadísticas)

## Instalación

### Requisitos
- XAMPP (Apache + MariaDB + PHP 8.x)

### Pasos

1. Clona el repositorio en `htdocs`:
   ```bash
   cd C:/xampp/htdocs
   git clone https://github.com/tu-usuario/autorent.git
   ```

2. Importa la base de datos en phpMyAdmin:
   - Abre `http://localhost/phpmyadmin`
   - Crea una nueva base de datos llamada `autorent` (o importa el SQL directamente)
   - Importa el archivo `sql/autorent.sql`

3. Inicia Apache y MySQL desde el panel de XAMPP.

4. Abre el navegador en:
   ```
   http://localhost/autorent
   ```

## Usuarios de prueba

| Rol | Correo | Contraseña |
|-----|--------|------------|
| Admin | admin@autorent.com | 123456 |
| Cliente | juan@gmail.com | 123456 |
| Cliente | maria@gmail.com | 123456 |

## Estructura del proyecto

```
autorent/
├── index.php          # Login / Registro
├── dashboard.php      # Panel principal
├── vehiculos.php      # Catálogo y reservas
├── reservas.php       # Historial de reservas
├── admin.php          # Panel admin
├── logout.php
├── config/
│   └── db.php         # Conexión a BD
├── api/
│   ├── auth.php       # Login / Registro
│   ├── vehiculos.php  # CRUD vehículos
│   └── reservas.php   # CRUD reservas y pagos
├── css/
│   └── style.css
└── sql/
    └── autorent.sql   # Script de base de datos
```

## Autores

Desarrollado como proyecto universitario — Universidad Manuela Beltrán, 2026.
