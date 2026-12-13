document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('dashboardRoot');
    if (!root) return;

    const role = root.dataset.role;

    if (role === 'admin_tecnico') {
        initAdminDashboard();
    } else {
        initUserSummary();
    }
});

let chartEstadosInstance = null;
let chartTecnicosInstance = null;
let chartSlaInstance = null;

function initAdminDashboard() {
    const selectPeriodo = document.getElementById('selectPeriodoSla');
    const btnRefresh = document.getElementById('btnRefreshDashboard');

    const loadData = async () => {
        const periodo = selectPeriodo ? selectPeriodo.value : 'semana';
        try {
            const res = await HelpDeskApi.get(`/dashboard?periodo=${encodeURIComponent(periodo)}`);
            const data = res.data;
            renderAdminKpis(data.kpis || {});
            renderEstadosChart(data.por_estado || []);
            renderTecnicosChart(data.por_tecnico || []);
            renderSlaChart(data.sla_tendencia || []);
        } catch (err) {
            HelpDeskUI.showAlert(err.message || 'No se pudieron cargar las métricas del dashboard.', 'danger');
        }
    };

    if (selectPeriodo) {
        selectPeriodo.addEventListener('change', loadData);
    }
    if (btnRefresh) {
        btnRefresh.addEventListener('click', loadData);
    }

    loadData();
}

function renderAdminKpis(kpis) {
    document.getElementById('kpiTotal').textContent = kpis.total ?? 0;
    document.getElementById('kpiAbiertos').textContent = kpis.abiertos ?? 0;
    document.getElementById('kpiEnProceso').textContent = kpis.en_proceso ?? 0;
    document.getElementById('kpiResueltos').textContent = kpis.resueltos ?? 0;
    document.getElementById('kpiSlaIncumplido').textContent = kpis.sla_incumplidos ?? 0;
}

function renderEstadosChart(rows) {
    const ctx = document.getElementById('chartEstados');
    if (!ctx) return;

    if (chartEstadosInstance) {
        chartEstadosInstance.destroy();
    }

    const labels = rows.map(r => r.estado);
    const values = rows.map(r => r.cantidad);

    chartEstadosInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels,
            datasets: [{
                data: values,
                backgroundColor: ['#0d6efd', '#f59e0b', '#16a34a', '#64748b'],
                borderWidth: 2,
                borderColor: '#ffffff',
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
            },
        },
    });
}

function renderTecnicosChart(rows) {
    const ctx = document.getElementById('chartTecnicos');
    if (!ctx) return;

    if (chartTecnicosInstance) {
        chartTecnicosInstance.destroy();
    }

    const labels = rows.map(r => r.tecnico);
    const resueltos = rows.map(r => r.resueltos);
    const activos = rows.map(r => r.activos);

    chartTecnicosInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Resueltos / Cerrados',
                    data: resueltos,
                    backgroundColor: '#16a34a',
                    borderRadius: 6,
                },
                {
                    label: 'Activos (Abierto / En Proceso)',
                    data: activos,
                    backgroundColor: '#f59e0b',
                    borderRadius: 6,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { stacked: false },
                y: { beginAtZero: true, ticks: { precision: 0 } },
            },
            plugins: {
                legend: { position: 'bottom' },
            },
        },
    });
}

function renderSlaChart(rows) {
    const ctx = document.getElementById('chartSla');
    if (!ctx) return;

    if (chartSlaInstance) {
        chartSlaInstance.destroy();
    }

    const labels = rows.map(r => r.periodo);
    const cumplidos = rows.map(r => r.cumplidos);
    const incumplidos = rows.map(r => r.incumplidos);

    chartSlaInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'SLA Cumplido / En Tiempo',
                    data: cumplidos,
                    backgroundColor: '#0f4c3a',
                    borderRadius: 6,
                },
                {
                    label: 'SLA Incumplido',
                    data: incumplidos,
                    backgroundColor: '#dc2626',
                    borderRadius: 6,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } },
            },
            plugins: {
                legend: { position: 'bottom' },
            },
        },
    });
}

async function initUserSummary() {
    try {
        const res = await HelpDeskApi.get('/dashboard/mi-resumen');
        const { kpis, recientes } = res.data;

        document.getElementById('uKpiTotal').textContent = kpis.total ?? 0;
        document.getElementById('uKpiAbiertos').textContent = kpis.abiertos ?? 0;
        document.getElementById('uKpiProceso').textContent = kpis.en_proceso ?? 0;
        document.getElementById('uKpiResueltos').textContent = kpis.resueltos ?? 0;

        const tbody = document.getElementById('userRecentTicketsBody');
        if (!recientes || recientes.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Aún no ha registrado tickets.</td></tr>';
            return;
        }

        tbody.innerHTML = recientes.map(t => `
            <tr>
                <td class="fw-semibold">${HelpDeskUI.escapeHtml(t.codigo_ticket)}</td>
                <td>${HelpDeskUI.escapeHtml(t.titulo)}</td>
                <td><span class="badge text-bg-light border">${HelpDeskUI.escapeHtml(t.activo_codigo)}</span> ${HelpDeskUI.escapeHtml(t.activo_nombre)}</td>
                <td>${HelpDeskUI.prioridadBadge(t.prioridad)}</td>
                <td>${HelpDeskUI.estadoBadge(t.estado)}</td>
                <td>${HelpDeskUI.slaBadge(t.sla)}</td>
            </tr>
        `).join('');
    } catch (err) {
        HelpDeskUI.showAlert(err.message || 'No se pudo cargar su resumen.', 'danger');
    }
}
