<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/SessionManager.php';

/**
 * Controlador CRUD para el módulo de Recordatorios (tabla recordatorios).
 */
class RecordatorioController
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
                $this->readRecordatorios();
                break;
            case 'POST':
                $this->createRecordatorio();
                break;
            case 'PUT':
                $this->updateRecordatorio();
                break;
            case 'DELETE':
                $this->deleteRecordatorio();
                break;
            default:
                $this->sendResponse(405, ['success' => false, 'message' => 'Método HTTP no permitido.']);
        }
    }

    private function readRecordatorios(): void
    {
        $searchQuery = trim((string) ($_GET['q'] ?? ''));

        $sql = 'SELECT r.id_recordatorio, r.id_mascota, m.nombre AS mascota_nombre,
                       r.tipo, r.fecha, r.repeticion, r.notificar_email,
                       r.notificar_push, r.estado
                FROM recordatorios r
                INNER JOIN mascotas m ON r.id_mascota = m.id_mascota
                WHERE 1=1';
        $params = [];

        if ($searchQuery !== '') {
            $sql .= ' AND (r.tipo LIKE :q1 OR m.nombre LIKE :q2 OR r.repeticion LIKE :q3)';
            $likeTerm = '%' . $searchQuery . '%';
            $params[':q1'] = $likeTerm;
            $params[':q2'] = $likeTerm;
            $params[':q3'] = $likeTerm;
        }

        $sql .= ' ORDER BY r.fecha ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $this->sendResponse(200, ['success' => true, 'data' => $stmt->fetchAll()]);
    }

    private function createRecordatorio(): void
    {
        $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];

        if ((int) ($data['id_mascota'] ?? 0) <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'Debes seleccionar una mascota.']);
            return;
        }
        if (trim((string) ($data['tipo'] ?? '')) === '' || trim((string) ($data['fecha'] ?? '')) === '') {
            $this->sendResponse(400, ['success' => false, 'message' => 'Tipo y fecha del recordatorio son obligatorios.']);
            return;
        }

        $fechaSql = str_replace('T', ' ', (string) $data['fecha']);
        if (strlen($fechaSql) === 16) {
            $fechaSql .= ':00';
        }

        $stmt = $this->db->prepare(
            'INSERT INTO recordatorios
             (id_mascota, tipo, fecha, repeticion, notificar_email, notificar_push, estado)
             VALUES
             (:id_mascota, :tipo, :fecha, :repeticion, :notificar_email, :notificar_push, :estado)'
        );
        $stmt->execute([
            ':id_mascota' => (int) $data['id_mascota'],
            ':tipo' => trim((string) $data['tipo']),
            ':fecha' => $fechaSql,
            ':repeticion' => trim((string) ($data['repeticion'] ?? 'Única vez')),
            ':notificar_email' => !empty($data['notificar_email']) ? 1 : 0,
            ':notificar_push' => !empty($data['notificar_push']) ? 1 : 0,
            ':estado' => isset($data['estado']) ? (int) $data['estado'] : 1,
        ]);

        $this->sendResponse(201, [
            'success' => true,
            'message' => 'Recordatorio creado correctamente.',
            'id_recordatorio' => (int) $this->db->lastInsertId(),
        ]);
    }

    private function updateRecordatorio(): void
    {
        $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
        $idRecordatorio = (int) ($data['id_recordatorio'] ?? 0);
        if ($idRecordatorio <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'ID de recordatorio no válido.']);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE recordatorios
             SET tipo = :tipo,
                 fecha = :fecha,
                 repeticion = :repeticion,
                 estado = :estado
             WHERE id_recordatorio = :id_recordatorio'
        );
        $stmt->execute([
            ':tipo' => trim((string) ($data['tipo'] ?? 'General')),
            ':fecha' => str_replace('T', ' ', (string) ($data['fecha'] ?? date('Y-m-d H:i:s'))),
            ':repeticion' => trim((string) ($data['repeticion'] ?? 'Única vez')),
            ':estado' => isset($data['estado']) ? (int) $data['estado'] : 1,
            ':id_recordatorio' => $idRecordatorio,
        ]);

        $this->sendResponse(200, ['success' => true, 'message' => 'Recordatorio actualizado correctamente.']);
    }

    private function deleteRecordatorio(): void
    {
        $idRecordatorio = (int) ($_GET['id'] ?? 0);
        if ($idRecordatorio <= 0) {
            $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
            $idRecordatorio = (int) ($data['id_recordatorio'] ?? 0);
        }

        if ($idRecordatorio <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'ID de recordatorio no válido.']);
            return;
        }

        $stmt = $this->db->prepare('DELETE FROM recordatorios WHERE id_recordatorio = :id_recordatorio');
        $stmt->execute([':id_recordatorio' => $idRecordatorio]);

        if ($stmt->rowCount() === 0) {
            $this->sendResponse(404, ['success' => false, 'message' => 'Recordatorio no encontrado.']);
            return;
        }

        $this->sendResponse(200, ['success' => true, 'message' => 'Recordatorio eliminado correctamente.']);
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
    $controller = new RecordatorioController($database->getConnection());
    $controller->handleRequest();
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor: ' . $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
