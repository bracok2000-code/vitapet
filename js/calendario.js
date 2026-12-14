/**
 * Módulo de Calendario unificado (VitaPet): combina vacunas y recordatorios desde las APIs REST.
 */

class CalendarioManager {
    constructor() {
        this.cardsContainer = document.getElementById('calendarioCards');
        this.newEventBtn = document.getElementById('newEventBtn');
        this.filterTabs = document.querySelectorAll('.tabs .tab');
        this.events = [];
        this.activeFilter = 'todos';
    }

    async init() {
        if (!this.cardsContainer) return;

        this.newEventBtn?.addEventListener('click', () => {
            window.location.href = 'recordatorios.html';
        });

        this.filterTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                this.filterTabs.forEach((t) => t.classList.remove('active'));
                tab.classList.add('active');
                this.activeFilter = tab.dataset.filter || 'todos';
                this.renderEvents();
            });
        });

        await this.loadEvents();
    }

    async loadEvents() {
        try {
            const [recRes, vacRes] = await Promise.all([
                fetch('../../api/recordatorios.php').then((r) => r.json()),
                fetch('../../api/vacunas.php').then((r) => r.json()),
            ]);

            const recordatorios = (recRes.data || []).map((r) => ({
                kind: 'recordatorio',
                date: String(r.fecha || ''),
                title: `⏰ ${r.tipo}`,
                pet: r.mascota_nombre || 'Mascota',
                detail: `Repetición: ${r.repeticion || 'Única vez'}`,
            }));

            const vacunas = (vacRes.data || []).map((v) => ({
                kind: 'vacuna',
                date: String(v.proxima_dosis || v.fecha_aplicacion || ''),
                title: `💉 Próxima dosis: ${v.nombre}`,
                pet: v.mascota_nombre || 'Mascota',
                detail: `Aplicada: ${v.fecha_aplicacion || 'N/A'}`,
            }));

            this.events = [...vacunas, ...recordatorios].sort((a, b) => {
                const da = new Date(a.date.replace(' ', 'T')).getTime() || 0;
                const db = new Date(b.date.replace(' ', 'T')).getTime() || 0;
                return da - db;
            });

            this.renderEvents();
        } catch (error) {
            this.cardsContainer.innerHTML = '<p>❌ No se pudieron cargar los eventos del calendario.</p>';
        }
    }

    renderEvents() {
        const filtered =
            this.activeFilter === 'todos'
                ? this.events
                : this.events.filter((ev) => ev.kind === this.activeFilter);

        if (filtered.length === 0) {
            this.cardsContainer.innerHTML = '<p>No hay eventos programados para este filtro.</p>';
            return;
        }

        this.cardsContainer.innerHTML = filtered
            .map(
                (ev) => `
                <div class="card">
                    <h3>${this.escapeHtml(ev.title)}</h3>
                    <p>Mascota: <strong>${this.escapeHtml(ev.pet)}</strong></p>
                    <span>📅 ${this.escapeHtml(ev.date)}</span><br>
                    <span style="font-size:13px;color:#555;">${this.escapeHtml(ev.detail)}</span>
                </div>
            `
            )
            .join('');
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
    const manager = new CalendarioManager();
    manager.init();
});
