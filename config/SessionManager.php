<?php

declare(strict_types=1);

/**
 * Gestor de sesiones PHP con token alfanumérico de 32 caracteres para VitaPet.
 */
class SessionManager
{
    /**
     * Inicia la sesión PHP si aún no ha sido iniciada.
     */
    public function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Crea una sesión autenticada para el usuario y genera un token único de 32 caracteres.
     */
    public function createSession(array $usuario): string
    {
        $this->start();
        session_regenerate_id(true);

        $token = bin2hex(random_bytes(16));
        $_SESSION['usuario'] = $usuario;
        $_SESSION['token'] = $token;

        return $token;
    }

    /**
     * Retorna los datos del usuario autenticado o null si no hay sesión activa.
     */
    public function getUser(): ?array
    {
        $this->start();

        return isset($_SESSION['usuario']) && is_array($_SESSION['usuario'])
            ? $_SESSION['usuario']
            : null;
    }

    /**
     * Retorna el token de sesión actual o null si no existe.
     */
    public function getToken(): ?string
    {
        $this->start();

        return isset($_SESSION['token']) && is_string($_SESSION['token'])
            ? $_SESSION['token']
            : null;
    }

    /**
     * Verifica que el token recibido coincida con el token activo de la sesión.
     */
    public function validateToken(?string $token): bool
    {
        $currentToken = $this->getToken();
        if ($currentToken === null || $token === null || $token === '') {
            return false;
        }

        return hash_equals($currentToken, $token);
    }

    /**
     * Destruye por completo la sesión actual y limpia la cookie de sesión.
     */
    public function destroy(): void
    {
        $this->start();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }
}
