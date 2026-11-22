/**
 * Módulo de autenticación en el frontend (VitaPet).
 * Conecta los formularios de Login y Registro con api/auth.php (PHP + MySQL).
 */

const AUTH_API_URL = '../../api/auth.php';

// Mostrar / ocultar contraseña
document.querySelectorAll('.toggle-password, .toggle-password-Inicio').forEach((icon) => {
    icon.addEventListener('click', () => {
        const input = icon.parentElement.querySelector('input');
        if (!input) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.textContent = '🙈';
        } else {
            input.type = 'password';
            icon.textContent = '👁️';
        }
    });
});

// Inicio de sesión (Login)
const loginForm = document.querySelector('form');

if (loginForm && document.title.includes('Inicio')) {
    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const correo = document.getElementById('email').value.trim();
        const contrasena = document.getElementById('password').value;

        if (!correo || !contrasena) {
            alert('⚠️ Completa todos los campos.');
            return;
        }

        try {
            const response = await fetch(`${AUTH_API_URL}?action=login`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ correo, contrasena }),
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                alert(`❌ ${result.message || 'No se pudo iniciar sesión.'}`);
                return;
            }

            localStorage.setItem('user', JSON.stringify(result.usuario));
            alert(`✅ Bienvenido(a), ${result.usuario.nombre_completo}`);
            window.location.href = '../app/dashboard.html';
        } catch (error) {
            alert('❌ Error de conexión con el servidor. Verifica que Apache y MySQL estén activos en XAMPP.');
        }
    });
}

// Registro de usuario
if (document.title.includes('Registro')) {
    const registerForm = document.querySelector('form');

    if (registerForm) {
        registerForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            const nombreCompleto = document.getElementById('fullname').value.trim();
            const correo = document.getElementById('email').value.trim();
            const contrasena = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            if (!nombreCompleto || !correo || !contrasena || !confirmPassword) {
                alert('⚠️ Todos los campos son obligatorios.');
                return;
            }

            if (contrasena !== confirmPassword) {
                alert('⚠️ Las contraseñas no coinciden.');
                return;
            }

            try {
                const response = await fetch(`${AUTH_API_URL}?action=register`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        nombre_completo: nombreCompleto,
                        correo,
                        contrasena,
                    }),
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    alert(`❌ ${result.message || 'No se pudo crear la cuenta.'}`);
                    return;
                }

                alert('✅ Cuenta creada correctamente. Ahora puedes iniciar sesión.');
                window.location.href = 'inicio.html';
            } catch (error) {
                alert('❌ Error de conexión con el servidor. Verifica que Apache y MySQL estén activos en XAMPP.');
            }
        });
    }
}
