<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/SessionManager.php';

/**
 * Controlador CRUD para el módulo de Vacunas y Controles (tabla vacunas).
 */
class VacunaController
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
                $this->readVacunas();
                break;
            case 'POST':
                $this->createVacuna();
                break;
            case 'PUT':
                $this->updateVacuna();
                break;
            case 'DELETE':
                $this->deleteVacuna();
                break;
            default:
                $this->sendResponse(405, ['success' => false, 'message' => 'Método HTTP no permitido.']);
        }
    }

    private function readVacunas(): void
    {
        $searchQuery = trim((string) ($_GET['q'] ?? ''));

        $sql = 'SELECT v.id_vacuna, v.id_mascota, m.nombre AS mascota_nombre,
                       v.nombre, v.fecha_aplicacion, v.proxima_dosis, v.observaciones
                FROM vacunas v
                INNER JOIN mascotas m ON v.id_mascota = m.id_mascota
                WHERE 1=1';
        $params = [];

        if ($searchQuery !== '') {
            $sql .= ' AND (v.nombre LIKE :q1 OR m.nombre LIKE :q2 OR v.observaciones LIKE :q3)';
            $likeTerm = '%' . $searchQuery . '%';
            $params[':q1'] = $likeTerm;
            $params[':q2'] = $likeTerm;
            $params[':q3'] = $likeTerm;
        }

        $sql .= ' ORDER BY v.id_vacuna DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $this->sendResponse(200, ['success' => true, 'data' => $stmt->fetchAll()]);
    }

    private function createVacuna(): void
    {
        $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
        $error = $this->validateVacuna($data);
        if ($error !== null) {
            $this->sendResponse(400, ['success' => false, 'message' => $error]);
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO vacunas (id_mascota, nombre, fecha_aplicacion, proxima_dosis, observaciones)
             VALUES (:id_mascota, :nombre, :fecha_aplicacion, :proxima_dosis, :observaciones)'
        );
        $stmt->execute([
            ':id_mascota' => (int) $data['id_mascota'],
            ':nombre' => trim((string) $data['nombre']),
            ':fecha_aplicacion' => $data['fecha_aplicacion'],
            ':proxima_dosis' => $data['proxima_dosis'],
            ':observaciones' => trim((string) ($data['observaciones'] ?? '')),
        ]);

        $this->sendResponse(201, [
            'success' => true,
            'message' => 'Vacuna registrada correctamente.',
            'id_vacuna' => (int) $this->db->lastInsertId(),
        ]);
    }

    private function updateVacuna(): void
    {
        $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
        $idVacuna = (int) ($data['id_vacuna'] ?? 0);
        if ($idVacuna <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'ID de vacuna no válido.']);
            return;
        }

        $error = $this->validateVacuna($data);
        if ($error !== null) {
            $this->sendResponse(400, ['success' => false, 'message' => $error]);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE vacunas
             SET id_mascota = :id_mascota,
                 nombre = :nombre,
                 fecha_aplicacion = :fecha_aplicacion,
                 proxima_dosis = :proxima_dosis,
                 observaciones = :observaciones
             WHERE id_vacuna = :id_vacuna'
        );
        $stmt->execute([
            ':id_mascota' => (int) $data['id_mascota'],
            ':nombre' => trim((string) $data['nombre']),
            ':fecha_aplicacion' => $data['fecha_aplicacion'],
            ':proxima_dosis' => $data['proxima_dosis'],
            ':observaciones' => trim((string) ($data['observaciones'] ?? '')),
            ':id_vacuna' => $idVacuna,
        ]);

        $this->sendResponse(200, ['success' => true, 'message' => 'Vacuna actualizada correctamente.']);
    }

    private function deleteVacuna(): void
    {
        $idVacuna = (int) ($_GET['id'] ?? 0);
        if ($idVacuna <= 0) {
            $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
            $idVacuna = (int) ($data['id_vacuna'] ?? 0);
        }

        if ($idVacuna <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'ID de vacuna no válido.']);
            return;
        }

        $stmt = $this->db->prepare('DELETE FROM vacunas WHERE id_vacuna = :id_vacuna');
        $stmt->execute([':id_vacuna' => $idVacuna]);

        if ($stmt->rowCount() === 0) {
            $this->sendResponse(404, ['success' => false, 'message' => 'Vacuna no encontrada.']);
            return;
        }

        $this->sendResponse(200, ['success' => true, 'message' => 'Vacuna eliminada correctamente.']);
    }

    private function validateVacuna(array $data): ?string
    {
        if ((int) ($data['id_mascota'] ?? 0) <= 0) {
            return 'Debes seleccionar una mascota.';
        }
        if (trim((string) ($data['nombre'] ?? '')) === '') {
            return 'El nombre de la vacuna es obligatorio.';
        }
        if (trim((string) ($data['fecha_aplicacion'] ?? '')) === '') {
            return 'La fecha de aplicación es obligatoria.';
        }
        if (trim((string) ($data['proxima_dosis'] ?? '')) === '') {
            return 'La fecha de próxima dosis es obligatoria.';
        }

        return null;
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
    $controller = new VacunaController($database->getConnection());
    $controller->handleRequest();
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor: ' . $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
