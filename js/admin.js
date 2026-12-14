/**
 * Módulo del Panel Administrativo de VitaPet (solo rol admin).
 */

class AdminManager {
    constructor() {
        this.apiAdmin = '../../api/admin.php';
        this.apiTips = '../../api/tips.php';

        this.statsContainer = document.getElementById('adminStats');
        this.usersContainer = document.getElementById('adminUsers');
        this.razaForm = document.getElementById('createRazaForm');
        this.tipForm = document.getElementById('createTipForm');
    }

    async init() {
        if (!this.statsContainer || !this.usersContainer) return;

        this.bindForms();
        await this.loadDashboard();
    }

    bindForms() {
        this.razaForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const nombre = document.getElementById('razaNombre').value.trim();
            const especie = document.getElementById('razaEspecie').value;

            try {
                const response = await fetch(`${this.apiAdmin}?action=create_raza`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ nombre, especie }),
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    alert(`❌ ${result.message || 'No se pudo agregar la raza.'}`);
                    return;
                }

                alert(`✅ ${result.message}`);
                this.razaForm.reset();
                await this.loadDashboard();
            } catch (error) {
                alert('❌ Error al comunicarse con el servidor.');
            }
        });

        this.tipForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const titulo = document.getElementById('tipTitulo').value.trim();
            const tipo = document.getElementById('tipTipo').value;
            const descripcion = document.getElementById('tipDescripcion').value.trim();

            try {
                const response = await fetch(this.apiTips, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ titulo, tipo, descripcion }),
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    alert(`❌ ${result.message || 'No se pudo publicar el contenido.'}`);
                    return;
                }

                alert(`✅ ${result.message}`);
                this.tipForm.reset();
                await this.loadDashboard();
            } catch (error) {
                alert('❌ Error al comunicarse con el servidor.');
            }
        });
    }

    async loadDashboard() {
        try {
            const response = await fetch(`${this.apiAdmin}?action=stats`);
            const result = await response.json();

            if (response.status === 403) {
                alert('⚠️ Acceso restringido al rol Administrador.');
                window.location.href = 'dashboard.html';
                return;
            }

            if (!response.ok || !result.success) {
                this.statsContainer.innerHTML = `<p>❌ ${this.escapeHtml(result.message || 'Error al cargar métricas.')}</p>`;
                return;
            }

            this.renderStats(result.stats || {});
            this.renderUsers(result.usuarios || []);
        } catch (error) {
            this.statsContainer.innerHTML = '<p>❌ No se pudo conectar con la base de datos. Verifica XAMPP.</p>';
        }
    }

    renderStats(stats) {
        const cards = [
            { icon: '👥', label: 'Usuarios Registrados', value: stats.usuarios ?? 0 },
            { icon: '🐶', label: 'Mascotas Activas', value: stats.mascotas ?? 0 },
            { icon: '💉', label: 'Vacunas Aplicadas', value: stats.vacunas ?? 0 },
            { icon: '📄', label: 'Registros Médicos', value: stats.historial_medico ?? 0 },
            { icon: '🐕', label: 'Razas Disponibles', value: stats.razas ?? 0 },
            { icon: '📚', label: 'Tips y Enfermedades', value: stats.tips_enfermedades ?? 0 },
        ];

        this.statsContainer.innerHTML = cards.map((item) => `
            <div class="card">
                <h3 style="font-size:28px;margin:6px 0;">${item.icon} ${item.value}</h3>
                <p><strong>${item.label}</strong></p>
            </div>
        `).join('');
    }

    renderUsers(usuarios) {
        if (usuarios.length === 0) {
            this.usersContainer.innerHTML = '<p>No hay usuarios registrados.</p>';
            return;
        }

        this.usersContainer.innerHTML = usuarios.map((user) => {
            const isActive = Number(user.estado) === 1;
            const roleLabel = user.rol === 'admin' ? '🛡️ Administrador' : '👤 Propietario';
            const statusText = isActive ? '🟢 Activo' : '🔴 Inactivo';

            return `
                <div class="card">
                    <h3>${this.escapeHtml(user.nombre_completo)}</h3>
                    <p>${this.escapeHtml(user.correo)}</p>
                    <span>${roleLabel} • ${statusText}</span>
                    <div class="actions" style="margin-top:12px;">
                        <button type="button"
                            class="btn-toggle-user ${isActive ? 'danger' : ''}"
                            data-id="${user.id_usuario}">
                            ${isActive ? 'Desactivar usuario' : 'Activar usuario'}
                        </button>
                    </div>
                </div>
            `;
        }).join('');

        this.usersContainer.querySelectorAll('.btn-toggle-user').forEach((btn) => {
            btn.addEventListener('click', () => this.toggleUser(Number(btn.dataset.id)));
        });
    }

    async toggleUser(idUsuario) {
        try {
            const response = await fetch(`${this.apiAdmin}?action=toggle_user`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id_usuario: idUsuario }),
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                alert(`❌ ${result.message || 'No se pudo cambiar el estado del usuario.'}`);
                return;
            }

            alert(`✅ ${result.message}`);
            await this.loadDashboard();
        } catch (error) {
            alert('❌ Error al comunicarse con el servidor.');
        }
    }

    escapeHtml(text) {
        return String(text ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const adminManager = new AdminManager();
    adminManager.init();
});
