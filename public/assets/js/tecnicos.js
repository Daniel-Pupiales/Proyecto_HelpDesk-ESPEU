document.addEventListener('DOMContentLoaded', () => {
    const tbody = document.getElementById('usuariosTableBody');
    const modalEl = document.getElementById('modalUsuarioForm');
    const modal = new bootstrap.Modal(modalEl);
    let usuariosCache = [];

    const loadUsuarios = async () => {
        const rol = document.getElementById('filtroUsuarioRol').value;
        const qs = rol ? `?rol=${encodeURIComponent(rol)}` : '';
        try {
            const res = await HelpDeskApi.get(`/usuarios${qs}`);
            usuariosCache = res.data.usuarios || [];
            renderTable(usuariosCache);
        } catch (err) {
            HelpDeskUI.showAlert(err.message || 'No se pudo cargar el listado.', 'danger');
        }
    };

    const renderTable = (items) => {
        if (!items.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Sin registros para el filtro seleccionado.</td></tr>';
            return;
        }

        tbody.innerHTML = items.map(u => {
            const rolLabel = u.rol === 'admin_tecnico'
                ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Administrador / Técnico</span>'
                : '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Usuario Final</span>';
            const estadoBadge = u.activo
                ? '<span class="badge bg-success">Activo</span>'
                : '<span class="badge bg-danger">Inactivo</span>';
            const toggleLabel = u.activo ? 'Desactivar' : 'Activar';
            const toggleCls = u.activo ? 'btn-outline-warning' : 'btn-outline-success';

            return `
                <tr>
                    <td class="fw-semibold">${HelpDeskUI.escapeHtml(u.nombre)}</td>
                    <td class="small">${HelpDeskUI.escapeHtml(u.email)}</td>
                    <td>${rolLabel}</td>
                    <td class="small">${HelpDeskUI.escapeHtml(u.departamento || '—')}</td>
                    <td class="small">${HelpDeskUI.escapeHtml(u.especialidad || '—')}</td>
                    <td>${estadoBadge}</td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-primary btn-edit" data-id="${u.id}">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button type="button" class="btn btn-sm ${toggleCls} btn-toggle" data-id="${u.id}" data-activo="${u.activo ? '1' : '0'}">
                            ${toggleLabel}
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    };

    document.getElementById('btnNuevoUsuario').addEventListener('click', () => {
        document.getElementById('usuarioForm').reset();
        document.getElementById('usuarioId').value = '';
        document.getElementById('grupoRol').classList.remove('d-none');
        document.getElementById('usuarioPassword').required = true;
        document.getElementById('labelPassword').textContent = 'Contraseña * (mín. 6 caracteres)';
        document.getElementById('modalUsuarioTitle').textContent = 'Registrar Técnico / Usuario';
        modal.show();
    });

    document.getElementById('usuarioForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('usuarioId').value.trim();
        const payload = {
            nombre: document.getElementById('usuarioNombre').value.trim(),
            email: document.getElementById('usuarioEmail').value.trim(),
            rol: document.getElementById('usuarioRol').value,
            departamento: document.getElementById('usuarioDepartamento').value.trim(),
            especialidad: document.getElementById('usuarioEspecialidad').value.trim(),
            telefono: document.getElementById('usuarioTelefono').value.trim(),
        };
        const pwd = document.getElementById('usuarioPassword').value;
        if (pwd) {
            payload.password = pwd;
        }

        try {
            if (id) {
                delete payload.rol;
                await HelpDeskApi.put(`/usuarios/${id}`, payload);
                HelpDeskUI.showAlert('Usuario actualizado correctamente.', 'success');
            } else {
                await HelpDeskApi.post('/usuarios', payload);
                HelpDeskUI.showAlert('Usuario registrado en MongoDB correctamente.', 'success');
            }
            modal.hide();
            loadUsuarios();
        } catch (err) {
            HelpDeskUI.showAlert(err.message || 'No se pudo guardar el usuario.', 'danger');
        }
    });

    tbody.addEventListener('click', async (e) => {
        const btnEdit = e.target.closest('.btn-edit');
        const btnToggle = e.target.closest('.btn-toggle');

        if (btnEdit) {
            const u = usuariosCache.find(x => x.id === btnEdit.dataset.id);
            if (!u) return;
            document.getElementById('usuarioId').value = u.id;
            document.getElementById('usuarioNombre').value = u.nombre;
            document.getElementById('usuarioEmail').value = u.email;
            document.getElementById('usuarioDepartamento').value = u.departamento || '';
            document.getElementById('usuarioEspecialidad').value = u.especialidad || '';
            document.getElementById('usuarioTelefono').value = u.telefono || '';
            document.getElementById('usuarioPassword').value = '';
            document.getElementById('usuarioPassword').required = false;
            document.getElementById('labelPassword').textContent = 'Nueva Contraseña (opcional)';
            document.getElementById('grupoRol').classList.add('d-none');
            document.getElementById('modalUsuarioTitle').textContent = `Editar: ${u.nombre}`;
            modal.show();
        }

        if (btnToggle) {
            const id = btnToggle.dataset.id;
            const currentlyActive = btnToggle.dataset.activo === '1';
            try {
                await HelpDeskApi.patch(`/usuarios/${id}/estado`, { activo: !currentlyActive });
                HelpDeskUI.showAlert(`Estado del usuario actualizado.`, 'success');
                loadUsuarios();
            } catch (err) {
                HelpDeskUI.showAlert(err.message || 'No se pudo cambiar el estado.', 'danger');
            }
        }
    });

    document.getElementById('btnFiltrarUsuarios').addEventListener('click', loadUsuarios);
    loadUsuarios();
});
