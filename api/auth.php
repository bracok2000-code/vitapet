<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/SessionManager.php';

/**
 * Controlador de autenticación de usuarios (Login, Registro, Sesión y Cierre de Sesión).
 */
class AuthController
{
    private PDO $db;
    private SessionManager $sessionManager;

    public function __construct(PDO $db, SessionManager $sessionManager)
    {
        $this->db = $db;
        $this->sessionManager = $sessionManager;
        $this->sessionManager->start();
    }

    public function handleRequest(): void
    {
        $action = $_GET['action'] ?? '';
        $method = $_SERVER['REQUEST_METHOD'];

        if ($method === 'GET' && $action === 'session') {
            $this->getSession();
            return;
        }

        if ($action === 'logout') {
            $this->logout();
            return;
        }

        if ($method === 'POST') {
            $payload = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
            $action = $action ?: ($payload['action'] ?? '');

            if ($action === 'register') {
                $this->register($payload);
                return;
            }

            if ($action === 'login') {
                $this->login($payload);
                return;
            }

            if ($action === 'change_password') {
                $this->changePassword($payload);
                return;
            }
        }

        $this->sendResponse(400, ['success' => false, 'message' => 'Acción no válida.']);
    }

    private function register(array $data): void
    {
        $nombreCompleto = trim((string) ($data['nombre_completo'] ?? ''));
        $correo = trim((string) ($data['correo'] ?? ''));
        $contrasena = (string) ($data['contrasena'] ?? '');

        if ($nombreCompleto === '' || $correo === '' || $contrasena === '') {
            $this->sendResponse(400, ['success' => false, 'message' => 'Todos los campos son obligatorios.']);
            return;
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->sendResponse(400, ['success' => false, 'message' => 'El correo electrónico no es válido.']);
            return;
        }

        if (strlen($contrasena) < 6) {
            $this->sendResponse(400, ['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.']);
            return;
        }

        $stmtCheck = $this->db->prepare('SELECT id_usuario FROM usuarios WHERE correo = :correo LIMIT 1');
        $stmtCheck->execute([':correo' => $correo]);

        if ($stmtCheck->fetch()) {
            $this->sendResponse(409, ['success' => false, 'message' => 'Ya existe una cuenta registrada con ese correo.']);
            return;
        }

        $passwordHash = password_hash($contrasena, PASSWORD_DEFAULT);

        $stmtInsert = $this->db->prepare(
            'INSERT INTO usuarios (nombre_completo, correo, contrasena, rol, estado)
             VALUES (:nombre_completo, :correo, :contrasena, :rol, :estado)'
        );

        $stmtInsert->execute([
            ':nombre_completo' => $nombreCompleto,
            ':correo' => $correo,
            ':contrasena' => $passwordHash,
            ':rol' => 'propietario',
            ':estado' => 1,
        ]);

        $this->sendResponse(201, [
            'success' => true,
            'message' => 'Cuenta creada correctamente.',
            'id_usuario' => (int) $this->db->lastInsertId(),
        ]);
    }

    private function login(array $data): void
    {
        $correo = trim((string) ($data['correo'] ?? ''));
        $contrasena = (string) ($data['contrasena'] ?? '');

        if ($correo === '' || $contrasena === '') {
            $this->sendResponse(400, ['success' => false, 'message' => 'Completa el correo y la contraseña.']);
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT id_usuario, nombre_completo, correo, contrasena, rol, estado
             FROM usuarios
             WHERE correo = :correo
             LIMIT 1'
        );
        $stmt->execute([':correo' => $correo]);
        $usuario = $stmt->fetch();

        if (!$usuario || (int) $usuario['estado'] !== 1) {
            $this->sendResponse(401, ['success' => false, 'message' => 'Credenciales inválidas o usuario inactivo.']);
            return;
        }

        $isValidPassword = password_verify($contrasena, $usuario['contrasena'])
            || hash_equals($usuario['contrasena'], $contrasena);

        if (!$isValidPassword) {
            $this->sendResponse(401, ['success' => false, 'message' => 'Correo o contraseña incorrectos.']);
            return;
        }

        $userData = [
            'id_usuario' => (int) $usuario['id_usuario'],
            'nombre_completo' => $usuario['nombre_completo'],
            'correo' => $usuario['correo'],
            'rol' => $usuario['rol'],
        ];

        $token = $this->sessionManager->createSession($userData);

        $this->sendResponse(200, [
            'success' => true,
            'message' => 'Inicio de sesión exitoso.',
            'usuario' => $userData,
            'token' => $token,
        ]);
    }

    private function changePassword(array $data): void
    {
        $sessionUser = $this->sessionManager->getUser();
        if ($sessionUser === null) {
            $this->sendResponse(401, ['success' => false, 'message' => 'Debes iniciar sesión para cambiar la contraseña.']);
            return;
        }

        $contrasenaActual = (string) ($data['contrasena_actual'] ?? '');
        $contrasenaNueva = (string) ($data['contrasena_nueva'] ?? '');

        if ($contrasenaActual === '' || $contrasenaNueva === '') {
            $this->sendResponse(400, ['success' => false, 'message' => 'Completa la contraseña actual y la nueva.']);
            return;
        }

        if (strlen($contrasenaNueva) < 6) {
            $this->sendResponse(400, ['success' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres.']);
            return;
        }

        $stmt = $this->db->prepare('SELECT contrasena FROM usuarios WHERE id_usuario = :id LIMIT 1');
        $stmt->execute([':id' => (int) $sessionUser['id_usuario']]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            $this->sendResponse(404, ['success' => false, 'message' => 'Usuario no encontrado.']);
            return;
        }

        $isCurrentValid = password_verify($contrasenaActual, $usuario['contrasena'])
            || hash_equals($usuario['contrasena'], $contrasenaActual);

        if (!$isCurrentValid) {
            $this->sendResponse(401, ['success' => false, 'message' => 'La contraseña actual es incorrecta.']);
            return;
        }

        $newHash = password_hash($contrasenaNueva, PASSWORD_DEFAULT);
        $stmtUpdate = $this->db->prepare('UPDATE usuarios SET contrasena = :contrasena WHERE id_usuario = :id');
        $stmtUpdate->execute([
            ':contrasena' => $newHash,
            ':id' => (int) $sessionUser['id_usuario'],
        ]);

        $this->sendResponse(200, ['success' => true, 'message' => 'Contraseña actualizada correctamente.']);
    }

    private function logout(): void
    {
        $this->sessionManager->destroy();

        $this->sendResponse(200, ['success' => true, 'message' => 'Sesión cerrada correctamente.']);
    }

    private function getSession(): void
    {
        $usuario = $this->sessionManager->getUser();
        $token = $this->sessionManager->getToken();

        if ($usuario !== null) {
            $this->sendResponse(200, [
                'success' => true,
                'authenticated' => true,
                'usuario' => $usuario,
                'token' => $token,
            ]);
            return;
        }

        $this->sendResponse(200, [
            'success' => true,
            'authenticated' => false,
            'usuario' => null,
            'token' => null,
        ]);
    }

    private function sendResponse(int $statusCode, array $payload): void
    {
        http_response_code($statusCode);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
}

try {
    $database = new Database();
    $sessionManager = new SessionManager();
    $controller = new AuthController($database->getConnection(), $sessionManager);
    $controller->handleRequest();
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor: ' . $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
