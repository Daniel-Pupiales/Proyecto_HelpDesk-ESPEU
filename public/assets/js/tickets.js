document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('ticketsRoot');
    if (!root) return;

    const isAdmin = root.dataset.role === 'admin_tecnico';
    const tbody = document.getElementById('ticketsTableBody');
    const modalNuevo = new bootstrap.Modal(document.getElementById('modalNuevoTicket'));
    const modalDetalle = new bootstrap.Modal(document.getElementById('modalDetalleTicket'));

    let ticketsCache = [];
    let currentTicketId = null;

    const loadCatalogs = async () => {
        try {
            const activosRes = await HelpDeskApi.get('/activos');
            const activos = activosRes.data.activos || [];
            const selectActivo = document.getElementById('ticketActivoId');
            selectActivo.innerHTML = '<option value="">Seleccione un equipo...</option>' +
                activos.map(a => `<option value="${a.id}">${HelpDeskUI.escapeHtml(a.codigo)} — ${HelpDeskUI.escapeHtml(a.nombre)} (${HelpDeskUI.escapeHtml(a.ubicacion)})</option>`).join('');

            if (isAdmin) {
                const tecRes = await HelpDeskApi.get('/tecnicos?activos=1');
                const tecnicos = tecRes.data.tecnicos || [];
                const opts = tecnicos.map(t => `<option value="${t.id}">${HelpDeskUI.escapeHtml(t.nombre)} (${HelpDeskUI.escapeHtml(t.especialidad || 'Soporte')})</option>`).join('');

                document.getElementById('ticketTecnicoInicial').innerHTML = '<option value="">Sin asignar</option>' + opts;
                document.getElementById('detSelectTecnico').innerHTML = '<option value="">Seleccione técnico...</option>' + opts;
                document.getElementById('filtroTicketTecnico').innerHTML = '<option value="">Todos</option>' + opts;
            }
        } catch (err) {
            HelpDeskUI.showAlert(err.message || 'Error cargando catálogos.', 'danger');
        }
    };

    const loadTickets = async () => {
        const params = new URLSearchParams();
        const search = document.getElementById('filtroTicketSearch').value.trim();
        const estado = document.getElementById('filtroTicketEstado').value;
        const prioridad = document.getElementById('filtroTicketPrioridad').value;

        if (search) params.set('search', search);
        if (estado) params.set('estado', estado);
        if (prioridad) params.set('prioridad', prioridad);
        if (isAdmin) {
            const tec = document.getElementById('filtroTicketTecnico').value;
            if (tec) params.set('tecnico_id', tec);
        }

        try {
            const res = await HelpDeskApi.get(`/tickets?${params.toString()}`);
            ticketsCache = res.data.tickets || [];
            renderTable(ticketsCache);
        } catch (err) {
            HelpDeskUI.showAlert(err.message || 'Error al cargar tickets.', 'danger');
        }
    };

    const renderTable = (items) => {
        if (!items.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No se encontraron tickets registrados.</td></tr>';
            return;
        }

        tbody.innerHTML = items.map(t => `
            <tr>
                <td>
                    <div class="fw-bold">${HelpDeskUI.escapeHtml(t.codigo_ticket)}</div>
                    <div class="small fw-semibold">${HelpDeskUI.escapeHtml(t.titulo)}</div>
                    <div class="small text-muted">Solicita: ${HelpDeskUI.escapeHtml(t.solicitante_nombre)}</div>
                </td>
                <td>
                    <span class="badge text-bg-light border">${HelpDeskUI.escapeHtml(t.activo_codigo)}</span>
                    <div class="small text-muted">${HelpDeskUI.escapeHtml(t.activo_nombre)}</div>
                </td>
                <td>${HelpDeskUI.prioridadBadge(t.prioridad)}</td>
                <td>${HelpDeskUI.estadoBadge(t.estado)}</td>
                <td class="small">${HelpDeskUI.escapeHtml(t.tecnico_nombre || 'Sin asignar')}</td>
                <td>${HelpDeskUI.slaBadge(t.sla)}</td>
                <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-sm btn-outline-primary btn-ver-ticket" data-id="${t.id}" title="Gestionar / Ver Detalle">
                        <i class="bi bi-eye"></i>
                    </button>
                    <a href="${HelpDeskApi.apiUrl(`/reportes/ticket/${t.id}/pdf`)}" class="btn btn-sm btn-outline-danger" title="Descargar Acta PDF">
                        <i class="bi bi-file-earmark-pdf"></i>
                    </a>
                </td>
            </tr>
        `).join('');
    };

    const openTicketDetail = async (id) => {
        try {
            const res = await HelpDeskApi.get(`/tickets/${id}`);
            const t = res.data.ticket;
            currentTicketId = t.id;
            renderDetailModal(t);
            modalDetalle.show();
        } catch (err) {
            HelpDeskUI.showAlert(err.message || 'No se pudo cargar el detalle del ticket.', 'danger');
        }
    };

    const renderDetailModal = (t) => {
        document.getElementById('detCodigoTitulo').textContent = `${t.codigo_ticket} — ${t.titulo}`;
        document.getElementById('detSubtitulo').textContent = `Registrado el ${HelpDeskUI.formatDate(t.fecha_creacion)}`;
        document.getElementById('detBadges').innerHTML = `${HelpDeskUI.prioridadBadge(t.prioridad)} ${HelpDeskUI.estadoBadge(t.estado)}`;
        document.getElementById('detSlaBox').innerHTML = HelpDeskUI.slaBadge(t.sla);
        document.getElementById('detDescripcion').textContent = t.descripcion;
        document.getElementById('detActivo').textContent = `${t.activo_codigo} — ${t.activo_nombre}`;
        document.getElementById('detSolicitante').textContent = `${t.solicitante_nombre} (${t.solicitante_email})`;
        document.getElementById('detFechaCreacion').textContent = HelpDeskUI.formatDate(t.fecha_creacion);
        document.getElementById('detFechaLimite').textContent = HelpDeskUI.formatDate(t.fecha_limite_sla);
        document.getElementById('detFechaResolucion').textContent = t.fecha_resolucion ? HelpDeskUI.formatDate(t.fecha_resolucion) : 'Pendiente';
        document.getElementById('detTecnicoNombre').textContent = t.tecnico_nombre || 'Sin asignar';
        document.getElementById('btnDescargarPdf').href = HelpDeskApi.apiUrl(`/reportes/ticket/${t.id}/pdf`);

        if (isAdmin) {
            document.getElementById('detSelectTecnico').value = t.tecnico_id || '';
            document.getElementById('detSelectEstado').value = t.estado;
            document.getElementById('detObservacionEstado').value = '';
        }

        const comList = document.getElementById('detComentariosList');
        const comentarios = t.comentarios || [];
        if (!comentarios.length) {
            comList.innerHTML = '<div class="text-muted small">No hay comentarios registrados aún.</div>';
        } else {
            comList.innerHTML = comentarios.map(c => `
                <div class="border rounded p-2 mb-2 bg-light">
                    <div class="d-flex justify-content-between small">
                        <strong>${HelpDeskUI.escapeHtml(c.usuario_nombre)}</strong>
                        <span class="text-muted">${HelpDeskUI.formatDate(c.fecha)}</span>
                    </div>
                    <div class="small mt-1">${HelpDeskUI.escapeHtml(c.mensaje)}</div>
                </div>
            `).join('');
        }

        const histList = document.getElementById('detHistorialEstados');
        const historial = t.historial_estados || [];
        histList.innerHTML = historial.map(h => `
            <div class="timeline-item">
                <div class="small fw-bold">${HelpDeskUI.escapeHtml(h.estado_nuevo)}</div>
                <div class="small text-muted">${HelpDeskUI.escapeHtml(h.usuario_nombre)} • ${HelpDeskUI.formatDate(h.fecha)}</div>
                <div class="small">${HelpDeskUI.escapeHtml(h.observacion || '')}</div>
            </div>
        `).join('');
    };

    document.getElementById('btnNuevoTicket').addEventListener('click', () => {
        document.getElementById('nuevoTicketForm').reset();
        modalNuevo.show();
    });

    document.getElementById('nuevoTicketForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = {
            activo_id: document.getElementById('ticketActivoId').value,
            prioridad: document.getElementById('ticketPrioridad').value,
            titulo: document.getElementById('ticketTitulo').value.trim(),
            descripcion: document.getElementById('ticketDescripcion').value.trim(),
        };
        if (isAdmin) {
            const tecId = document.getElementById('ticketTecnicoInicial').value;
            if (tecId) payload.tecnico_id = tecId;
        }

        try {
            await HelpDeskApi.post('/tickets', payload);
            HelpDeskUI.showAlert('Ticket registrado y SLA calculado correctamente.', 'success');
            modalNuevo.hide();
            loadTickets();
        } catch (err) {
            HelpDeskUI.showAlert(err.message || 'No se pudo registrar el ticket.', 'danger');
        }
    });

    tbody.addEventListener('click', (e) => {
        const btnVer = e.target.closest('.btn-ver-ticket');
        if (btnVer) {
            openTicketDetail(btnVer.dataset.id);
        }
    });

    if (isAdmin) {
        document.getElementById('btnAsignarTecnico').addEventListener('click', async () => {
            const tecnicoId = document.getElementById('detSelectTecnico').value;
            if (!tecnicoId || !currentTicketId) {
                HelpDeskUI.showAlert('Seleccione un técnico válido.', 'warning');
                return;
            }
            try {
                const res = await HelpDeskApi.patch(`/tickets/${currentTicketId}/asignar`, { tecnico_id: tecnicoId });
                renderDetailModal(res.data.ticket);
                loadTickets();
                HelpDeskUI.showAlert('Técnico asignado correctamente.', 'success');
            } catch (err) {
                HelpDeskUI.showAlert(err.message || 'Error al asignar técnico.', 'danger');
            }
        });

        document.getElementById('btnCambiarEstado').addEventListener('click', async () => {
            const estado = document.getElementById('detSelectEstado').value;
            const observacion = document.getElementById('detObservacionEstado').value.trim();
            if (!currentTicketId) return;
            try {
                const res = await HelpDeskApi.patch(`/tickets/${currentTicketId}/estado`, { estado, observacion });
                renderDetailModal(res.data.ticket);
                loadTickets();
                HelpDeskUI.showAlert(`Estado actualizado a ${estado}.`, 'success');
            } catch (err) {
                HelpDeskUI.showAlert(err.message || 'Error al cambiar estado.', 'danger');
            }
        });
    }

    document.getElementById('formAgregarComentario').addEventListener('submit', async (e) => {
        e.preventDefault();
        const input = document.getElementById('inputNuevoComentario');
        const mensaje = input.value.trim();
        if (!mensaje || !currentTicketId) return;

        try {
            const res = await HelpDeskApi.post(`/tickets/${currentTicketId}/comentarios`, { mensaje });
            input.value = '';
            renderDetailModal(res.data.ticket);
        } catch (err) {
            HelpDeskUI.showAlert(err.message || 'No se pudo agregar el comentario.', 'danger');
        }
    });

    document.getElementById('btnFiltrarTickets').addEventListener('click', loadTickets);
    document.getElementById('filtroTicketSearch').addEventListener('keydown', (e) => {
        if (e.key === 'Enter') loadTickets();
    });

    loadCatalogs();
    loadTickets();
});
