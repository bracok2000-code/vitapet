/**
 * Módulo de Equipo de Cuidado / Multicuidador (VitaPet) conectado a api/cuidadores.php.
 */

class CuidadoresManager {
    constructor() {
        this.apiCuidadores = '../../api/cuidadores.php';
        this.apiMascotas = '../../api/mascotas.php';
        this.cardsContainer = document.getElementById('cuidadoresCards');
        this.searchInput = document.querySelector('.search-input');
        this.addBtn = document.getElementById('addCareBtn');
        this.modal = document.getElementById('careModal');
        this.form = document.getElementById('careForm');
        this.cancelBtn = document.getElementById('cancelCareBtn');
        this.selectMascota = document.getElementById('careMascota');
        this.cuidadores = [];
    }

    async init() {
        if (!this.cardsContainer) return;

        this.addBtn?.addEventListener('click', () => {
            if (this.modal) this.modal.style.display = 'flex';
        });

        this.cancelBtn?.addEventListener('click', () => {
            if (this.modal) this.modal.style.display = 'none';
        });

        window.addEventListener('click', (event) => {
            if (event.target === this.modal) this.modal.style.display = 'none';
        });

        this.searchInput?.addEventListener('input', () => this.render());
        this.form?.addEventListener('submit', (event) => this.handleCreate(event));

        await Promise.all([this.loadMascotas(), this.loadCuidadores()]);
    }

    async loadMascotas() {
        if (!this.selectMascota) return;
        try {
            const res = await fetch(this.apiMascotas).then((r) => r.json());
            const items = res.data || [];
            this.selectMascota.innerHTML = items.length
                ? items.map((m) => `<option value="${m.id_mascota}">${this.escapeHtml(m.nombre)} (${this.escapeHtml(m.especie)})</option>`).join('')
                : '<option value="1">Mascota #1</option>';
        } catch (error) {
            this.selectMascota.innerHTML = '<option value="1">Mascota #1</option>';
        }
    }

    async loadCuidadores() {
        try {
            const res = await fetch(this.apiCuidadores).then((r) => r.json());
            this.cuidadores = res.data || [];
            this.render();
        } catch (error) {
            this.cardsContainer.innerHTML = '<p>❌ No se pudo cargar el equipo de cuidado.</p>';
        }
    }

    render() {
        const term = (this.searchInput?.value || '').trim().toLowerCase();
        const filtered = term
            ? this.cuidadores.filter(
                  (c) =>
                      String(c.cuidador_nombre || '').toLowerCase().includes(term) ||
                      String(c.correo || '').toLowerCase().includes(term) ||
                      String(c.mascota_nombre || '').toLowerCase().includes(term) ||
                      String(c.permisos || '').toLowerCase().includes(term)
              )
            : this.cuidadores;

        if (filtered.length === 0) {
            this.cardsContainer.innerHTML = '<p>No hay cuidadores asignados.</p>';
            return;
        }

        this.cardsContainer.innerHTML = filtered
            .map(
                (c) => `
                <div class="card">
                    <h3>👤 ${this.escapeHtml(c.cuidador_nombre)}</h3>
                    <p>${this.escapeHtml(c.correo)}</p>
                    <span>🐶 Mascota: <strong>${this.escapeHtml(c.mascota_nombre)}</strong></span><br>
                    <span>🔑 Permisos: ${this.escapeHtml(c.permisos)}</span>
                    <div class="actions">
                        <button type="button" class="danger btn-del-care" data-id="${c.id_cuidador}">❌ Eliminar acceso</button>
                    </div>
                </div>
            `
            )
            .join('');

        this.cardsContainer.querySelectorAll('.btn-del-care').forEach((btn) => {
            btn.addEventListener('click', () => this.deleteCuidador(Number(btn.dataset.id)));
        });
    }

    async handleCreate(event) {
        event.preventDefault();
        const payload = {
            id_usuario: Number(document.getElementById('careUsuarioId').value),
            id_mascota: Number(this.selectMascota.value),
            permisos: document.getElementById('carePermisos').value,
        };

        try {
            const response = await fetch(this.apiCuidadores, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                alert(`❌ ${result.message || 'No se pudo asignar el cuidador.'}`);
                return;
            }
            if (this.modal) this.modal.style.display = 'none';
            alert(`✅ ${result.message}`);
            await this.loadCuidadores();
        } catch (error) {
            alert('❌ Error de conexión con el servidor.');
        }
    }

    async deleteCuidador(idCuidador) {
        if (!confirm('¿Eliminar el acceso de este cuidador?')) return;
        try {
            const response = await fetch(`${this.apiCuidadores}?id=${idCuidador}`, { method: 'DELETE' });
            const result = await response.json();
            if (!response.ok || !result.success) {
                alert(`❌ ${result.message || 'No se pudo eliminar el acceso.'}`);
                return;
            }
            await this.loadCuidadores();
        } catch (error) {
            alert('❌ Error de conexión con el servidor.');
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
    const manager = new CuidadoresManager();
    manager.init();
});
