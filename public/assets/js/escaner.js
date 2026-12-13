document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('scannerRoot');
    if (!root) return;

    const isAdmin = root.dataset.role === 'admin_tecnico';
    const cameraSelect = document.getElementById('cameraSelect');
    const btnStart = document.getElementById('btnStartScan');
    const btnStop = document.getElementById('btnStopScan');
    const statusMsg = document.getElementById('scanStatusMsg');
    const httpsBox = document.getElementById('httpsWarningBox');

    if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
        httpsBox.classList.remove('d-none');
    }

    let html5QrCode = null;
    let isScanning = false;
    let lastDecoded = '';
    let lastScanTime = 0;

    const extractAssetCode = (rawText) => {
        const text = String(rawText || '').trim();
        if (!text) return '';

        // Soporta tanto código directo (ACT-LAB01-001) como URL (?codigo=ACT-LAB01-001)
        try {
            if (text.startsWith('http://') || text.startsWith('https://')) {
                const url = new URL(text);
                const param = url.searchParams.get('codigo');
                if (param) return param.trim().toUpperCase();
            }
        } catch (_) {
            // No es URL, continuar como código plano
        }

        return text.toUpperCase();
    };

    const loadCameras = async () => {
        try {
            const devices = await Html5Qrcode.getCameras();
            if (!devices || devices.length === 0) {
                cameraSelect.innerHTML = '<option value="">No se detectaron cámaras</option>';
                return;
            }
            cameraSelect.innerHTML = devices.map((d, idx) => {
                const label = d.label || `Cámara ${idx + 1}`;
                return `<option value="${HelpDeskUI.escapeHtml(d.id)}">${HelpDeskUI.escapeHtml(label)}</option>`;
            }).join('');

            // Preferir cámara trasera en celulares si aparece en la etiqueta
            const backCam = devices.find(d => /back|rear|environment|trasera/i.test(d.label || ''));
            if (backCam) {
                cameraSelect.value = backCam.id;
            }
        } catch (err) {
            cameraSelect.innerHTML = '<option value="">Permiso de cámara pendiente</option>';
        }
    };

    const queryAssetByCode = async (codigo) => {
        if (!codigo) return;
        statusMsg.innerHTML = `<span class="text-primary fw-semibold">Consultando activo ${HelpDeskUI.escapeHtml(codigo)} en MongoDB...</span>`;

        try {
            const res = await HelpDeskApi.get(`/activos?codigo=${encodeURIComponent(codigo)}`);
            const { activo, historial_tickets, total_incidencias } = res.data;
            renderScannedAsset(activo, historial_tickets || [], total_incidencias ?? 0);
            statusMsg.innerHTML = `<span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>QR leído: ${HelpDeskUI.escapeHtml(activo.codigo)}</span>`;
        } catch (err) {
            HelpDeskUI.showAlert(err.message || `No se encontró el activo '${codigo}'.`, 'warning');
            statusMsg.innerHTML = `<span class="text-danger">${HelpDeskUI.escapeHtml(err.message || 'Código no encontrado')}</span>`;
        }
    };

    const renderScannedAsset = (activo, historial, totalIncidencias) => {
        document.getElementById('scannedPlaceholder').classList.add('d-none');
        document.getElementById('scannedAssetContainer').classList.remove('d-none');

        document.getElementById('scanActivoCodigo').textContent = activo.codigo;
        document.getElementById('scanActivoNombre').textContent = activo.nombre;
        document.getElementById('scanActivoEstado').textContent = activo.estado;
        document.getElementById('scanActivoCategoria').textContent = activo.categoria;
        document.getElementById('scanActivoMarcaModelo').textContent = `${activo.marca} / ${activo.modelo}`;
        document.getElementById('scanActivoSerie').textContent = activo.numero_serie;
        document.getElementById('scanActivoUbicacion').textContent = activo.ubicacion;

        document.getElementById('qrTicketActivoId').value = activo.id;
        document.getElementById('qrTicketActivoCodigo').value = `${activo.codigo} — ${activo.nombre}`;
        document.getElementById('scanTotalIncidencias').textContent = totalIncidencias;

        const tbody = document.getElementById('scanHistorialBody');
        if (!historial.length) {
            const cols = isAdmin ? 5 : 4;
            tbody.innerHTML = `<tr><td colspan="${cols}" class="text-center text-muted py-3">Este equipo no registra incidencias previas.</td></tr>`;
            return;
        }

        tbody.innerHTML = historial.map(t => {
            const actionCell = isAdmin
                ? `<td class="text-end">${
                    t.estado === 'Abierto'
                        ? `<button type="button" class="btn btn-xs btn-sm btn-outline-warning btn-en-proceso" data-id="${t.id}">En Proceso</button>`
                        : '<span class="text-muted small">—</span>'
                }</td>`
                : '';

            return `
                <tr>
                    <td class="fw-semibold small">${HelpDeskUI.escapeHtml(t.codigo_ticket)}</td>
                    <td class="small">${HelpDeskUI.escapeHtml(t.titulo)}</td>
                    <td>${HelpDeskUI.estadoBadge(t.estado)}</td>
                    <td class="small text-muted">${HelpDeskUI.formatDate(t.fecha_creacion)}</td>
                    ${actionCell}
                </tr>
            `;
        }).join('');
    };

    const startScanner = async () => {
        if (isScanning) return;
        if (typeof Html5Qrcode === 'undefined') {
            HelpDeskUI.showAlert('No se pudo cargar la librería html5-qrcode.', 'danger');
            return;
        }

        html5QrCode = new Html5Qrcode('qrReader');
        const selectedCamera = cameraSelect.value;
        const cameraConfig = selectedCamera
            ? { deviceId: { exact: selectedCamera } }
            : { facingMode: 'environment' };

        try {
            await html5QrCode.start(
                cameraConfig,
                { fps: 10, qrbox: { width: 240, height: 240 } },
                async (decodedText) => {
                    const now = Date.now();
                    if (decodedText === lastDecoded && (now - lastScanTime) < 3500) {
                        return;
                    }
                    lastDecoded = decodedText;
                    lastScanTime = now;

                    const codigo = extractAssetCode(decodedText);
                    if (codigo) {
                        await stopScanner();
                        await queryAssetByCode(codigo);
                    }
                },
                () => {
                    // Errores por frame sin QR son esperados durante el escaneo continuo
                }
            );
            isScanning = true;
            btnStart.disabled = true;
            btnStop.disabled = false;
            statusMsg.textContent = 'Cámara activa. Enfoque el código QR del equipo...';
            await loadCameras();
        } catch (err) {
            HelpDeskUI.showAlert(`No se pudo iniciar la cámara: ${err}`, 'danger');
            statusMsg.textContent = 'Error al acceder a la cámara. Verifique permisos y conexión HTTPS.';
        }
    };

    const stopScanner = async () => {
        if (!isScanning || !html5QrCode) return;
        try {
            await html5QrCode.stop();
            await html5QrCode.clear();
        } catch (_) {
            // Ignorar si ya estaba detenido
        }
        isScanning = false;
        btnStart.disabled = false;
        btnStop.disabled = true;
    };

    btnStart.addEventListener('click', startScanner);
    btnStop.addEventListener('click', async () => {
        await stopScanner();
        statusMsg.textContent = 'Cámara detenida.';
    });

    document.getElementById('qrTicketForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const activoId = document.getElementById('qrTicketActivoId').value;
        if (!activoId) return;

        const payload = {
            activo_id: activoId,
            prioridad: document.getElementById('qrTicketPrioridad').value,
            titulo: document.getElementById('qrTicketTitulo').value.trim(),
            descripcion: document.getElementById('qrTicketDescripcion').value.trim(),
        };

        try {
            const res = await HelpDeskApi.post('/tickets', payload);
            HelpDeskUI.showAlert(`Ticket ${res.data.ticket.codigo_ticket} registrado exitosamente para el activo escaneado.`, 'success');
            document.getElementById('qrTicketTitulo').value = '';
            document.getElementById('qrTicketDescripcion').value = '';
            const codigoActual = document.getElementById('scanActivoCodigo').textContent;
            await queryAssetByCode(codigoActual);
        } catch (err) {
            HelpDeskUI.showAlert(err.message || 'No se pudo registrar el ticket.', 'danger');
        }
    });

    if (isAdmin) {
        document.getElementById('scanHistorialBody').addEventListener('click', async (e) => {
            const btn = e.target.closest('.btn-en-proceso');
            if (!btn) return;
            try {
                await HelpDeskApi.patch(`/tickets/${btn.dataset.id}/estado`, {
                    estado: 'En Proceso',
                    observacion: 'Atención iniciada en sitio mediante lectura de código QR.',
                });
                HelpDeskUI.showAlert('Ticket cambiado a "En Proceso" en sitio.', 'success');
                const codigoActual = document.getElementById('scanActivoCodigo').textContent;
                await queryAssetByCode(codigoActual);
            } catch (err) {
                HelpDeskUI.showAlert(err.message || 'No se pudo actualizar el estado.', 'danger');
            }
        });
    }

    // Si se accede mediante URL directa desde un escáner físico (ej. escaner.php?codigo=ACT-LAB01-001)
    const urlParams = new URLSearchParams(window.location.search);
    const urlCodigo = urlParams.get('codigo');
    if (urlCodigo) {
        queryAssetByCode(extractAssetCode(urlCodigo));
    }

    loadCameras();
});
