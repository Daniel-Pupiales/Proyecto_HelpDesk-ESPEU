# HelpDesk ESPEU — Avance Acumulado (Hasta Parte 06: Documentación y Pruebas)

Documentación progresiva del proyecto **HelpDesk ESPEU**, consolidando todas las fases de desarrollo desde la inicialización hasta la documentación final y pruebas del sistema.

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
- Escáner QR (`escaner.php`), lógica JS de módulos (`dashboard.js`, `tickets.js`, `activos.js`, `tecnicos.js`, `escaner.js`) y 12 códigos QR en `public/storage/qr/`.

## 6. Documentación y Pruebas (`06_documentacion_y_pruebas`)
- **Documentación (`docs/`)**:
  - `INFORME_COMPLETO_PROYECTO.docx`: Informe completo del proyecto.
  - `CREDENCIALES_PRUEBA.md`: Credenciales de acceso por rol.
  - `INSTALACION_QR_RED_LOCAL.md`: Guía de configuración en red local y HTTPS para cámara QR.
  - `GUIA_GIT_VERSIONES.md`: Flujo de trabajo con Git.
  - `postman_collection.json`: Colección de pruebas de la API REST.
- **Pruebas (`tests/`)**:
  - `verify_system.php`: Script de verificación integral del sistema.
