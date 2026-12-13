# HelpDesk ESPEU — Avance Acumulado (Hasta Parte 02: Base de Datos y Modelos)

Documentación progresiva del proyecto **HelpDesk ESPEU**, cubriendo desde la inicialización base hasta la capa de base de datos y modelos.

---

## 1. Inicialización Base y Configuración (`01_inicializacion_base`)
- **Dependencias y Entorno**: `composer.json`, `composer.lock`, `.env.example`.
- **Configuración**: `config/app.php`, `config/database.php`.
- **Punto de Entrada**: `public/index.php`, `public/router.php`, `public/.htaccess`.
- **Núcleo, Helpers y Middlewares**: `src/bootstrap.php`, `Response.php`, `Session.php`, `Validator.php`, `ViewHelper.php`, `AuthMiddleware.php`, `RoleMiddleware.php`.

## 2. Base de Datos y Modelos (`02_database_y_modelos`)
- **Scripts de Base de Datos (`database/`)**:
  - `database/init_indexes.php`: Creación de índices optimizados en MongoDB para `usuarios`, `activos` y `tickets`.
  - `database/seed.php`: Poblado inicial con usuarios, activos TI y tickets de ejemplo.
  - `database/export_json.php`: Exportación de colecciones a JSON.
- **Respaldos JSON (`database/export/`)**: `usuarios.json`, `activos.json`, `tickets.json`.
- **Modelos (`src/Models/`)**:
  - `BaseModel.php`: Operaciones base de acceso a MongoDB.
  - `UsuarioModel.php`: Gestión de usuarios, roles y credenciales.
  - `ActivoModel.php`: Gestión de activos TI, códigos QR y ubicaciones.
  - `TicketModel.php`: Gestión de tickets con documentos anidados (`comentarios`, `historial_estados`).
