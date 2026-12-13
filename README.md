# HelpDesk ESPEU — Avance

Documentación progresiva del proyecto **HelpDesk ESPEU**, cubriendo toda la arquitectura backend, vistas base y la lógica interactiva de los módulos avanzados (QR, SLA y Dashboard).

---

## 1. Inicialización Base y Configuración (`01_inicializacion_base`)
- Dependencias (`composer.json`, `.env.example`), configuración (`app.php`, `database.php`), enrutamiento público, helpers y middlewares.

## 2. Base de Datos y Modelos (`02_database_y_modelos`)
- Scripts de MongoDB (`init_indexes.php`, `seed.php`, `export_json.php`), exportaciones JSON y modelos (`BaseModel`, `UsuarioModel`, `ActivoModel`, `TicketModel`).

## 3. API y Servicios Backend (`03_api_y_servicios_backend`)
- Rutas REST (`api.php`), controladores (`Auth`, `Usuario`, `Activo`, `Ticket`, `Dashboard`, `Reporte`) y servicios (`AuthService`, `SlaService`, `QrService`, `AnalyticsService`, `PdfService`).

## 4. Frontend, Vistas y Estilos (`04_frontend_vistas_y_estilos`)
- Vistas PHP (`login.php`, `dashboard.php`, `tickets.php`, `activos.php`, `tecnicos.php`), estilos (`app.css`) y JS base (`api.js`, `layout.js`, `login.js`).

## 5. Módulos QR, SLA y Dashboard (`05_modulos_qr_sla_y_dashboard`)
- **Vista del Escáner (`public/escaner.php`)**: Interfaz para lectura de QR por cámara (`html5-qrcode`) o búsqueda manual.
- **Lógica de Módulos JS (`public/assets/js/`)**:
  - `dashboard.js`: Gráficos dinámicos con `Chart.js` y KPIs.
  - `tickets.js`: Gestión de tickets, semáforos SLA y descarga de actas PDF.
  - `activos.js`: Administración de activos e impresión de códigos QR.
  - `tecnicos.js`: Gestión de técnicos y asignación de incidencias.
  - `escaner.js`: Lectura QR en tiempo real y creación rápida de tickets.
- **Códigos QR Generados (`public/storage/qr/`)**: 12 imágenes PNG de activos iniciales (`ACT-*.png`).
