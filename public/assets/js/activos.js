document.addEventListener('DOMContentLoaded', () => {
    const tbody = document.getElementById('activosTableBody');
    const modalFormEl = document.getElementById('modalActivoForm');
    const modalQrEl = document.getElementById('modalVerQr');
    const modalForm = new bootstrap.Modal(modalFormEl);
    const modalQr = new bootstrap.Modal(modalQrEl);

    let activosCache = [];

    const loadActivos = async () => {
        const params = new URLSearchParams();
        const search = document.getElementById('filtroActivoSearch').value.trim();
        const categoria = document.getElementById('filtroActivoCategoria').value;
        const estado = document.getElementById('filtroActivoEstado').value;

        if (search) params.set('search', search);
        if (categoria) params.set('categoria', categoria);
        if (estado) params.set('estado', estado);

        try {
            const res = await HelpDeskApi.get(`/activos?${params.toString()}`);
            activosCache = res.data.activos || [];
            renderTable(activosCache);
        } catch (err) {
            HelpDeskUI.showAlert(err.message || 'Error al cargar activos.', 'danger');
        }
    };

    const activoEstadoBadge = (estado) => {
        const map = {
            'Operativo': 'bg-success-subtle text-success border border-success-subtle',
            'En Mantenimiento': 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'Con Falla': 'bg-danger-subtle text-danger border border-danger-subtle',
            'Dado de Baja': 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        };
        return `<span class="badge ${map[estado] || 'bg-light text-dark'}">${HelpDeskUI.escapeHtml(estado)}</span>`;
    };

    const renderTable = (items) => {
        if (!items.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No se encontraron activos registrados.</td></tr>';
            return;
        }

        tbody.innerHTML = items.map(a => `
            <tr>
                <td class="fw-bold text-nowrap">${HelpDeskUI.escapeHtml(a.codigo)}</td>
                <td>
                    <div class="fw-semibold">${HelpDeskUI.escapeHtml(a.nombre)}</div>
                    <div class="small text-muted">Reg: ${HelpDeskUI.formatDate(a.fecha_registro)}</div>
                </td>
                <td><span class="badge text-bg-light border">${HelpDeskUI.escapeHtml(a.categoria)}</span></td>
                <td>${HelpDeskUI.escapeHtml(a.marca)} / ${HelpDeskUI.escapeHtml(a.modelo)}</td>
                <td class="small font-monospace">${HelpDeskUI.escapeHtml(a.numero_serie)}</td>
                <td>${HelpDeskUI.escapeHtml(a.ubicacion)}</td>
                <td>${activoEstadoBadge(a.estado)}</td>
                <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-sm btn-outline-success btn-qr" data-id="${a.id}" title="Ver / Descargar QR">
                        <i class="bi bi-qr-code"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary btn-edit" data-id="${a.id}" title="Editar">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-del" data-id="${a.id}" data-codigo="${HelpDeskUI.escapeHtml(a.codigo)}" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    };

    document.getElementById('btnNuevoActivo').addEventListener('click', () => {
        document.getElementById('activoForm').reset();
        document.getElementById('activoId').value = '';
        document.getElementById('modalActivoTitle').textContent = 'Registrar Nuevo Activo TI';
        modalForm.show();
    });

    document.getElementById('activoForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('activoId').value.trim();
        const payload = {
            codigo: document.getElementById('activoCodigo').value.trim().toUpperCase(),
            nombre: document.getElementById('activoNombre').value.trim(),
            categoria: document.getElementById('activoCategoria').value,
            marca: document.getElementById('activoMarca').value.trim(),
            modelo: document.getElementById('activoModelo').value.trim(),
            numero_serie: document.getElementById('activoSerie').value.trim().toUpperCase(),
            ubicacion: document.getElementById('activoUbicacion').value.trim(),
            estado: document.getElementById('activoEstado').value,
        };

        try {
            if (id) {
                await HelpDeskApi.put(`/activos/${id}`, payload);
                HelpDeskUI.showAlert('Activo actualizado y código QR regenerado.', 'success');
            } else {
                await HelpDeskApi.post('/activos', payload);
                HelpDeskUI.showAlert('Activo registrado y código QR generado automáticamente.', 'success');
            }
            modalForm.hide();
            loadActivos();
        } catch (err) {
            HelpDeskUI.showAlert(err.message || 'Error al guardar activo.', 'danger');
        }
    });

    tbody.addEventListener('click', async (e) => {
        const btnQr = e.target.closest('.btn-qr');
        const btnEdit = e.target.closest('.btn-edit');
        const btnDel = e.target.closest('.btn-del');

        if (btnQr) {
            const id = btnQr.dataset.id;
            const activo = activosCache.find(x => x.id === id);
            if (!activo) return;

            document.getElementById('qrPreviewCodigo').textContent = activo.codigo;
            document.getElementById('qrPreviewNombre').textContent = activo.nombre;
            document.getElementById('qrPreviewUbicacion').textContent = activo.ubicacion;
            document.getElementById('qrPreviewImg').src = HelpDeskApi.apiUrl(`/activos/${id}/qr?inline=1&t=${Date.now()}`);
            document.getElementById('btnDescargarQrPng').href = HelpDeskApi.apiUrl(`/activos/${id}/qr`);
            modalQr.show();
        }

        if (btnEdit) {
            const id = btnEdit.dataset.id;
            const activo = activosCache.find(x => x.id === id);
            if (!activo) return;

            document.getElementById('activoId').value = activo.id;
            document.getElementById('activoCodigo').value = activo.codigo;
            document.getElementById('activoNombre').value = activo.nombre;
            document.getElementById('activoCategoria').value = activo.categoria;
            document.getElementById('activoMarca').value = activo.marca;
            document.getElementById('activoModelo').value = activo.modelo;
            document.getElementById('activoSerie').value = activo.numero_serie;
            document.getElementById('activoUbicacion').value = activo.ubicacion;
            document.getElementById('activoEstado').value = activo.estado;
            document.getElementById('modalActivoTitle').textContent = `Editar Activo ${activo.codigo}`;
            modalForm.show();
        }

        if (btnDel) {
            const id = btnDel.dataset.id;
            const codigo = btnDel.dataset.codigo;
            if (!confirm(`¿Desea eliminar el activo ${codigo}? Esta acción eliminará su etiqueta QR.`)) {
                return;
            }
            try {
                await HelpDeskApi.del(`/activos/${id}`);
                HelpDeskUI.showAlert(`Activo ${codigo} eliminado correctamente.`, 'success');
                loadActivos();
            } catch (err) {
                HelpDeskUI.showAlert(err.message || 'No se pudo eliminar el activo.', 'danger');
            }
        }
    });

    document.getElementById('btnImprimirQr').addEventListener('click', () => {
        const area = document.getElementById('qrPrintableArea').innerHTML;
        const win = window.open('', '_blank', 'width=420,height=520');
        if (!win) return;
        win.document.write(`
            <!DOCTYPE html><html lang="es"><head><title>Imprimir Etiqueta QR</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
            </head><body class="p-4 text-center">${area}<script>window.onload = () => { window.print(); };<\/script></body></html>
        `);
        win.document.close();
    });

    document.getElementById('btnFiltrarActivos').addEventListener('click', loadActivos);
    document.getElementById('filtroActivoSearch').addEventListener('keydown', (e) => {
        if (e.key === 'Enter') loadActivos();
    });

    loadActivos();
});
