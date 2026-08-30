document.addEventListener("DOMContentLoaded", () => {

    const logoutBtn = document.getElementById("logoutBtn");
    const modal = document.getElementById("logoutModal");
    const cancelBtn = document.getElementById("cancelLogout");
    const confirmBtn = document.getElementById("confirmLogout");

    if (!logoutBtn || !modal) return; // seguridad

    logoutBtn.addEventListener("click", (e) => {
        e.preventDefault();
        modal.style.display = "flex";
    });

    cancelBtn.addEventListener("click", () => {
        modal.style.display = "none";
    });

    confirmBtn.addEventListener("click", () => {
        localStorage.removeItem("user");
        window.location.href = "../auth/inicio.html";
    });

    window.addEventListener("click", (e) => {
        if (e.target === modal) {
            modal.style.display = "none";
        }
    });

});


const buscador = document.querySelector(".search-input");

if (buscador) {
    buscador.addEventListener("input", () => {
        const texto = buscador.value.toLowerCase();

        const cards = document.querySelectorAll(".card");

        cards.forEach(card => {
            const nombre = card.querySelector("h3").textContent.toLowerCase();

            if (nombre.includes(texto)) {
                card.style.display = "block";
            } else {
                card.style.display = "none";
            }
        });
    });
}


//Add pet button

document.addEventListener("DOMContentLoaded", () => {

    const btnAgregar = document.getElementById("addPetBtn");
    const contenedor = document.querySelector(".cards");

    if (!btnAgregar || !contenedor) return;

    btnAgregar.addEventListener("click", () => {

        const nombre = prompt("Ingresa el nombre de tu mascota 🐶");

        if (!nombre) return;

        const card = document.createElement("div");
        card.classList.add("card");

        card.innerHTML = `
    <img src="../../assets/FondoMono.png" alt="Mascota">
    <h3>${nombre}</h3>
    <p>Perro - Raza desconocida</p>
    <span>Edad desconocida</span>

    <div class="actions">
        <button>&#9998; Editar</button>
        <button>&#10084; Ver Salud</button>
        <button>&#128276; Ver Recordatorios</button>
        <button>&#43; Agregar Registro</button>
        <button>&#128196; Ver Historial</button>
        <button>&#128101; Administrar Equipo</button>
        <button>&#128197; Sincronizar</button>
    </div>
`;

        contenedor.appendChild(card);

    });

});