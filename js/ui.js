/**
 * Módulo de interfaz general (VitaPet): protección de sesión, indicador de usuario/rol,
 * acceso al Panel Administrativo y modal de cierre de sesión.
 */
document.addEventListener('DOMContentLoaded', async () => {
    const isAppPage = window.location.pathname.includes('/pages/app/');
    const sidebar = document.querySelector('.sidebar');
    const adminBtn = document.querySelector('.admin-btn');

    if (isAppPage) {
        try {
            const response = await fetch('../../api/auth.php?action=session');
            const result = await response.json();

            if (!result.authenticated || !result.usuario) {
                localStorage.removeItem('user');
                window.location.href = '../auth/inicio.html';
                return;
            }

            const usuario = result.usuario;
            localStorage.setItem('user', JSON.stringify(usuario));

            if (sidebar) {
                const nav = sidebar.querySelector('nav');
                const badge = document.createElement('div');
                badge.id = 'userSessionBadge';
                badge.style.cssText =
                    'background:#ffffff;border-radius:10px;padding:10px 12px;margin:8px 0 14px;' +
                    'width:100%;text-align:center;font-size:13px;box-shadow:0 2px 6px rgba(0,0,0,0.06);';

                const rolLabel = usuario.rol === 'admin' ? 'Administrador' : 'Propietario';
                badge.innerHTML =
                    `<strong style="display:block;color:#00a86b;">👤 ${escapeHtml(usuario.nombre_completo)}</strong>` +
                    `<span style="color:#475569;">Rol: ${rolLabel}</span>`;

                if (nav) {
                    sidebar.insertBefore(badge, nav);
                } else {
                    sidebar.appendChild(badge);
                }
            }

            if (adminBtn) {
                if (usuario.rol === 'admin') {
                    adminBtn.addEventListener('click', () => {
                        window.location.href = 'admin.html';
                    });
                } else {
                    adminBtn.style.display = 'none';
                }
            }
        } catch (error) {
            console.warn('No se pudo verificar la sesión con el servidor:', error);
        }
    }

    const logoutBtn = document.getElementById('logoutBtn');
    const modal = document.getElementById('logoutModal');
    const cancelBtn = document.getElementById('cancelLogout');
    const confirmBtn = document.getElementById('confirmLogout');

    if (!logoutBtn || !modal) return;

    logoutBtn.addEventListener('click', (event) => {
        event.preventDefault();
        modal.style.display = 'flex';
    });

    cancelBtn?.addEventListener('click', () => {
        modal.style.display = 'none';
    });

    confirmBtn?.addEventListener('click', async () => {
        try {
            await fetch('../../api/auth.php?action=logout', { method: 'POST' });
        } catch (error) {
            // Continuar cierre de sesión local incluso si falla la petición
        }
        localStorage.removeItem('user');
        window.location.href = '../auth/inicio.html';
    });

    window.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
});

function escapeHtml(text) {
    return String(text ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}
