/**
 * Módulo de interfaz general (VitaPet): control del modal de cierre de sesión.
 */
document.addEventListener('DOMContentLoaded', () => {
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
