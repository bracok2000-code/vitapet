<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/SessionManager.php';

/**
 * Controlador REST para el módulo de Historial Médico (tabla historial_medico).
 */
class HistorialController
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
                $this->readHistorial();
                break;
            case 'POST':
                $this->createHistorial();
                break;
            case 'DELETE':
                $this->deleteHistorial();
                break;
            default:
                $this->sendResponse(405, ['success' => false, 'message' => 'Método HTTP no permitido.']);
        }
    }

    private function readHistorial(): void
    {
        $searchQuery = trim((string) ($_GET['q'] ?? ''));

        $sql = 'SELECT h.id_historial, h.id_mascota, m.nombre AS mascota_nombre,
                       h.fecha, h.tipo, h.descripcion, h.diagnostico,
                       h.tratamiento, h.veterinario, h.archivo, h.peso
                FROM historial_medico h
                INNER JOIN mascotas m ON h.id_mascota = m.id_mascota
                WHERE 1=1';
        $params = [];

        if ($searchQuery !== '') {
            $sql .= ' AND (h.tipo LIKE :q1 OR h.descripcion LIKE :q2 OR m.nombre LIKE :q3 OR h.veterinario LIKE :q4)';
            $likeTerm = '%' . $searchQuery . '%';
            $params[':q1'] = $likeTerm;
            $params[':q2'] = $likeTerm;
            $params[':q3'] = $likeTerm;
            $params[':q4'] = $likeTerm;
        }

        $sql .= ' ORDER BY h.id_historial DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $this->sendResponse(200, ['success' => true, 'data' => $stmt->fetchAll()]);
    }

    private function createHistorial(): void
    {
        $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];

        if ((int) ($data['id_mascota'] ?? 0) <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'Debes seleccionar una mascota.']);
            return;
        }
        if (trim((string) ($data['tipo'] ?? '')) === '' || trim((string) ($data['descripcion'] ?? '')) === '') {
            $this->sendResponse(400, ['success' => false, 'message' => 'Tipo y descripción son obligatorios.']);
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO historial_medico
             (id_mascota, tipo, descripcion, diagnostico, tratamiento, veterinario, archivo, peso)
             VALUES
             (:id_mascota, :tipo, :descripcion, :diagnostico, :tratamiento, :veterinario, :archivo, :peso)'
        );
        $stmt->execute([
            ':id_mascota' => (int) $data['id_mascota'],
            ':tipo' => trim((string) $data['tipo']),
            ':descripcion' => trim((string) $data['descripcion']),
            ':diagnostico' => trim((string) ($data['diagnostico'] ?? '')),
            ':tratamiento' => trim((string) ($data['tratamiento'] ?? '')),
            ':veterinario' => trim((string) ($data['veterinario'] ?? 'Veterinario General')),
            ':archivo' => trim((string) ($data['archivo'] ?? '')),
            ':peso' => is_numeric($data['peso'] ?? null) ? (float) $data['peso'] : 0.00,
        ]);

        $this->sendResponse(201, [
            'success' => true,
            'message' => 'Registro médico guardado correctamente.',
            'id_historial' => (int) $this->db->lastInsertId(),
        ]);
    }

    private function deleteHistorial(): void
    {
        $idHistorial = (int) ($_GET['id'] ?? 0);
        if ($idHistorial <= 0) {
            $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
            $idHistorial = (int) ($data['id_historial'] ?? 0);
        }

        if ($idHistorial <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'ID de historial no válido.']);
            return;
        }

        $stmt = $this->db->prepare('DELETE FROM historial_medico WHERE id_historial = :id_historial');
        $stmt->execute([':id_historial' => $idHistorial]);

        if ($stmt->rowCount() === 0) {
            $this->sendResponse(404, ['success' => false, 'message' => 'Registro médico no encontrado.']);
            return;
        }

        $this->sendResponse(200, ['success' => true, 'message' => 'Registro médico eliminado correctamente.']);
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
    $controller = new HistorialController($database->getConnection());
    $controller->handleRequest();
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor: ' . $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
