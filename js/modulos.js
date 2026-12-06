/**
 * Conector modular del frontend de VitaPet para los módulos conectados a MySQL:
 * Vacunas, Historial Médico, Recordatorios, Notificaciones, Biblioteca y Razas.
 */

class ModulosManager {
    constructor() {
        this.page = window.location.pathname.split('/').pop() || '';
        this.cardsContainer = document.querySelector('.cards');
        this.searchInput = document.querySelector('.search-input');
        this.addButton = document.querySelector('.add-btn');
    }

    init() {
        switch (this.page) {
            case 'vacunas.html':
                this.initVacunas();
                break;
            case 'historial-medico.html':
                this.initHistorial();
                break;
            case 'recordatorios.html':
                this.initRecordatorios();
                break;
            case 'notificaciones.html':
                this.initNotificaciones();
                break;
            case 'biblioteca.html':
                this.initBiblioteca();
                break;
            case 'razas.html':
                this.initRazas();
                break;
            default:
                break;
        }
    }

    async fetchJson(url, options = {}) {
        const response = await fetch(url, options);
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Error en la operación.');
        }
        return result;
    }

    async fetchMascotasOptions() {
        try {
            const result = await this.fetchJson('../../api/mascotas.php');
            const mascotas = result.data || [];
            if (mascotas.length > 0) {
                return mascotas
                    .map((m) => `<option value="${m.id_mascota}">${this.escapeHtml(m.nombre)} (${this.escapeHtml(m.especie)})</option>`)
                    .join('');
            }
        } catch (error) {
            console.warn('No se pudieron cargar mascotas:', error);
        }
        return '<option value="1">Mascota #1</option>';
    }

    openDynamicModal(title, fieldsHtml, onSubmit) {
        let modal = document.getElementById('dynamicModuleModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'dynamicModuleModal';
            modal.className = 'modal';
            modal.innerHTML = `
                <div class="modal-content" style="width:380px;text-align:left;">
                    <h2 id="dynModalTitle" style="text-align:center;margin-top:0;"></h2>
                    <form id="dynModalForm"></form>
                </div>
            `;
            document.body.appendChild(modal);
            modal.addEventListener('click', (event) => {
                if (event.target === modal) modal.style.display = 'none';
            });
        }

        document.getElementById('dynModalTitle').textContent = title;
        const form = document.getElementById('dynModalForm');
        form.innerHTML = `
            ${fieldsHtml}
            <div class="modal-actions">
                <button type="button" id="dynCancelBtn" style="background:#9ac5ff;">Cancelar</button>
                <button type="submit">Guardar</button>
            </div>
        `;
        document.getElementById('dynCancelBtn').addEventListener('click', () => {
            modal.style.display = 'none';
        });

        form.onsubmit = async (event) => {
            event.preventDefault();
            try {
                await onSubmit(form);
                modal.style.display = 'none';
            } catch (error) {
                alert(`❌ ${error.message}`);
            }
        };

        modal.style.display = 'flex';
    }

    /* ========================= VACUNAS ========================= */
    initVacunas() {
        const load = async (q = '') => {
            const url = q ? `../../api/vacunas.php?q=${encodeURIComponent(q)}` : '../../api/vacunas.php';
            const res = await this.fetchJson(url);
            const items = res.data || [];
            this.cardsContainer.innerHTML = items.length === 0
                ? '<p>No hay vacunas registradas.</p>'
                : items.map((v) => `
                    <div class="card">
                        <h3>💉 ${this.escapeHtml(v.nombre)}</h3>
                        <p>Mascota: <strong>${this.escapeHtml(v.mascota_nombre)}</strong></p>
                        <span>📅 Aplicada: ${this.escapeHtml(v.fecha_aplicacion)}</span><br>
                        <span>⏰ Próxima dosis: ${this.escapeHtml(v.proxima_dosis)}</span>
                        ${v.observaciones ? `<p style="font-size:13px;color:#555;">${this.escapeHtml(v.observaciones)}</p>` : ''}
                        <div class="actions">
                            <button type="button" class="danger btn-del-vacuna" data-id="${v.id_vacuna}">🗑️ Eliminar</button>
                        </div>
                    </div>
                `).join('');

            this.cardsContainer.querySelectorAll('.btn-del-vacuna').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    if (!confirm('¿Eliminar este registro de vacuna?')) return;
                    await this.fetchJson(`../../api/vacunas.php?id=${btn.dataset.id}`, { method: 'DELETE' });
                    load(this.searchInput?.value.trim() || '');
                });
            });
        };

        this.searchInput?.addEventListener('input', () => load(this.searchInput.value.trim()));
        this.addButton?.addEventListener('click', async () => {
            const options = await this.fetchMascotasOptions();
            this.openDynamicModal('Registrar Vacuna', `
                <label>Mascota:</label><select id="vacMascota" required style="width:100%;padding:8px;margin:6px 0 12px;">${options}</select>
                <label>Vacuna:</label><input type="text" id="vacNombre" required placeholder="Ej. Antirrábica">
                <label>Fecha aplicación:</label><input type="date" id="vacFecha" required>
                <label>Próxima dosis:</label><input type="date" id="vacProxima" required>
                <label>Observaciones:</label><input type="text" id="vacObs" placeholder="Opcional">
            `, async () => {
                await this.fetchJson('../../api/vacunas.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id_mascota: Number(document.getElementById('vacMascota').value),
                        nombre: document.getElementById('vacNombre').value.trim(),
                        fecha_aplicacion: document.getElementById('vacFecha').value,
                        proxima_dosis: document.getElementById('vacProxima').value,
                        observaciones: document.getElementById('vacObs').value.trim(),
                    }),
                });
                alert('✅ Vacuna registrada correctamente.');
                await load();
            });
        });

        load();
    }

    /* ========================= HISTORIAL MÉDICO ========================= */
    initHistorial() {
        const load = async (q = '') => {
            const url = q ? `../../api/historial.php?q=${encodeURIComponent(q)}` : '../../api/historial.php';
            const res = await this.fetchJson(url);
            const items = res.data || [];
            this.cardsContainer.innerHTML = items.length === 0
                ? '<p>No hay registros médicos.</p>'
                : items.map((h) => `
                    <div class="card">
                        <h3>🩺 ${this.escapeHtml(h.tipo)}</h3>
                        <p><strong>${this.escapeHtml(h.mascota_nombre)}</strong> — ${this.escapeHtml(h.descripcion)}</p>
                        <span>📅 ${this.escapeHtml(String(h.fecha).slice(0, 10))} • ⚖️ ${h.peso} kg</span><br>
                        <span style="font-size:13px;color:#555;">Vet: ${this.escapeHtml(h.veterinario || 'N/A')}</span>
                        <div class="actions">
                            <button type="button" class="danger btn-del-hist" data-id="${h.id_historial}">🗑️ Eliminar</button>
                        </div>
                    </div>
                `).join('');

            this.cardsContainer.querySelectorAll('.btn-del-hist').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    if (!confirm('¿Eliminar este registro médico?')) return;
                    await this.fetchJson(`../../api/historial.php?id=${btn.dataset.id}`, { method: 'DELETE' });
                    load(this.searchInput?.value.trim() || '');
                });
            });
        };

        this.searchInput?.addEventListener('input', () => load(this.searchInput.value.trim()));
        this.addButton?.addEventListener('click', async () => {
            const options = await this.fetchMascotasOptions();
            this.openDynamicModal('Agregar Registro Médico', `
                <label>Mascota:</label><select id="hisMascota" required style="width:100%;padding:8px;margin:6px 0 12px;">${options}</select>
                <label>Tipo:</label><input type="text" id="hisTipo" required placeholder="Ej. Consulta general">
                <label>Descripción:</label><input type="text" id="hisDesc" required placeholder="Motivo o detalle">
                <label>Diagnóstico:</label><input type="text" id="hisDiag" placeholder="Diagnóstico">
                <label>Tratamiento:</label><input type="text" id="hisTrat" placeholder="Tratamiento">
                <label>Veterinario:</label><input type="text" id="hisVet" placeholder="Nombre del veterinario">
                <label>Peso (kg):</label><input type="number" id="hisPeso" step="0.01" min="0" value="0">
            `, async () => {
                await this.fetchJson('../../api/historial.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id_mascota: Number(document.getElementById('hisMascota').value),
                        tipo: document.getElementById('hisTipo').value.trim(),
                        descripcion: document.getElementById('hisDesc').value.trim(),
                        diagnostico: document.getElementById('hisDiag').value.trim(),
                        tratamiento: document.getElementById('hisTrat').value.trim(),
                        veterinario: document.getElementById('hisVet').value.trim(),
                        peso: Number(document.getElementById('hisPeso').value || 0),
                    }),
                });
                alert('✅ Registro médico guardado correctamente.');
                await load();
            });
        });

        load();
    }

    /* ========================= RECORDATORIOS ========================= */
    initRecordatorios() {
        const load = async (q = '') => {
            const url = q ? `../../api/recordatorios.php?q=${encodeURIComponent(q)}` : '../../api/recordatorios.php';
            const res = await this.fetchJson(url);
            const items = res.data || [];
            this.cardsContainer.innerHTML = items.length === 0
                ? '<p>No hay recordatorios programados.</p>'
                : items.map((r) => `
                    <div class="card">
                        <h3>⏰ ${this.escapeHtml(r.tipo)}</h3>
                        <p>${this.escapeHtml(r.mascota_nombre)} • ${this.escapeHtml(r.fecha)}</p>
                        <span>🔁 ${this.escapeHtml(r.repeticion)} | ${Number(r.notificar_email) ? '📧 Email' : ''} ${Number(r.notificar_push) ? '🔔 Push' : ''}</span>
                        <div class="actions">
                            <button type="button" class="danger btn-del-rec" data-id="${r.id_recordatorio}">🗑️ Eliminar</button>
                        </div>
                    </div>
                `).join('');

            this.cardsContainer.querySelectorAll('.btn-del-rec').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    if (!confirm('¿Eliminar este recordatorio?')) return;
                    await this.fetchJson(`../../api/recordatorios.php?id=${btn.dataset.id}`, { method: 'DELETE' });
                    load(this.searchInput?.value.trim() || '');
                });
            });
        };

        this.searchInput?.addEventListener('input', () => load(this.searchInput.value.trim()));
        this.addButton?.addEventListener('click', async () => {
            const options = await this.fetchMascotasOptions();
            this.openDynamicModal('Crear Recordatorio', `
                <label>Mascota:</label><select id="recMascota" required style="width:100%;padding:8px;margin:6px 0 12px;">${options}</select>
                <label>Actividad / Tipo:</label><input type="text" id="recTipo" required placeholder="Ej. Baño, Vacuna, Medicamento">
                <label>Fecha y hora:</label><input type="datetime-local" id="recFecha" required>
                <label>Repetición:</label><input type="text" id="recRep" value="Mensual" placeholder="Ej. Única vez, Semanal, Mensual">
            `, async () => {
                await this.fetchJson('../../api/recordatorios.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id_mascota: Number(document.getElementById('recMascota').value),
                        tipo: document.getElementById('recTipo').value.trim(),
                        fecha: document.getElementById('recFecha').value,
                        repeticion: document.getElementById('recRep').value.trim(),
                        notificar_email: 1,
                        notificar_push: 1,
                    }),
                });
                alert('✅ Recordatorio creado correctamente.');
                await load();
            });
        });

        load();
    }

    /* ========================= NOTIFICACIONES ========================= */
    initNotificaciones() {
        const load = async () => {
            const res = await this.fetchJson('../../api/notificaciones.php');
            const items = res.data || [];
            this.cardsContainer.innerHTML = items.length === 0
                ? '<p>No tienes notificaciones.</p>'
                : items.map((n) => `
                    <div class="card" style="opacity:${Number(n.leido) ? '0.7' : '1'};">
                        <h3>${Number(n.leido) ? '✅' : '🔔'} ${this.escapeHtml(n.titulo)}</h3>
                        <p>${this.escapeHtml(n.mensaje)}</p>
                        <span>📅 ${this.escapeHtml(n.fecha)} • ${Number(n.leido) ? 'Leída' : 'Pendiente'}</span>
                        <div class="actions">
                            ${Number(n.leido) ? '' : `<button type="button" class="btn-read-notif" data-id="${n.id_notificacion}">✔️ Marcar leída</button>`}
                            <button type="button" class="danger btn-del-notif" data-id="${n.id_notificacion}">🗑️ Eliminar</button>
                        </div>
                    </div>
                `).join('');

            this.cardsContainer.querySelectorAll('.btn-read-notif').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    await this.fetchJson('../../api/notificaciones.php', {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id_notificacion: Number(btn.dataset.id) }),
                    });
                    load();
                });
            });

            this.cardsContainer.querySelectorAll('.btn-del-notif').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    await this.fetchJson(`../../api/notificaciones.php?id=${btn.dataset.id}`, { method: 'DELETE' });
                    load();
                });
            });
        };

        this.addButton?.addEventListener('click', async () => {
            await this.fetchJson('../../api/notificaciones.php', {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({}),
            });
            load();
        });

        load();
    }

    /* ========================= BIBLIOTECA / TIPS ========================= */
    initBiblioteca() {
        const tabs = document.querySelectorAll('.tabs .tab');
        const input = document.querySelector('.full-width-input');
        const emptyBox = document.querySelector('.empty-state-box');
        if (!emptyBox) return;

        let container = document.getElementById('bibliotecaCards');
        if (!container) {
            container = document.createElement('div');
            container.id = 'bibliotecaCards';
            container.className = 'cards';
            emptyBox.parentNode.insertBefore(container, emptyBox);
        }

        let currentTipo = 'tip';

        const load = async () => {
            const q = input?.value.trim() || '';
            const url = `../../api/tips.php?tipo=${encodeURIComponent(currentTipo)}&q=${encodeURIComponent(q)}`;
            const res = await this.fetchJson(url);
            const items = res.data || [];

            if (items.length === 0) {
                container.innerHTML = '';
                emptyBox.style.display = 'block';
                return;
            }

            emptyBox.style.display = 'none';
            container.innerHTML = items.map((t) => `
                <div class="card">
                    <h3>${t.tipo === 'enfermedad' ? '🩺' : '📖'} ${this.escapeHtml(t.titulo)}</h3>
                    <p>${this.escapeHtml(t.descripcion)}</p>
                    <span>📅 ${this.escapeHtml(String(t.fecha_publicacion).slice(0, 10))}</span>
                </div>
            `).join('');
        };

        tabs.forEach((tab, idx) => {
            tab.addEventListener('click', () => {
                tabs.forEach((t) => t.classList.remove('active'));
                tab.classList.add('active');
                currentTipo = idx === 0 ? 'tip' : 'enfermedad';
                load();
            });
        });

        input?.addEventListener('input', load);
        load();
    }

    /* ========================= RAZAS ========================= */
    initRazas() {
        const load = async (q = '') => {
            const res = await this.fetchJson('../../api/razas.php');
            let items = res.data || [];
            if (q) {
                const term = q.toLowerCase();
                items = items.filter((r) =>
                    r.nombre.toLowerCase().includes(term) || r.especie.toLowerCase().includes(term)
                );
            }

            const iconMap = { perro: '🐶 Perro', gato: '🐱 Gato', ave: '🦜 Ave' };
            this.cardsContainer.innerHTML = items.length === 0
                ? '<p>No se encontraron razas.</p>'
                : items.map((r) => `
                    <div class="card">
                        <img src="../../assets/FondoMono.png" alt="${this.escapeHtml(r.nombre)}">
                        <h3>${this.escapeHtml(r.nombre)}</h3>
                        <p>${iconMap[r.especie] || this.escapeHtml(r.especie)}</p>
                        <span>ID Raza #${r.id_raza}</span>
                    </div>
                `).join('');
        };

        this.searchInput?.addEventListener('input', () => load(this.searchInput.value.trim()));
        load();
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
    const manager = new ModulosManager();
    manager.init();
});
