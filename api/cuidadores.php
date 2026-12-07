<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/SessionManager.php';

/**
 * Controlador REST para el módulo de Cuidadores / Multicuidador (tabla cuidadores).
 */
class CuidadorController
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
                $this->readCuidadores();
                break;
            case 'POST':
                $this->createCuidador();
                break;
            case 'DELETE':
                $this->deleteCuidador();
                break;
            default:
                $this->sendResponse(405, ['success' => false, 'message' => 'Método HTTP no permitido.']);
        }
    }

    private function readCuidadores(): void
    {
        $idMascota = (int) ($_GET['id_mascota'] ?? 0);

        $sql = 'SELECT c.id_cuidador, c.id_usuario, u.nombre_completo AS cuidador_nombre, u.correo,
                       c.id_mascota, m.nombre AS mascota_nombre, c.permisos
                FROM cuidadores c
                INNER JOIN usuarios u ON c.id_usuario = u.id_usuario
                INNER JOIN mascotas m ON c.id_mascota = m.id_mascota
                WHERE 1=1';
        $params = [];

        if ($idMascota > 0) {
            $sql .= ' AND c.id_mascota = :id_mascota';
            $params[':id_mascota'] = $idMascota;
        }

        $sql .= ' ORDER BY c.id_cuidador DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $this->sendResponse(200, ['success' => true, 'data' => $stmt->fetchAll()]);
    }

    private function createCuidador(): void
    {
        $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];

        if ((int) ($data['id_usuario'] ?? 0) <= 0 || (int) ($data['id_mascota'] ?? 0) <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'Usuario y mascota son obligatorios.']);
            return;
        }

        $permisos = trim((string) ($data['permisos'] ?? 'lectura'));
        if ($permisos === '') {
            $this->sendResponse(400, ['success' => false, 'message' => 'Los permisos del cuidador son obligatorios.']);
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO cuidadores (id_usuario, id_mascota, permisos)
             VALUES (:id_usuario, :id_mascota, :permisos)'
        );
        $stmt->execute([
            ':id_usuario' => (int) $data['id_usuario'],
            ':id_mascota' => (int) $data['id_mascota'],
            ':permisos' => $permisos,
        ]);

        $this->sendResponse(201, [
            'success' => true,
            'message' => 'Cuidador asignado correctamente.',
            'id_cuidador' => (int) $this->db->lastInsertId(),
        ]);
    }

    private function deleteCuidador(): void
    {
        $idCuidador = (int) ($_GET['id'] ?? 0);
        if ($idCuidador <= 0) {
            $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
            $idCuidador = (int) ($data['id_cuidador'] ?? 0);
        }

        if ($idCuidador <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'ID de cuidador no válido.']);
            return;
        }

        $stmt = $this->db->prepare('DELETE FROM cuidadores WHERE id_cuidador = :id_cuidador');
        $stmt->execute([':id_cuidador' => $idCuidador]);

        if ($stmt->rowCount() === 0) {
            $this->sendResponse(404, ['success' => false, 'message' => 'Asignación de cuidador no encontrada.']);
            return;
        }

        $this->sendResponse(200, ['success' => true, 'message' => 'Cuidador eliminado correctamente.']);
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
    $controller = new CuidadorController($database->getConnection());
    $controller->handleRequest();
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor: ' . $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
