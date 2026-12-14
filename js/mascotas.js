/**
 * Módulo CRUD de Mascotas en el frontend (VitaPet).
 * Conecta dashboard.html con api/mascotas.php y api/razas.php (PHP + MySQL).
 */

class MascotaManager {
    constructor() {
        this.apiMascotas = '../../api/mascotas.php';
        this.apiRazas = '../../api/razas.php';
        this.razas = [];
        this.mascotas = [];

        this.cardsContainer = document.querySelector('.cards');
        this.searchInput = document.querySelector('.search-input');
        this.addPetBtn = document.getElementById('addPetBtn');
        this.petModal = document.getElementById('petModal');
        this.petForm = document.getElementById('petForm');
        this.modalTitle = document.getElementById('petModalTitle');
        this.cancelPetBtn = document.getElementById('cancelPetBtn');

        this.inputId = document.getElementById('petId');
        this.inputNombre = document.getElementById('petNombre');
        this.inputEspecie = document.getElementById('petEspecie');
        this.inputRaza = document.getElementById('petRaza');
        this.inputSexo = document.getElementById('petSexo');
        this.inputFechaNacimiento = document.getElementById('petFechaNacimiento');
        this.inputPeso = document.getElementById('petPeso');
        this.inputFoto = document.getElementById('petFoto');
    }

    async init() {
        if (!this.cardsContainer || !this.petForm) return;

        this.bindEvents();
        await this.loadRazas();
        await this.loadMascotas();
    }

    bindEvents() {
        this.addPetBtn?.addEventListener('click', () => this.openCreateModal());
        this.cancelPetBtn?.addEventListener('click', () => this.closeModal());

        window.addEventListener('click', (event) => {
            if (event.target === this.petModal) {
                this.closeModal();
            }
        });

        this.inputEspecie?.addEventListener('change', () => {
            this.populateRazasSelect(this.inputEspecie.value);
        });

        this.petForm?.addEventListener('submit', (event) => this.handleFormSubmit(event));

        this.searchInput?.addEventListener('input', () => {
            const query = this.searchInput.value.trim();
            this.loadMascotas(query);
        });
    }

    async loadRazas() {
        try {
            const response = await fetch(this.apiRazas);
            const result = await response.json();
            if (result.success) {
                this.razas = result.data || [];
                this.populateRazasSelect(this.inputEspecie.value);
            }
        } catch (error) {
            console.error('Error al cargar razas:', error);
        }
    }

    populateRazasSelect(especie, selectedRazaId = null) {
        if (!this.inputRaza) return;

        const filtered = this.razas.filter((raza) => raza.especie === especie);
        this.inputRaza.innerHTML = '';

        filtered.forEach((raza) => {
            const option = document.createElement('option');
            option.value = raza.id_raza;
            option.textContent = raza.nombre;
            if (selectedRazaId && Number(selectedRazaId) === Number(raza.id_raza)) {
                option.selected = true;
            }
            this.inputRaza.appendChild(option);
        });
    }

    async loadMascotas(searchQuery = '') {
        try {
            const url = searchQuery
                ? `${this.apiMascotas}?q=${encodeURIComponent(searchQuery)}`
                : this.apiMascotas;
            const response = await fetch(url);
            const result = await response.json();

            if (!response.ok || !result.success) {
                this.cardsContainer.innerHTML = `<p>❌ ${result.message || 'Error al cargar mascotas.'}</p>`;
                return;
            }

            this.mascotas = result.data || [];
            this.renderMascotas();
        } catch (error) {
            this.cardsContainer.innerHTML = '<p>❌ No se pudo conectar con la base de datos. Verifica XAMPP.</p>';
        }
    }

    renderMascotas() {
        this.cardsContainer.innerHTML = '';

        if (this.mascotas.length === 0) {
            this.cardsContainer.innerHTML = '<p>No hay mascotas registradas. Haz clic en "+Agregar Mascota" para crear una.</p>';
            return;
        }

        this.mascotas.forEach((mascota) => {
            const card = document.createElement('div');
            card.className = 'card';

            const edadTexto = this.calculateAge(mascota.fecha_nacimiento);
            const pesoTexto = mascota.peso ? ` • ${mascota.peso} kg` : '';
            const especieLabel = this.capitalize(mascota.especie);
            const sexoLabel = this.capitalize(mascota.sexo);
            const fotoSrc = mascota.foto
                ? `../../${String(mascota.foto).replace(/^\/+/, '')}`
                : '../../assets/Logo-Vitapet2.png';

            card.innerHTML = `
                <img src="${this.escapeHtml(fotoSrc)}" alt="${this.escapeHtml(mascota.nombre)}" onerror="this.src='../../assets/Logo-Vitapet2.png'">
                <h3>${this.escapeHtml(mascota.nombre)}</h3>
                <p>${especieLabel} - ${this.escapeHtml(mascota.raza_nombre)} (${sexoLabel})</p>
                <span>${edadTexto}${pesoTexto}</span>

                <div class="actions">
                    <button type="button" class="btn-edit-pet">&#9998; Editar</button>
                    <button type="button" class="btn-delete-pet">&#128465; Eliminar</button>
                    <button type="button" onclick="window.location.href='vacunas.html'">&#10084; Ver Salud</button>
                    <button type="button" onclick="window.location.href='recordatorios.html'">🔔 Ver Recordatorios</button>
                </div>
            `;

            card.querySelector('.btn-edit-pet').addEventListener('click', () => this.openEditModal(mascota));
            card.querySelector('.btn-delete-pet').addEventListener('click', () => this.deleteMascota(mascota));

            this.cardsContainer.appendChild(card);
        });
    }

    openCreateModal() {
        this.modalTitle.textContent = 'Agregar Mascota';
        this.petForm.reset();
        this.inputId.value = '';
        this.inputEspecie.value = 'perro';
        this.populateRazasSelect('perro');
        this.petModal.style.display = 'flex';
    }

    openEditModal(mascota) {
        this.modalTitle.textContent = `Editar Mascota: ${mascota.nombre}`;
        this.inputId.value = mascota.id_mascota;
        this.inputNombre.value = mascota.nombre;
        this.inputEspecie.value = mascota.especie;
        this.populateRazasSelect(mascota.especie, mascota.id_raza);
        this.inputSexo.value = mascota.sexo;
        this.inputFechaNacimiento.value = mascota.fecha_nacimiento;
        this.inputPeso.value = mascota.peso ?? '';
        if (this.inputFoto) {
            this.inputFoto.value = '';
        }
        this.petModal.style.display = 'flex';
    }

    closeModal() {
        this.petModal.style.display = 'none';
    }

    async handleFormSubmit(event) {
        event.preventDefault();

        const idMascota = this.inputId.value;
        const isEditing = Boolean(idMascota);

        const formData = new FormData();
        if (isEditing) {
            formData.append('id_mascota', String(Number(idMascota)));
            formData.append('_method', 'PUT');
        }
        formData.append('nombre', this.inputNombre.value.trim());
        formData.append('especie', this.inputEspecie.value);
        formData.append('id_raza', String(Number(this.inputRaza.value)));
        formData.append('sexo', this.inputSexo.value);
        formData.append('fecha_nacimiento', this.inputFechaNacimiento.value);
        if (this.inputPeso.value !== '') {
            formData.append('peso', String(Number(this.inputPeso.value)));
        }
        if (this.inputFoto?.files?.[0]) {
            formData.append('foto', this.inputFoto.files[0]);
        }

        try {
            const response = await fetch(this.apiMascotas, {
                method: 'POST',
                body: formData,
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                alert(`❌ ${result.message || 'No se pudo guardar la mascota.'}`);
                return;
            }

            this.closeModal();
            alert(`✅ ${result.message}`);
            await this.loadMascotas(this.searchInput?.value.trim() || '');
        } catch (error) {
            alert('❌ Error al comunicarse con el servidor.');
        }
    }

    async deleteMascota(mascota) {
        const confirmed = confirm(`¿Seguro que deseas eliminar a "${mascota.nombre}"?`);
        if (!confirmed) return;

        try {
            const response = await fetch(`${this.apiMascotas}?id=${mascota.id_mascota}`, {
                method: 'DELETE',
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                alert(`❌ ${result.message || 'No se pudo eliminar la mascota.'}`);
                return;
            }

            alert(`✅ ${result.message}`);
            await this.loadMascotas(this.searchInput?.value.trim() || '');
        } catch (error) {
            alert('❌ Error al comunicarse con el servidor.');
        }
    }

    calculateAge(fechaNacimiento) {
        if (!fechaNacimiento || String(fechaNacimiento).startsWith('0000-00-00')) {
            return 'Edad no registrada';
        }
        const birthDate = new Date(fechaNacimiento);
        if (Number.isNaN(birthDate.getTime())) {
            return 'Edad no registrada';
        }
        const today = new Date();
        let years = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            years--;
        }
        return years <= 0 ? 'Menos de 1 año' : `${years} ${years === 1 ? 'año' : 'años'}`;
    }

    capitalize(text) {
        if (!text) return '';
        return text.charAt(0).toUpperCase() + text.slice(1);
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
    const manager = new MascotaManager();
    manager.init();
});
