// MOSTRAR / OCULTAR PASSWORD 👁️

document.querySelectorAll('.toggle-password, .toggle-password-Inicio')
.forEach(icon => {
    icon.addEventListener('click', () => {
        const input = icon.parentElement.querySelector("input");

        if (input.type === "password") {
            input.type = "text";
            icon.textContent = "🙈";
        } else {
            input.type = "password";
            icon.textContent = "👁️";
        }
    });
});



// LOGIN

const loginForm = document.querySelector("form");

if (loginForm && document.title.includes("Inicio")) {
    loginForm.addEventListener("submit", (e) => {
        e.preventDefault();

        const email = document.getElementById("email").value;
        const password = document.getElementById("password").value;

        if (!email || !password) {
            alert("⚠️ Completa todos los campos");
            return;
        }

        localStorage.setItem("user", email);

        alert("✅ Inicio de sesión exitoso");
        window.location.href = "../app/dashboard.html";
    });
}




// REGISTRO

if (document.title.includes("Registro")) {
    const form = document.querySelector("form");

    form.addEventListener("submit", (e) => {
        e.preventDefault();

        const name = document.getElementById("fullname").value;
        const email = document.getElementById("email").value;
        const password = document.getElementById("password").value;
        const confirm = document.getElementById("confirmPassword").value;

        if (!name || !email || !password || !confirm) {
            alert("⚠️ Todos los campos son obligatorios");
            return;
        }

        if (password !== confirm) {
            alert("❌ Las contraseñas no coinciden");
            return;
        }

        localStorage.setItem("user", email);

        alert("🎉 Cuenta creada correctamente");
        window.location.href = "inicio.html";
    });
}



// RECUPERAR CONTRASEÑA

if (document.title.includes("Recuperar")) {
    const form = document.querySelector("form");

    form.addEventListener("submit", (e) => {
        e.preventDefault();

        const email = document.getElementById("email").value;

        if (!email) {
            alert("⚠️ Ingresa tu correo");
            return;
        }

        alert("📩 Instrucciones enviadas (simulado)");
    });
}

