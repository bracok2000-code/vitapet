/**
 * Módulo de Exportación Clínica a PDF (VitaPet): genera ficha imprimible desde las APIs en vivo.
 */

class ExportarPdfManager {
    constructor() {
        this.petSelect = document.getElementById('pet');
        this.incHistorial = document.getElementById('incHistorial');
        this.incVacunas = document.getElementById('incVacunas');
        this.incRecordatorios = document.getElementById('incRecordatorios');
        this.incBanos = document.getElementById('incBanos');
        this.startDate = document.getElementById('startDate');
        this.endDate = document.getElementById('endDate');
        this.btnGenerar = document.getElementById('btnGenerarPdf');
        this.preview = document.getElementById('reportPreview');

        this.mascotas = [];
        this.vacunas = [];
        this.historial = [];
        this.recordatorios = [];
        this.banos = [];
    }

    async init() {
        if (!this.petSelect || !this.preview) return;

        [this.petSelect, this.incHistorial, this.incVacunas, this.incRecordatorios, this.incBanos, this.startDate, this.endDate].forEach(
            (el) => el?.addEventListener('change', () => this.renderPreview())
        );

        this.btnGenerar?.addEventListener('click', () => {
            this.renderPreview();
            window.print();
        });

        await this.loadAllData();
    }

    async loadAllData() {
        try {
            const [mRes, vRes, hRes, rRes, bRes] = await Promise.all([
                fetch('../../api/mascotas.php').then((r) => r.json()),
                fetch('../../api/vacunas.php').then((r) => r.json()),
                fetch('../../api/historial.php').then((r) => r.json()),
                fetch('../../api/recordatorios.php').then((r) => r.json()),
                fetch('../../api/banos.php').then((r) => r.json()),
            ]);

            this.mascotas = mRes.data || [];
            this.vacunas = vRes.data || [];
            this.historial = hRes.data || [];
            this.recordatorios = rRes.data || [];
            this.banos = bRes.data || [];

            if (this.mascotas.length === 0) {
                this.petSelect.innerHTML = '<option value="">Sin mascotas</option>';
                this.preview.innerHTML = '<p>No hay mascotas registradas para exportar.</p>';
                return;
            }

            this.petSelect.innerHTML = this.mascotas
                .map((m) => `<option value="${m.id_mascota}">${this.escapeHtml(m.nombre)} (${this.escapeHtml(m.especie)})</option>`)
                .join('');

            this.renderPreview();
        } catch (error) {
            this.preview.innerHTML = '<p>❌ Error al cargar los datos clínicos desde XAMPP.</p>';
        }
    }

    inDateRange(dateStr) {
        const raw = String(dateStr || '').slice(0, 10);
        if (!raw) return true;
        if (this.startDate?.value && raw < this.startDate.value) return false;
        if (this.endDate?.value && raw > this.endDate.value) return false;
        return true;
    }

    renderPreview() {
        const petId = Number(this.petSelect.value);
        const mascota = this.mascotas.find((m) => Number(m.id_mascota) === petId);
        if (!mascota) return;

        const fotoSrc = mascota.foto
            ? `../../${String(mascota.foto).replace(/^\/+/, '')}`
            : '../../assets/Logo-Vitapet2.png';

        let html = `
            <div style="display:flex;align-items:center;gap:16px;border-bottom:2px solid #00a86b;padding-bottom:12px;margin-bottom:14px;">
                <img src="${this.escapeHtml(fotoSrc)}" alt="${this.escapeHtml(mascota.nombre)}"
                     style="width:80px;height:80px;border-radius:50%;object-fit:cover;"
                     onerror="this.src='../../assets/Logo-Vitapet2.png'">
                <div>
                    <h2 style="margin:0;">Ficha Clínica VitaPet: ${this.escapeHtml(mascota.nombre)}</h2>
                    <p style="margin:4px 0 0;color:#475569;">
                        ${this.escapeHtml(mascota.especie)} • ${this.escapeHtml(mascota.raza_nombre)} • ${this.escapeHtml(mascota.sexo)}
                        ${mascota.peso ? ` • ${mascota.peso} kg` : ''}
                    </p>
                    <small style="color:#64748b;">Nacimiento: ${this.escapeHtml(mascota.fecha_nacimiento || 'No registrado')}</small>
                </div>
            </div>
        `;

        if (this.incVacunas?.checked) {
            const rows = this.vacunas.filter(
                (v) => Number(v.id_mascota) === petId && this.inDateRange(v.fecha_aplicacion)
            );
            html += '<h3>💉 Vacunas y Controles</h3>';
            html += rows.length
                ? `<table><thead><tr><th>Vacuna</th><th>Aplicación</th><th>Próxima Dosis</th><th>Observaciones</th></tr></thead><tbody>` +
                  rows.map((v) => `<tr><td>${this.escapeHtml(v.nombre)}</td><td>${this.escapeHtml(v.fecha_aplicacion)}</td><td>${this.escapeHtml(v.proxima_dosis)}</td><td>${this.escapeHtml(v.observaciones)}</td></tr>`).join('') +
                  '</tbody></table>'
                : '<p>Sin vacunas registradas en el rango.</p>';
        }

        if (this.incHistorial?.checked) {
            const rows = this.historial.filter(
                (h) => Number(h.id_mascota) === petId && this.inDateRange(h.fecha)
            );
            html += '<h3>📄 Historial Médico</h3>';
            html += rows.length
                ? `<table><thead><tr><th>Fecha</th><th>Tipo</th><th>Descripción</th><th>Veterinario</th><th>Peso</th></tr></thead><tbody>` +
                  rows.map((h) => `<tr><td>${this.escapeHtml(String(h.fecha).slice(0, 10))}</td><td>${this.escapeHtml(h.tipo)}</td><td>${this.escapeHtml(h.descripcion)}</td><td>${this.escapeHtml(h.veterinario)}</td><td>${h.peso} kg</td></tr>`).join('') +
                  '</tbody></table>'
                : '<p>Sin registros médicos en el rango.</p>';
        }

        if (this.incRecordatorios?.checked) {
            const rows = this.recordatorios.filter(
                (r) => Number(r.id_mascota) === petId && this.inDateRange(r.fecha)
            );
            html += '<h3>⏰ Recordatorios</h3>';
            html += rows.length
                ? `<table><thead><tr><th>Actividad</th><th>Fecha</th><th>Repetición</th></tr></thead><tbody>` +
                  rows.map((r) => `<tr><td>${this.escapeHtml(r.tipo)}</td><td>${this.escapeHtml(r.fecha)}</td><td>${this.escapeHtml(r.repeticion)}</td></tr>`).join('') +
                  '</tbody></table>'
                : '<p>Sin recordatorios en el rango.</p>';
        }

        if (this.incBanos?.checked) {
            const rows = this.banos.filter(
                (b) => Number(b.id_mascota) === petId && this.inDateRange(b.fecha)
            );
            html += '<h3>🛁 Historial de Baños</h3>';
            html += rows.length
                ? `<table><thead><tr><th>Fecha</th><th>Producto</th><th>Observaciones</th></tr></thead><tbody>` +
                  rows.map((b) => `<tr><td>${this.escapeHtml(b.fecha)}</td><td>${this.escapeHtml(b.producto)}</td><td>${this.escapeHtml(b.observaciones)}</td></tr>`).join('') +
                  '</tbody></table>'
                : '<p>Sin baños registrados en el rango.</p>';
        }

        this.preview.innerHTML = html;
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
    const manager = new ExportarPdfManager();
    manager.init();
});
