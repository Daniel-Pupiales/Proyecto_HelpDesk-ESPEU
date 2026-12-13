# HelpDesk ESPEU — Avance

Documentación progresiva del proyecto **HelpDesk ESPEU**, cubriendo la inicialización, base de datos/modelos y la capa completa de API REST y servicios backend.

---

## 1. Inicialización Base y Configuración (`01_inicializacion_base`)
- **Dependencias y Entorno**: `composer.json`, `composer.lock`, `.env.example`.
- **Configuración**: `config/app.php`, `config/database.php`.
- **Punto de Entrada**: `public/index.php`, `public/router.php`, `public/.htaccess`.
- **Núcleo, Helpers y Middlewares**: `src/bootstrap.php`, `Response.php`, `Session.php`, `Validator.php`, `ViewHelper.php`, `AuthMiddleware.php`, `RoleMiddleware.php`.

## 2. Base de Datos y Modelos (`02_database_y_modelos`)
- **Scripts de Base de Datos**: `init_indexes.php`, `seed.php`, `export_json.php` y respaldos en `database/export/` (`usuarios.json`, `activos.json`, `tickets.json`).
- **Modelos (`src/Models/`)**: `BaseModel.php`, `UsuarioModel.php`, `ActivoModel.php`, `TicketModel.php`.

## 3. API y Servicios Backend (`03_api_y_servicios_backend`)
- **Puntos de Entrada API (`public/api/`)**: `index.php`, `activos.php`.
- **Enrutamiento (`src/Routes/`)**: `api.php` con rutas REST (`GET`, `POST`, `PUT`, `PATCH`, `DELETE`).
- **Controladores (`src/Controllers/`)**:
  - `AuthController.php`: Autenticación y sesión.
  - `UsuarioController.php`: CRUD de usuarios y técnicos.
  - `ActivoController.php`: CRUD de activos TI y consulta por QR.
  - `TicketController.php`: Gestión de tickets, estados, asignación y comentarios.
  - `DashboardController.php`: Métricas y estadísticas.
  - `ReporteController.php`: Generación de actas en PDF.
- **Servicios de Negocio (`src/Services/`)**:
  - `AuthService.php`: Validación de credenciales.
  - `SlaService.php`: Cálculo de SLA por prioridad (`Crítica`, `Alta`, `Media`, `Baja`) y semáforo.
  - `QrService.php`: Generación de códigos QR con `endroid/qr-code`.
  - `AnalyticsService.php`: Aggregation Pipelines de MongoDB para el dashboard.
  - `PdfService.php`: Actas de cierre en PDF con `dompdf/dompdf`.
