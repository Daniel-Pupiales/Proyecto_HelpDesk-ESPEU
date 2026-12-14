# Guía de Control de Versiones en GitHub (V0.1 — V1.0)

Esta guía organiza los archivos del proyecto por versión para registrar el desarrollo progresivo en GitHub usando ramas `main`, `develop` y ramas `feature/*`.

> **Importante:** Ejecute estos comandos manualmente cuando esté listo para publicar en su repositorio remoto.

## 1. Inicialización del repositorio y ramas base

```powershell
git init
git checkout -b main
git branch develop
```

## 2. Mapeo de archivos y commits por versión

### `feature/v0.1-estructura` — Estructura inicial y configuración
- Archivos:
  - `.env.example`
  - `.gitignore`
  - `composer.json`
  - `composer.lock`
  - `config/app.php`
  - `src/bootstrap.php`
  - `src/Helpers/Response.php`
  - `src/Helpers/Validator.php`
  - `public/.htaccess`
  - `public/router.php`
  - `public/storage/qr/.gitkeep`
  - `storage/logs/.gitkeep`
  - `storage/sessions/.gitkeep`
- Comandos sugeridos:
  ```powershell
  git checkout -b feature/v0.1-estructura develop
  git add .env.example .gitignore composer.json composer.lock config/app.php src/bootstrap.php src/Helpers/Response.php src/Helpers/Validator.php public/.htaccess public/storage/qr/.gitkeep storage/logs/.gitkeep
  git commit -m "feat(v0.1): estructura inicial modular, Composer y helpers JSON"
  git checkout develop
  git merge --no-ff feature/v0.1-estructura
  ```

### `feature/v0.2-activos` — MongoDB y gestión de activos
- Archivos:
  - `config/database.php`
  - `src/Models/BaseModel.php`
  - `src/Models/ActivoModel.php`
  - `src/Controllers/ActivoController.php`
  - `database/init_indexes.php`
  - `public/activos.php`
  - `public/assets/js/activos.js`
- Comandos sugeridos:
  ```powershell
  git checkout -b feature/v0.2-activos develop
  git add config/database.php src/Models/BaseModel.php src/Models/ActivoModel.php src/Controllers/ActivoController.php database/init_indexes.php public/activos.php public/assets/js/activos.js
  git commit -m "feat(v0.2): conexión MongoDB, índices y CRUD de activos TI"
  git checkout develop
  git merge --no-ff feature/v0.2-activos
  ```

### `feature/v0.3-autenticacion` — Autenticación y roles (2 roles)
- Archivos:
  - `src/Helpers/Session.php`
  - `src/Middleware/AuthMiddleware.php`
  - `src/Middleware/RoleMiddleware.php`
  - `src/Models/UsuarioModel.php`
  - `src/Services/AuthService.php`
  - `src/Controllers/AuthController.php`
  - `src/Controllers/UsuarioController.php`
  - `public/login.php`
  - `public/assets/js/login.js`
  - `public/tecnicos.php`
  - `public/assets/js/tecnicos.js`
- Comandos sugeridos:
  ```powershell
  git checkout -b feature/v0.3-autenticacion develop
  git add src/Helpers/Session.php src/Middleware/ src/Models/UsuarioModel.php src/Services/AuthService.php src/Controllers/AuthController.php src/Controllers/UsuarioController.php public/login.php public/assets/js/login.js public/tecnicos.php public/assets/js/tecnicos.js
  git commit -m "feat(v0.3): autenticación con sesiones seguras, RBAC de 2 roles y administración de técnicos"
  git checkout develop
  git merge --no-ff feature/v0.3-autenticacion
  ```

### `feature/v0.4-tickets-api` — API REST y tickets con documentos anidados
- Archivos:
  - `src/Models/TicketModel.php`
  - `src/Controllers/TicketController.php`
  - `src/Routes/api.php`
  - `public/api/index.php`
  - `public/api/activos.php`
  - `public/tickets.php`
  - `public/assets/js/tickets.js`
  - `public/assets/js/api.js`
- Comandos sugeridos:
  ```powershell
  git checkout -b feature/v0.4-tickets-api develop
  git add src/Models/TicketModel.php src/Controllers/TicketController.php src/Routes/api.php public/api/ public/tickets.php public/assets/js/tickets.js public/assets/js/api.js
  git commit -m "feat(v0.4): API REST JSON y gestión de tickets con comentarios e historial anidado"
  git checkout develop
  git merge --no-ff feature/v0.4-tickets-api
  ```

### `feature/v0.5-sla` — Control automático de SLA y semáforo
- Archivos:
  - `src/Services/SlaService.php`
- Comandos sugeridos:
  ```powershell
  git checkout -b feature/v0.5-sla develop
  git add src/Services/SlaService.php
  git commit -m "feat(v0.5): cálculo automático de SLA por prioridad y semáforo visual"
  git checkout develop
  git merge --no-ff feature/v0.5-sla
  ```

### `feature/v0.6-qr` — Generación y lectura real de QR
- Archivos:
  - `src/Services/QrService.php`
  - `public/escaner.php`
  - `public/assets/js/escaner.js`
- Comandos sugeridos:
  ```powershell
  git checkout -b feature/v0.6-qr develop
  git add src/Services/QrService.php public/escaner.php public/assets/js/escaner.js
  git commit -m "feat(v0.6): generación QR con Endroid y lectura en vivo con html5-qrcode"
  git checkout develop
  git merge --no-ff feature/v0.6-qr
  ```

### `feature/v0.7-dashboard` — Dashboard analítico con Aggregation Pipelines y Chart.js
- Archivos:
  - `src/Services/AnalyticsService.php`
  - `src/Controllers/DashboardController.php`
  - `public/dashboard.php`
  - `public/assets/js/dashboard.js`
- Comandos sugeridos:
  ```powershell
  git checkout -b feature/v0.7-dashboard develop
  git add src/Services/AnalyticsService.php src/Controllers/DashboardController.php public/dashboard.php public/assets/js/dashboard.js
  git commit -m "feat(v0.7): dashboard gerencial con MongoDB Aggregation Pipelines y Chart.js"
  git checkout develop
  git merge --no-ff feature/v0.7-dashboard
  ```

### `feature/v0.8-reportes` — Reportes PDF con Dompdf
- Archivos:
  - `src/Services/PdfService.php`
  - `src/Controllers/ReporteController.php`
- Comandos sugeridos:
  ```powershell
  git checkout -b feature/v0.8-reportes develop
  git add src/Services/PdfService.php src/Controllers/ReporteController.php
  git commit -m "feat(v0.8): generación de actas de cierre en PDF con Dompdf y QR incrustado"
  git checkout develop
  git merge --no-ff feature/v0.8-reportes
  ```

### `feature/v0.9-integracion` — Interfaz, datos semilla, pruebas y documentación
- Archivos:
  - `src/Helpers/ViewHelper.php`
  - `public/index.php`
  - `public/assets/css/app.css`
  - `public/assets/js/layout.js`
  - `database/seed.php`
  - `database/export_json.php`
  - `database/export/`
  - `tests/verify_system.php`
  - `docs/postman_collection.json`
  - `docs/CREDENCIALES_PRUEBA.md`
  - `docs/INSTALACION_QR_RED_LOCAL.md`
  - `docs/GUIA_GIT_VERSIONES.md`
  - `README.md`
- Comandos sugeridos:
  ```powershell
  git checkout -b feature/v0.9-integracion develop
  git add src/Helpers/ViewHelper.php public/index.php public/assets/css/app.css public/assets/js/layout.js database/ tests/ docs/ README.md
  git commit -m "feat(v0.9): integración UI responsive, datos semilla, pruebas y colección Postman"
  git checkout develop
  git merge --no-ff feature/v0.9-integracion
  ```

### `v1.0` — Consolidación en `main`
```powershell
git checkout main
git merge --no-ff develop -m "release(v1.0): sistema completo HelpDesk ESPEU listo para sustentación"
git tag -a v1.0.0 -m "Versión final 1.0 HelpDesk ESPEU"
```
