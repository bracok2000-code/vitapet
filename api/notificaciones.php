<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/SessionManager.php';

/**
 * Controlador REST para el módulo de Notificaciones (tabla notificaciones).
 */
class NotificacionController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function handleRequest(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];

        switch ($method) {
            case 'GET':
                $this->readNotificaciones();
                break;
            case 'PUT':
                $this->markAsRead();
                break;
            case 'DELETE':
                $this->deleteNotificacion();
                break;
            default:
                $this->sendResponse(405, ['success' => false, 'message' => 'Método HTTP no permitido.']);
        }
    }

    private function readNotificaciones(): void
    {
        $stmt = $this->db->query(
            'SELECT id_notificacion, id_usuario, titulo, mensaje, tipo, leido, fecha
             FROM notificaciones
             ORDER BY fecha DESC'
        );

        $this->sendResponse(200, ['success' => true, 'data' => $stmt->fetchAll()]);
    }

    private function markAsRead(): void
    {
        $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
        $idNotificacion = (int) ($data['id_notificacion'] ?? 0);

        if ($idNotificacion > 0) {
            $stmt = $this->db->prepare('UPDATE notificaciones SET leido = 1 WHERE id_notificacion = :id');
            $stmt->execute([':id' => $idNotificacion]);
            $this->sendResponse(200, ['success' => true, 'message' => 'Notificación marcada como leída.']);
            return;
        }

        $this->db->exec('UPDATE notificaciones SET leido = 1');
        $this->sendResponse(200, ['success' => true, 'message' => 'Todas las notificaciones fueron marcadas como leídas.']);
    }

    private function deleteNotificacion(): void
    {
        $idNotificacion = (int) ($_GET['id'] ?? 0);
        if ($idNotificacion <= 0) {
            $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
            $idNotificacion = (int) ($data['id_notificacion'] ?? 0);
        }

        if ($idNotificacion <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'ID de notificación no válido.']);
            return;
        }

        $stmt = $this->db->prepare('DELETE FROM notificaciones WHERE id_notificacion = :id');
        $stmt->execute([':id' => $idNotificacion]);

        if ($stmt->rowCount() === 0) {
            $this->sendResponse(404, ['success' => false, 'message' => 'Notificación no encontrada.']);
            return;
        }

        $this->sendResponse(200, ['success' => true, 'message' => 'Notificación eliminada correctamente.']);
    }

    private function sendResponse(int $statusCode, array $payload): void
    {
        http_response_code($statusCode);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
}

try {
    $sessionManager = new SessionManager();
    $sessionManager->start();
    $database = new Database();
    $controller = new NotificacionController($database->getConnection());
    $controller->handleRequest();
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor: ' . $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
