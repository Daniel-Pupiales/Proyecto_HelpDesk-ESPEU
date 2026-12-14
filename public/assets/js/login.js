document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('loginForm');
    const alertBox = document.getElementById('loginAlert');
    const btn = document.getElementById('btnSubmitLogin');

    const showMsg = (msg, type = 'danger') => {
        alertBox.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${msg}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    };

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.innerHTML = '';

        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;

        if (!email || !password) {
            showMsg('Ingrese su correo electrónico y contraseña.');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Verificando...';

        try {
            await HelpDeskApi.post('/auth/login', { email, password });
            window.location.href = `${HelpDeskApi.basePath()}/dashboard.php`;
        } catch (err) {
            showMsg(err.message || 'No se pudo iniciar sesión.');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-box-arrow-in-right me-1"></i> Ingresar al Sistema';
        }
    });
});
