/**
 * Utilidades globales de interfaz, navegación móvil, alertas y cierre de sesión.
 */
window.HelpDeskUI = (() => {
    const showAlert = (message, type = 'success', containerId = 'globalAlertContainer') => {
        const container = document.getElementById(containerId);
        if (!container) return;

        const alertEl = document.createElement('div');
        alertEl.className = `alert alert-${type} alert-dismissible fade show shadow-sm`;
        alertEl.setAttribute('role', 'alert');
        alertEl.innerHTML = `
            <div>${escapeHtml(message)}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        `;
        container.prepend(alertEl);

        setTimeout(() => {
            if (alertEl.parentElement) {
                bootstrap.Alert.getOrCreateInstance(alertEl).close();
            }
        }, 6000);
    };

    const escapeHtml = (value) => {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    const formatDate = (isoString) => {
        if (!isoString) return '—';
        const d = new Date(isoString);
        if (Number.isNaN(d.getTime())) return isoString;
        return d.toLocaleString('es-EC', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
        });
    };

    const estadoBadge = (estado) => {
        const map = {
            'Abierto': 'bg-primary-subtle text-primary border border-primary-subtle',
            'En Proceso': 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'Resuelto': 'bg-success-subtle text-success border border-success-subtle',
            'Cerrado': 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        };
        const cls = map[estado] || 'bg-light text-dark';
        return `<span class="badge ${cls}">${escapeHtml(estado)}</span>`;
    };

    const prioridadBadge = (prioridad) => {
        const map = {
            'Crítica': 'bg-danger text-white',
            'Alta': 'bg-warning text-dark',
            'Media': 'bg-info text-dark',
            'Baja': 'bg-secondary text-white',
        };
        const cls = map[prioridad] || 'bg-light text-dark';
        return `<span class="badge ${cls}">${escapeHtml(prioridad)}</span>`;
    };

    const slaBadge = (sla) => {
        if (!sla) return '<span class="text-muted">—</span>';
        const sem = sla.semaforo || 'verde';
        return `
            <div class="sla-pill sla-${escapeHtml(sem)}" title="${escapeHtml(sla.tiempo_restante_texto || '')}">
                <span class="sla-dot"></span>
                <span>${escapeHtml(sla.estado_sla || '')}</span>
            </div>
            <div class="small text-muted mt-1">
                Transcurrido: <strong>${escapeHtml(sla.tiempo_transcurrido_texto || '0m')}</strong><br>
                ${escapeHtml(sla.tiempo_restante_texto || '')}
            </div>
        `;
    };

    document.addEventListener('DOMContentLoaded', () => {
        const sidebar = document.getElementById('appSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        const toggleBtn = document.getElementById('btnToggleSidebar');

        if (toggleBtn && sidebar && backdrop) {
            const closeMenu = () => {
                sidebar.classList.remove('show');
                backdrop.classList.remove('show');
            };
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('show');
                backdrop.classList.toggle('show');
            });
            backdrop.addEventListener('click', closeMenu);
        }

        const btnLogout = document.getElementById('btnLogout');
        if (btnLogout) {
            btnLogout.addEventListener('click', async () => {
                try {
                    await HelpDeskApi.post('/auth/logout', {});
                } catch (_) {
                    // Continuar con redirección aunque falle la red
                }
                window.location.href = `${HelpDeskApi.basePath()}/login.php`;
            });
        }
    });

    return {
        showAlert,
        escapeHtml,
        formatDate,
        estadoBadge,
        prioridadBadge,
        slaBadge,
    };
})();
