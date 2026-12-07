<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/SessionManager.php';

/**
 * Controlador REST para el módulo de Baños (tabla banos).
 */
class BanoController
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
                $this->readBanos();
                break;
            case 'POST':
                $this->createBano();
                break;
            case 'DELETE':
                $this->deleteBano();
                break;
            default:
                $this->sendResponse(405, ['success' => false, 'message' => 'Método HTTP no permitido.']);
        }
    }

    private function readBanos(): void
    {
        $searchQuery = trim((string) ($_GET['q'] ?? ''));

        $sql = 'SELECT b.id_bano, b.id_mascota, m.nombre AS mascota_nombre,
                       b.fecha, b.producto, b.observaciones
                FROM banos b
                INNER JOIN mascotas m ON b.id_mascota = m.id_mascota
                WHERE 1=1';
        $params = [];

        if ($searchQuery !== '') {
            $sql .= ' AND (m.nombre LIKE :q1 OR b.producto LIKE :q2 OR b.observaciones LIKE :q3)';
            $likeTerm = '%' . $searchQuery . '%';
            $params[':q1'] = $likeTerm;
            $params[':q2'] = $likeTerm;
            $params[':q3'] = $likeTerm;
        }

        $sql .= ' ORDER BY b.fecha DESC, b.id_bano DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $this->sendResponse(200, ['success' => true, 'data' => $stmt->fetchAll()]);
    }

    private function createBano(): void
    {
        $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];

        if ((int) ($data['id_mascota'] ?? 0) <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'Debes seleccionar una mascota.']);
            return;
        }
        if (trim((string) ($data['fecha'] ?? '')) === '' || trim((string) ($data['producto'] ?? '')) === '') {
            $this->sendResponse(400, ['success' => false, 'message' => 'Fecha y producto del baño son obligatorios.']);
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO banos (id_mascota, fecha, producto, observaciones)
             VALUES (:id_mascota, :fecha, :producto, :observaciones)'
        );
        $stmt->execute([
            ':id_mascota' => (int) $data['id_mascota'],
            ':fecha' => $data['fecha'],
            ':producto' => trim((string) $data['producto']),
            ':observaciones' => trim((string) ($data['observaciones'] ?? '')),
        ]);

        $this->sendResponse(201, [
            'success' => true,
            'message' => 'Baño registrado correctamente.',
            'id_bano' => (int) $this->db->lastInsertId(),
        ]);
    }

    private function deleteBano(): void
    {
        $idBano = (int) ($_GET['id'] ?? 0);
        if ($idBano <= 0) {
            $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
            $idBano = (int) ($data['id_bano'] ?? 0);
        }

        if ($idBano <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'ID de baño no válido.']);
            return;
        }

        $stmt = $this->db->prepare('DELETE FROM banos WHERE id_bano = :id_bano');
        $stmt->execute([':id_bano' => $idBano]);

        if ($stmt->rowCount() === 0) {
            $this->sendResponse(404, ['success' => false, 'message' => 'Registro de baño no encontrado.']);
            return;
        }

        $this->sendResponse(200, ['success' => true, 'message' => 'Registro de baño eliminado correctamente.']);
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
    $controller = new BanoController($database->getConnection());
    $controller->handleRequest();
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor: ' . $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
