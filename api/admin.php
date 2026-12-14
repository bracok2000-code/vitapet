<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/SessionManager.php';

/**
 * Controlador de administración del sistema (estadísticas, usuarios y catálogo de razas).
 */
class AdminController
{
    private PDO $db;
    private SessionManager $sessionManager;
    private array $especiesPermitidas = ['perro', 'gato', 'ave'];

    public function __construct(PDO $db, SessionManager $sessionManager)
    {
        $this->db = $db;
        $this->sessionManager = $sessionManager;
        $this->sessionManager->start();
    }

    public function handleRequest(): void
    {
        $currentUser = $this->sessionManager->getUser();
        if ($currentUser === null || ($currentUser['rol'] ?? '') !== 'admin') {
            $this->sendResponse(403, [
                'success' => false,
                'message' => 'Acceso restringido al rol Administrador.',
            ]);
            return;
        }

        $action = $_GET['action'] ?? '';
        $method = $_SERVER['REQUEST_METHOD'];

        if ($method === 'GET' && ($action === '' || $action === 'stats')) {
            $this->getStats();
            return;
        }

        $payload = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
        $action = $action ?: ($payload['action'] ?? '');

        if ($method === 'PUT' && $action === 'toggle_user') {
            $this->toggleUser($payload, (int) $currentUser['id_usuario']);
            return;
        }

        if ($method === 'POST' && $action === 'create_raza') {
            $this->createRaza($payload);
            return;
        }

        $this->sendResponse(400, ['success' => false, 'message' => 'Acción administrativa no válida.']);
    }

    private function getStats(): void
    {
        $tables = ['usuarios', 'mascotas', 'vacunas', 'historial_medico', 'razas', 'tips_enfermedades'];
        $stats = [];

        foreach ($tables as $table) {
            $stats[$table] = (int) $this->db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        }

        $stmtUsers = $this->db->query(
            'SELECT id_usuario, nombre_completo, correo, rol, estado, fecha_registro
             FROM usuarios
             ORDER BY id_usuario ASC'
        );

        $this->sendResponse(200, [
            'success' => true,
            'stats' => $stats,
            'usuarios' => $stmtUsers->fetchAll(),
        ]);
    }

    private function toggleUser(array $data, int $currentUserId): void
    {
        $idUsuario = (int) ($data['id_usuario'] ?? 0);
        if ($idUsuario <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'ID de usuario no válido.']);
            return;
        }

        if ($idUsuario === $currentUserId) {
            $this->sendResponse(400, ['success' => false, 'message' => 'No puedes desactivar tu propia cuenta activa.']);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE usuarios
             SET estado = CASE WHEN estado = 1 THEN 0 ELSE 1 END
             WHERE id_usuario = :id_usuario'
        );
        $stmt->execute([':id_usuario' => $idUsuario]);

        if ($stmt->rowCount() === 0) {
            $this->sendResponse(404, ['success' => false, 'message' => 'Usuario no encontrado.']);
            return;
        }

        $this->sendResponse(200, ['success' => true, 'message' => 'Estado del usuario actualizado correctamente.']);
    }

    private function createRaza(array $data): void
    {
        $nombre = trim((string) ($data['nombre'] ?? ''));
        $especie = trim((string) ($data['especie'] ?? ''));

        if ($nombre === '') {
            $this->sendResponse(400, ['success' => false, 'message' => 'El nombre de la raza es obligatorio.']);
            return;
        }

        if (!in_array($especie, $this->especiesPermitidas, true)) {
            $this->sendResponse(400, ['success' => false, 'message' => 'La especie debe ser perro, gato o ave.']);
            return;
        }

        $stmtCheck = $this->db->prepare('SELECT id_raza FROM razas WHERE LOWER(nombre) = LOWER(:nombre) LIMIT 1');
        $stmtCheck->execute([':nombre' => $nombre]);
        if ($stmtCheck->fetch()) {
            $this->sendResponse(409, ['success' => false, 'message' => 'Ya existe una raza registrada con ese nombre.']);
            return;
        }

        $stmtInsert = $this->db->prepare('INSERT INTO razas (nombre, especie) VALUES (:nombre, :especie)');
        $stmtInsert->execute([
            ':nombre' => $nombre,
            ':especie' => $especie,
        ]);

        $this->sendResponse(201, [
            'success' => true,
            'message' => 'Raza agregada correctamente.',
            'id_raza' => (int) $this->db->lastInsertId(),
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
    $controller = new AdminController($database->getConnection(), $sessionManager);
    $controller->handleRequest();
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor: ' . $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
