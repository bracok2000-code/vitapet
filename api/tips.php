<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/SessionManager.php';

/**
 * Controlador REST para la Biblioteca Educativa de Tips y Enfermedades (tabla tips_enfermedades).
 */
class TipsController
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
                $this->readTips();
                break;
            case 'POST':
                $this->createTip();
                break;
            case 'DELETE':
                $this->deleteTip();
                break;
            default:
                $this->sendResponse(405, ['success' => false, 'message' => 'Método HTTP no permitido.']);
        }
    }

    private function readTips(): void
    {
        $tipo = trim((string) ($_GET['tipo'] ?? ''));
        $searchQuery = trim((string) ($_GET['q'] ?? ''));

        $sql = 'SELECT id, titulo, descripcion, tipo, fecha_publicacion
                FROM tips_enfermedades
                WHERE 1=1';
        $params = [];

        if ($tipo !== '') {
            $sql .= ' AND LOWER(tipo) = LOWER(:tipo)';
            $params[':tipo'] = $tipo;
        }

        if ($searchQuery !== '') {
            $sql .= ' AND (titulo LIKE :q1 OR descripcion LIKE :q2)';
            $likeTerm = '%' . $searchQuery . '%';
            $params[':q1'] = $likeTerm;
            $params[':q2'] = $likeTerm;
        }

        $sql .= ' ORDER BY id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $this->sendResponse(200, ['success' => true, 'data' => $stmt->fetchAll()]);
    }

    private function createTip(): void
    {
        $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];

        if (trim((string) ($data['titulo'] ?? '')) === '' || trim((string) ($data['descripcion'] ?? '')) === '') {
            $this->sendResponse(400, ['success' => false, 'message' => 'Título y descripción son obligatorios.']);
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO tips_enfermedades (titulo, descripcion, tipo)
             VALUES (:titulo, :descripcion, :tipo)'
        );
        $stmt->execute([
            ':titulo' => trim((string) $data['titulo']),
            ':descripcion' => trim((string) $data['descripcion']),
            ':tipo' => trim((string) ($data['tipo'] ?? 'tip')),
        ]);

        $this->sendResponse(201, [
            'success' => true,
            'message' => 'Contenido publicado correctamente.',
            'id' => (int) $this->db->lastInsertId(),
        ]);
    }

    private function deleteTip(): void
    {
        $idTip = (int) ($_GET['id'] ?? 0);
        if ($idTip <= 0) {
            $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
            $idTip = (int) ($data['id'] ?? 0);
        }

        if ($idTip <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'ID de registro no válido.']);
            return;
        }

        $stmt = $this->db->prepare('DELETE FROM tips_enfermedades WHERE id = :id');
        $stmt->execute([':id' => $idTip]);

        if ($stmt->rowCount() === 0) {
            $this->sendResponse(404, ['success' => false, 'message' => 'Registro no encontrado.']);
            return;
        }

        $this->sendResponse(200, ['success' => true, 'message' => 'Registro eliminado correctamente.']);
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
    $controller = new TipsController($database->getConnection());
    $controller->handleRequest();
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor: ' . $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
