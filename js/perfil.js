/**
 * Módulo de Perfil y Cambio de Contraseña en configuración (VitaPet).
 */

document.addEventListener('DOMContentLoaded', async () => {
    const inputNombre = document.getElementById('perfilNombre');
    const inputCorreo = document.getElementById('perfilCorreo');
    const inputRol = document.getElementById('perfilRol');
    const passwordForm = document.getElementById('changePasswordForm');

    try {
        const response = await fetch('../../api/auth.php?action=session');
        const result = await response.json();

        if (result.authenticated && result.usuario) {
            const usuario = result.usuario;
            if (inputNombre) inputNombre.value = usuario.nombre_completo || '';
            if (inputCorreo) inputCorreo.value = usuario.correo || '';
            if (inputRol) {
                inputRol.value = usuario.rol === 'admin' ? 'Administrador' : 'Propietario';
            }
        }
    } catch (error) {
        console.error('Error al cargar datos del perfil:', error);
    }

    passwordForm?.addEventListener('submit', async (event) => {
        event.preventDefault();

        const contrasenaActual = document.getElementById('currentPassword').value;
        const contrasenaNueva = document.getElementById('newPassword').value;
        const confirmar = document.getElementById('confirmNewPassword').value;

        if (!contrasenaActual || !contrasenaNueva || !confirmar) {
            alert('⚠️ Completa todos los campos de contraseña.');
            return;
        }

        if (contrasenaNueva.length < 6) {
            alert('⚠️ La nueva contraseña debe tener al menos 6 caracteres.');
            return;
        }

        if (contrasenaNueva !== confirmar) {
            alert('⚠️ Las contraseñas nuevas no coinciden.');
            return;
        }

        try {
            const response = await fetch('../../api/auth.php?action=change_password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    contrasena_actual: contrasenaActual,
                    contrasena_nueva: contrasenaNueva,
                }),
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                alert(`❌ ${result.message || 'No se pudo actualizar la contraseña.'}`);
                return;
            }

            alert(`✅ ${result.message}`);
            passwordForm.reset();
        } catch (error) {
            alert('❌ Error de conexión con el servidor.');
        }
    });
});
