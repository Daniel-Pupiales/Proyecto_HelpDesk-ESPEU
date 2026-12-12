# Parte 01: Inicialización Base y Configuración

Esta carpeta contiene la estructura inicial, configuración del entorno, dependencias de PHP y utilidades base (Helpers y Middlewares) del proyecto **HelpDesk ESPEU**.

## Estado del Avance: Completado (100%)

### Archivos y Componentes Implementados

1. **Gestión de Dependencias y Entorno**
   - `composer.json` y `composer.lock`: Definición y bloqueo de dependencias PHP (`mongodb/mongodb`, `endroid/qr-code`, `dompdf/dompdf`, etc.).
   - `.env.example`: Plantilla de variables de entorno para conexión a MongoDB, URL base y configuración de la aplicación.

2. **Configuración (`config/`)**
   - `config/app.php`: Configuración general de la aplicación, zona horaria y parámetros globales.
   - `config/database.php`: Configuración de conexión a MongoDB.

3. **Punto de Entrada y Enrutamiento Público (`public/`)**
   - `public/index.php`: Punto de entrada principal de la aplicación.
   - `public/router.php`: Enrutador para el servidor integrado de PHP (`php -S`).
   - `public/.htaccess`: Reglas de reescritura para Apache.

4. **Núcleo, Helpers y Middlewares (`src/`)**
   - `src/bootstrap.php`: Inicialización de autoloading, variables de entorno y configuración.
   - `src/Helpers/Response.php`: Estandarización de respuestas JSON y códigos de estado HTTP.
   - `src/Helpers/Session.php`: Manejo de sesiones de usuario.
   - `src/Helpers/Validator.php`: Validación de datos de entrada.
   - `src/Helpers/ViewHelper.php`: Funciones auxiliares para las vistas PHP.
   - `src/Middleware/AuthMiddleware.php`: Verificación de autenticación de usuarios.
   - `src/Middleware/RoleMiddleware.php`: Control de acceso basado en roles (RBAC).
