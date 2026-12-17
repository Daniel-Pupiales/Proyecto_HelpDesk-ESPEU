# HelpDesk ESPEU — Mesa de Ayuda y Gestión de Tickets TI con SLA e Identificación por Código QR

Aplicación web cliente-servidor para el **Departamento de Soporte Técnico de la ESPEU** que centraliza la gestión de incidencias TI, automatiza la identificación de equipos mediante **códigos QR leídos desde un dispositivo externo**, controla tiempos de respuesta (**SLA**) con alertas visuales, ofrece un **dashboard analítico en tiempo real** basado en *Aggregation Pipelines* de MongoDB y genera **Actas de Cierre en PDF**.

---

## 1. Contexto y Problemática

El departamento de Soporte Técnico de la ESPEU enfrenta retrasos en la atención de incidencias debido a:

- El registro manual de fallas informáticas.
- La falta de trazabilidad sobre el historial técnico de cada equipo de cómputo.
- La ausencia de métricas objetivas para medir los tiempos de atención mediante **SLA (Service Level Agreement)**.

Este sistema resuelve dichas limitaciones integrando una **API RESTful en PHP 8**, persistencia **NoSQL en MongoDB**, etiquetado y lectura real de **códigos QR**, monitoreo visual de **SLA** y reportería gerencial.

---

## 2. Objetivos del Proyecto

### Objetivo General
Diseñar e implementar un sistema web de Mesa de Ayuda (HelpDesk) basado en arquitectura cliente-servidor con API REST en PHP, base de datos NoSQL en MongoDB, gestión de dependencias con Composer, visualización de datos estadísticos y lectura de códigos QR mediante un dispositivo externo.

### Objetivos Específicos
1. Modelar colecciones NoSQL en MongoDB aprovechando **documentos anidados** para el historial de comentarios y seguimiento de estados.
2. Construir una **API RESTful segura en PHP** que intercambie datos exclusivamente en formato **JSON** (`Content-Type: application/json`), respetando los verbos HTTP y códigos de estado estándar.
3. Integrar la **generación y lectura de códigos QR** para agilizar la apertura y consulta de tickets asociados a un activo físico.
4. Desarrollar un **dashboard gerencial** con gráficos dinámicos y **exportación de actas de cierre en PDF**.

---

## 3. Stack Tecnológico Obligatorio

| Capa / Componente | Tecnología Implementada |
| :--- | :--- |
| **Backend y API** | PHP 8.x (arquitectura modular PSR-4 / API RESTful) |
| **Base de Datos** | MongoDB (local o MongoDB Atlas) |
| **Gestor de Dependencias** | Composer (`mongodb/mongodb`, `dompdf/dompdf`, `endroid/qr-code`, `vlucas/phpdotenv`) |
| **Intercambio de Datos** | JSON (`application/json`) |
| **Frontend** | HTML5, CSS3, Bootstrap 5, JavaScript (Fetch API) |
| **Visualización de Datos** | Chart.js 4 |
| **Lectura QR (Dispositivo Externo)** | Cámara de smartphone/tablet en red local con `html5-qrcode` + endpoint compatible con escáner HID (`/api/activos.php?codigo=...`) |
| **Pruebas de API** | Bruno (OpenCollection YAML en `docs/bruno/`) |

---

## 4. Módulos Funcionales

### Módulo A: Autenticación y Roles (RBAC)
- Inicio y cierre de sesión con contraseñas cifradas mediante `password_hash` (bcrypt) y `password_verify`.
- Sesiones seguras (`HttpOnly`, `SameSite=Lax`, regeneración de ID de sesión) y protección de rutas tanto en vistas como en endpoints JSON (`401`/`403`).
- **Dos roles definidos:**
  - **Administrador / Técnico (`admin_tecnico`):** gestiona activos TI y códigos QR, administra técnicos, atiende y asigna tickets, cambia estados, consulta el dashboard analítico y genera actas PDF.
  - **Usuario Final (`usuario_final`):** reporta incidencias, escanea equipos por QR, consulta únicamente sus propios tickets, revisa estados/comentarios y descarga sus actas.

### Módulo B: Gestión de Activos TI y Generación de QR
- CRUD completo de activos tecnológicos (`Laptops`, `Impresoras`, `Proyectores`, `Switches`, `Otros dispositivos tecnológicos`) en la colección `activos`.
- Generación automática de etiqueta QR PNG única por cada equipo usando `endroid/qr-code` (almacenada en `public/storage/qr/`), con vista previa, impresión y descarga (`GET /api/activos/{id}/qr`).

### Módulo C: Lectura de Código QR con Dispositivo Externo
- **Modalidad 2 — Dispositivo Móvil / Tablet (`public/escaner.php` + `html5-qrcode`):** el usuario o técnico escanea la etiqueta QR física con la cámara del celular conectado a la misma red Wi-Fi. JavaScript captura el código del activo, consulta `GET /api/activos?codigo=ACT-...`, muestra la ficha del equipo y su historial de incidencias, permite cambiar tickets abiertos a **En Proceso** en sitio y precarga el formulario para abrir un nuevo ticket.
- **Compatibilidad Modalidad 1 — Escáner Óptico USB/Bluetooth (HID):** endpoint directo `GET /api/activos.php?codigo=ACT-...` y carga por parámetro `escaner.php?codigo=ACT-...`.

### Módulo D: Gestión de Tickets y Control de SLA
- Registro de incidencias, asignación a técnicos activos obtenidos dinámicamente desde MongoDB, transiciones de estado (`Abierto`, `En Proceso`, `Resuelto`, `Cerrado`) y registro de **`comentarios`** e **`historial_estados`** como **documentos anidados** dentro de cada ticket.
- **Cálculo automático de SLA por prioridad:**

| Prioridad | Tiempo Límite SLA | Semáforo Verde | Semáforo Amarillo | Semáforo Rojo |
| :--- | :--- | :--- | :--- | :--- |
| **Crítica** | 2 horas | > 25% restante | ≤ 25% restante (≤ 30 min) | Tiempo vencido |
| **Alta** | 4 horas | > 25% restante | ≤ 25% restante (≤ 1h) | Tiempo vencido |
| **Media** | 12 horas | > 25% restante | ≤ 25% restante (≤ 3h) | Tiempo vencido |
| **Baja** | 24 horas | > 25% restante | ≤ 25% restante (≤ 6h) | Tiempo vencido |

- Al cambiar a `Resuelto` o `Cerrado`, se congela `fecha_resolucion` y se calcula `sla_cumplido = (fecha_resolucion <= fecha_limite_sla)`.

### Módulo E: Dashboard Analítico y Reportes PDF
- **Dashboard (`public/dashboard.php` + `AnalyticsService.php`):** alimentado exclusivamente por **Aggregation Pipelines** de MongoDB (`$group`, `$lookup`, `$unwind`, `$addFields`, `$cond`, `$dateToString`, `$sort`) que retornan JSON para renderizar:
  1. **Gráfico de Dona:** distribución de tickets por estado.
  2. **Gráfico de Barras:** carga de tickets atendidos por técnico (resueltos vs. activos).
  3. **Gráfico de Barras Agrupadas:** cumplimiento vs. incumplimiento de SLA por semana o mes.
  - Además de 5 KPIs en tiempo real: Total, Abiertos, En Proceso, Resueltos/Cerrados y SLA Incumplido.
- **Acta de Cierre en PDF (`PdfService.php` + `dompdf/dompdf`):** descargable en `GET /api/reportes/ticket/{id}/pdf`, incluye código del ticket, descripción, ficha del activo, **código QR incrustado**, técnico responsable, prioridad, tiempos SLA, historial completo de comentarios y espacio de firmas de conformidad.

---

## 5. Modelado NoSQL en MongoDB

El sistema utiliza 3 colecciones principales con validadores `$jsonSchema` e índices definidos en `database/init_indexes.php`:

1. **`usuarios`**: almacena cuentas (`admin_tecnico` y `usuario_final`), `password_hash`, `departamento`, `especialidad` y estado `activo`. Índice único en `email`.
2. **`activos`**: inventario de equipos con `codigo`, `nombre`, `categoria`, `marca`, `modelo`, `numero_serie`, `ubicacion`, `estado`, `qr_contenido` y `qr_imagen_path`. Índices únicos en `codigo` y `numero_serie`.
3. **`tickets`**: incidencias con referencias `ObjectId` a `activo_id`, `solicitante_id` y `tecnico_id`, campos de control SLA (`sla_horas`, `fecha_creacion`, `fecha_limite_sla`, `fecha_resolucion`, `sla_cumplido`) y **arreglos de documentos anidados**:
   - `comentarios[]`: `{ id, usuario_id, usuario_nombre, usuario_rol, mensaje, fecha }`
   - `historial_estados[]`: `{ estado_anterior, estado_nuevo, usuario_id, usuario_nombre, observacion, fecha }`

---

## 6. Endpoints de la API REST (`application/json`)

Base por defecto en XAMPP: `http://localhost/Espe/Proyecto_HelpDesk-ESPEU/public/api`

| Método | Endpoint | Descripción | Roles | Códigos HTTP |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/health` | Verifica API y conexión (`ping`) a MongoDB | Público | `200`, `500` |
| `POST` | `/auth/login` | Inicia sesión y crea cookie segura | Público | `200`, `400`, `401`, `403` |
| `POST` | `/auth/logout` | Cierra la sesión activa | Autenticado | `200` |
| `GET` | `/auth/me` | Devuelve el usuario autenticado actual | Autenticado | `200`, `401` |
| `GET` | `/usuarios` | Lista usuarios (filtro opcional `?rol=`) | `admin_tecnico` | `200`, `401`, `403` |
| `GET` | `/tecnicos` | Lista técnicos (`?activos=1` para asignaciones) | `admin_tecnico` | `200`, `401`, `403` |
| `POST` | `/usuarios` | Registra un nuevo técnico o usuario final | `admin_tecnico` | `201`, `400`, `403`, `409` |
| `PUT` | `/usuarios/{id}` | Actualiza datos o contraseña de un usuario | `admin_tecnico` | `200`, `400`, `404`, `409` |
| `PATCH` | `/usuarios/{id}/estado` | Activa o desactiva un técnico (`{ activo }`) | `admin_tecnico` | `200`, `400`, `404` |
| `GET` | `/activos` | Lista activos o consulta por `?codigo=ACT-...` | Ambos | `200`, `401`, `404` |
| `GET` | `/activos/{id}` | Obtiene detalle e historial de un activo | Ambos | `200`, `404` |
| `GET` | `/activos/{id}/qr` | Descarga o visualiza la imagen PNG del QR | Ambos | `200`, `404` |
| `POST` | `/activos` | Crea un activo y genera su QR automáticamente | `admin_tecnico` | `201`, `400`, `403`, `409` |
| `PUT` | `/activos/{id}` | Actualiza un activo y regenera su QR | `admin_tecnico` | `200`, `400`, `404`, `409` |
| `DELETE` | `/activos/{id}` | Elimina un activo y su archivo QR | `admin_tecnico` | `200`, `403`, `404` |
| `GET` | `/tickets` | Lista tickets (scoped al usuario si es `usuario_final`) | Ambos | `200`, `401` |
| `GET` | `/tickets/{id}` | Detalle de ticket con SLA, comentarios e historial | Ambos* | `200`, `403`, `404` |
| `POST` | `/tickets` | Crea un ticket y calcula `fecha_limite_sla` | Ambos | `201`, `400`, `404` |
| `PATCH` | `/tickets/{id}/asignar` | Asigna un técnico activo al ticket | `admin_tecnico` | `200`, `400`, `403`, `404` |
| `PATCH` | `/tickets/{id}/estado` | Cambia estado y registra en `historial_estados` | `admin_tecnico` | `200`, `400`, `403`, `404` |
| `POST` | `/tickets/{id}/comentarios` | Agrega un comentario anidado al ticket | Ambos* | `201`, `400`, `403`, `404` |
| `DELETE` | `/tickets/{id}` | Elimina un ticket | `admin_tecnico` | `200`, `403`, `404` |
| `GET` | `/dashboard?periodo=semana\|mes` | KPIs y datos de los 3 gráficos (Aggregation Pipeline) | `admin_tecnico` | `200`, `403` |
| `GET` | `/dashboard/mi-resumen` | Resumen personal de tickets | Ambos | `200`, `401` |
| `GET` | `/reportes/ticket/{id}/pdf` | Genera y descarga el Acta de Cierre en PDF | Ambos* | `200`, `403`, `404` |

*\*Los usuarios con rol `usuario_final` solo pueden consultar, comentar o descargar actas de sus propios tickets.*

---

## 7. Estructura del Proyecto

    Proyecto_HelpDesk-ESPEU/
    ├── .env.example                # Plantilla de variables de entorno
    ├── .gitignore                  # Exclusión de vendor, .env y archivos temporales
    ├── composer.json               # Dependencias PHP y autoload PSR-4
    ├── config/
    │   ├── app.php                 # Carga de .env, zona horaria y configuración SLA
    │   └── database.php            # Conexión singleton a MongoDB
    ├── database/
    │   ├── init_indexes.php        # Validadores JSON Schema e índices MongoDB
    │   ├── seed.php                # Datos semilla: 6 usuarios, 12 activos con QR y 18 tickets
    │   ├── export_json.php         # Exportador de colecciones a JSON
    │   └── export/                 # Colecciones exportadas listas para mongoimport/Compass
    │       ├── usuarios.json
    │       ├── activos.json
    │       └── tickets.json
    ├── docs/
    │   └── bruno/                  # Colección OpenCollection YAML para pruebas en Bruno
    │       ├── opencollection.yml
    │       ├── environments/
    │       └── 00-Salud ... 05-Dashboard-Reportes/
    ├── public/
    │   ├── .htaccess               # Reglas mod_rewrite para /api/...
    │   ├── api/                    # Front controller API (index.php, activos.php)
    │   ├── assets/                 # CSS institucional y módulos JS (Fetch API, Chart.js, html5-qrcode)
    │   ├── storage/qr/             # Etiquetas QR PNG generadas por activo
    │   └── *.php                   # Vistas web (login, dashboard, activos, tickets, escaner, tecnicos)
    ├── src/
    │   ├── Controllers/            # Controladores REST
    │   ├── Helpers/                # Response JSON, Validator, Session, ViewHelper
    │   ├── Middleware/             # AuthMiddleware y RoleMiddleware
    │   ├── Models/                 # BaseModel, UsuarioModel, ActivoModel, TicketModel
    │   ├── Routes/api.php          # Enrutador RESTful central
    │   └── Services/               # AuthService, SlaService, QrService, AnalyticsService, PdfService
    └── tests/
        └── verify_system.php       # Pruebas unitarias locales (Auth, SLA, QR, PDF y ping MongoDB)

---

## 8. Instalación y Despliegue

### Requisitos Previos
- **PHP 8.1+** con extensiones `mongodb`, `gd`, `mbstring`, `openssl`, `curl` y `json`.
- **Composer 2.x**.
- **MongoDB Community Server** (puerto `27017`) o una instancia de **MongoDB Atlas**.
- **Apache (XAMPP)** con `mod_rewrite` habilitado.

### Pasos de Instalación

1. **Clonar el repositorio:**

       git clone https://github.com/Daniel-Pupiales/Proyecto_HelpDesk-ESPEU.git
       cd Proyecto_HelpDesk-ESPEU

2. **Instalar dependencias con Composer:**

       composer install

3. **Configurar variables de entorno:**

       Copy-Item .env.example .env

   Editar `.env` indicando `MONGODB_URI` (local `mongodb://127.0.0.1:27017` o cadena de MongoDB Atlas), `MONGODB_DB=helpdesk_espeu` y `APP_URL`.

4. **Inicializar índices y cargar datos semilla (6 usuarios, 12 activos con QR y 18 tickets):**

       php database/seed.php

   *(Opcionalmente puede importar `database/export/usuarios.json`, `activos.json` y `tickets.json` desde MongoDB Compass o `mongoimport`).*

5. **Ejecutar la aplicación en XAMPP:**
   - Iniciar Apache en XAMPP y acceder a: `http://localhost/Espe/Proyecto_HelpDesk-ESPEU/public/`

6. **Ejecutar el script de verificación técnica:**

       php tests/verify_system.php

---

## 9. Cuentas de Prueba (Datos Semilla)

> Credenciales ficticias exclusivas para demostración y evaluación académica.

**Contraseña para todas las cuentas semilla:** `espe123`

| Rol | Nombre | Correo | Estado |
| :--- | :--- | :--- | :--- |
| **Administrador / Técnico** | Daniel Pupiales | `admin.ti@espeu.edu.ec` | Activo |
| **Administrador / Técnico** | Jackeline Rodriguez | `jackeline.tecnico@espeu.edu.ec` | Activo |
| **Administrador / Técnico** | Daniel Andres | `andres.tecnico@espeu.edu.ec` | Activo |
| **Administrador / Técnico** | Jackeline Nicole | `nicole.inactivo@espeu.edu.ec` | Inactivo *(prueba de bloqueo)* |
| **Usuario Final** | Darwin Arias | `docente@espeu.edu.ec` | Activo |
| **Usuario Final** | Alpa Cino | `estudiante@espeu.edu.ec` | Activo |

---

## 10. Pruebas de la API con Bruno (OpenCollection YAML)

La colección de pruebas ejecutable se encuentra versionada como código en `docs/bruno/`:

1. Abrir **Bruno** → **Open Collection** → seleccionar la carpeta `docs/bruno`.
2. Elegir el entorno **`Local`** (`http://localhost/Espe/Proyecto_HelpDesk-ESPEU/public/api`).
3. Ejecutar primero **`01-Auth / Login Administrador Tecnico`** (Bruno conserva la cookie de sesión PHP automáticamente).
4. Probar las carpetas `02-Tecnicos`, `03-Activos`, `04-Tickets` y `05-Dashboard-Reportes` (los scripts post-respuesta actualizan automáticamente las variables `activo_id`, `ticket_id` y `tecnico_id`).

---

## 11. Lectura QR en Vivo desde Teléfono Móvil (Sustentación)

Los navegadores móviles requieren un contexto seguro (**HTTPS**) para habilitar la cámara (`navigator.mediaDevices.getUserMedia`) cuando se accede desde otro dispositivo en la red local:

1. Con XAMPP corriendo en el puerto `80`, exponga un túnel HTTPS temporal (por ejemplo `ngrok http 80`) o habilite SSL local en Apache (`443`).
2. Abra la URL HTTPS desde el celular, inicie sesión y vaya a **Escáner QR** (`escaner.php`).
3. Presione **Iniciar Cámara**, enfoque cualquier etiqueta QR impresa o mostrada en pantalla (ej. `ACT-LAB01-001`) y valide la consulta en vivo a MongoDB, el historial del equipo y el formulario de ticket precargado.