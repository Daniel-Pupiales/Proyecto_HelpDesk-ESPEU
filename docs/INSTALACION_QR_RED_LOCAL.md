# Guía de Pruebas QR desde Teléfono Móvil en Red Local (Wi-Fi)

Para demostrar el **Módulo C (Lectura real de códigos QR con `html5-qrcode`)** desde un teléfono inteligente conectado a la misma red Wi-Fi que el servidor XAMPP/PHP, es necesario considerar las políticas de seguridad de los navegadores modernos.

## 1. Requisitos de acceso a cámara (`getUserMedia`)

Los navegadores móviles (Chrome Android, Safari iOS) **solo habilitan el acceso a la cámara web** en contextos seguros (**HTTPS** o `localhost` en el propio equipo).  
Si accede desde el celular mediante `http://192.168.x.x/...`, el navegador bloqueará `navigator.mediaDevices.getUserMedia` por seguridad.

### Opciones recomendadas para pruebas y sustentación en vivo

#### Opción A (Más rápida para sustentación): Túnel HTTPS con `ngrok` o `cloudflared`
1. En la laptop donde corre XAMPP (puerto 80), ejecute:
   ```powershell
   ngrok http 80
   ```
2. Copie la URL HTTPS generada (ej. `https://xxxx.ngrok-free.app/Espe/PROYECTO_WEB2/public/`).
3. Ábrala en el navegador del celular, inicie sesión y entre a **Escáner QR**.
4. Conceda permiso de cámara y apunte a cualquier etiqueta QR impresa o mostrada en pantalla.

#### Opción B (Red local pura sin internet): Certificado SSL en Apache XAMPP
1. Configure un VirtualHost SSL en `C:\xampp\apache\conf\extra\httpd-ssl.conf` apuntando a `C:\xampp\htdocs\Espe\PROYECTO_WEB2\public`.
2. Asegúrese de que el Firewall de Windows permita tráfico entrante TCP al puerto **443** (o **80**) en perfil de red privada.
3. Acceda desde el celular mediante `https://<IP-LOCAL-LAPTOP>/escaner.php` y acepte el certificado local de desarrollo.

## 2. Flujo de prueba durante la sustentación

1. En la computadora, abra **Activos TI y QR**, seleccione un equipo (ej. `ACT-LAB01-001`) y muestre o imprima su etiqueta QR.
2. En el teléfono conectado al sistema, abra **Escáner QR** y presione **Iniciar Cámara**.
3. Al leer el QR:
   - `html5-qrcode` captura el texto `ACT-LAB01-001`.
   - JavaScript ejecuta `GET /api/activos?codigo=ACT-LAB01-001`.
   - La API consulta MongoDB y devuelve la ficha del activo + historial de tickets.
   - El técnico puede pasar un ticket abierto a **En Proceso** en sitio o crear un nuevo ticket con los datos del equipo precargados.
