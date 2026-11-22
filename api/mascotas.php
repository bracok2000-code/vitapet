<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
session_start();

require_once __DIR__ . '/../config/Database.php';

/**
 * Controlador CRUD para el módulo de Mascotas (Inserción, Consulta, Actualización y Eliminación).
 */
class MascotaController
{
    private PDO $db;
    private array $especiesPermitidas = ['perro', 'gato', 'ave'];
    private array $sexosPermitidos = ['macho', 'hembra'];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function handleRequest(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];

        switch ($method) {
            case 'GET':
                $this->readMascotas();
                break;
            case 'POST':
                $this->createMascota();
                break;
            case 'PUT':
                $this->updateMascota();
                break;
            case 'DELETE':
                $this->deleteMascota();
                break;
            default:
                $this->sendResponse(405, ['success' => false, 'message' => 'Método HTTP no permitido.']);
        }
    }

    /**
     * Consulta (READ) de mascotas con su raza asociada y filtro opcional por texto.
     */
    private function readMascotas(): void
    {
        $searchQuery = trim((string) ($_GET['q'] ?? ''));
        $usuario = $_SESSION['usuario'] ?? null;

        $sql = 'SELECT m.id_mascota, m.id_usuario, m.nombre, m.especie, m.id_raza,
                       r.nombre AS raza_nombre, m.sexo, m.fecha_nacimiento, m.peso, m.foto
                FROM mascotas m
                INNER JOIN razas r ON m.id_raza = r.id_raza
                WHERE 1=1';
        $params = [];

        if ($usuario !== null && ($usuario['rol'] ?? '') !== 'admin') {
            $sql .= ' AND m.id_usuario = :id_usuario';
            $params[':id_usuario'] = (int) $usuario['id_usuario'];
        }

        if ($searchQuery !== '') {
            $sql .= ' AND (m.nombre LIKE :q1 OR m.especie LIKE :q2 OR r.nombre LIKE :q3)';
            $likeTerm = '%' . $searchQuery . '%';
            $params[':q1'] = $likeTerm;
            $params[':q2'] = $likeTerm;
            $params[':q3'] = $likeTerm;
        }

        $sql .= ' ORDER BY m.id_mascota DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $this->sendResponse(200, [
            'success' => true,
            'data' => $stmt->fetchAll(),
        ]);
    }

    /**
     * Inserción (CREATE) de una nueva mascota.
     */
    private function createMascota(): void
    {
        $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
        $validationError = $this->validateMascotaData($data);

        if ($validationError !== null) {
            $this->sendResponse(400, ['success' => false, 'message' => $validationError]);
            return;
        }

        $idUsuario = $this->resolveUsuarioId($data);

        $stmt = $this->db->prepare(
            'INSERT INTO mascotas (id_usuario, nombre, especie, id_raza, sexo, fecha_nacimiento, peso, foto)
             VALUES (:id_usuario, :nombre, :especie, :id_raza, :sexo, :fecha_nacimiento, :peso, :foto)'
        );

        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':nombre' => trim((string) $data['nombre']),
            ':especie' => $data['especie'],
            ':id_raza' => (int) $data['id_raza'],
            ':sexo' => $data['sexo'],
            ':fecha_nacimiento' => $data['fecha_nacimiento'],
            ':peso' => ($data['peso'] !== '' && $data['peso'] !== null) ? (float) $data['peso'] : null,
            ':foto' => trim((string) ($data['foto'] ?? '')) ?: null,
        ]);

        $this->sendResponse(201, [
            'success' => true,
            'message' => 'Mascota registrada correctamente.',
            'id_mascota' => (int) $this->db->lastInsertId(),
        ]);
    }

    /**
     * Actualización (UPDATE) de una mascota existente.
     */
    private function updateMascota(): void
    {
        $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
        $idMascota = (int) ($data['id_mascota'] ?? 0);

        if ($idMascota <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'ID de mascota no válido.']);
            return;
        }

        $validationError = $this->validateMascotaData($data);
        if ($validationError !== null) {
            $this->sendResponse(400, ['success' => false, 'message' => $validationError]);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE mascotas
             SET nombre = :nombre,
                 especie = :especie,
                 id_raza = :id_raza,
                 sexo = :sexo,
                 fecha_nacimiento = :fecha_nacimiento,
                 peso = :peso,
                 foto = :foto
             WHERE id_mascota = :id_mascota'
        );

        $stmt->execute([
            ':nombre' => trim((string) $data['nombre']),
            ':especie' => $data['especie'],
            ':id_raza' => (int) $data['id_raza'],
            ':sexo' => $data['sexo'],
            ':fecha_nacimiento' => $data['fecha_nacimiento'],
            ':peso' => ($data['peso'] !== '' && $data['peso'] !== null) ? (float) $data['peso'] : null,
            ':foto' => trim((string) ($data['foto'] ?? '')) ?: null,
            ':id_mascota' => $idMascota,
        ]);

        $this->sendResponse(200, [
            'success' => true,
            'message' => 'Mascota actualizada correctamente.',
        ]);
    }

    /**
     * Eliminación (DELETE) de una mascota por ID.
     */
    private function deleteMascota(): void
    {
        $idMascota = (int) ($_GET['id'] ?? 0);

        if ($idMascota <= 0) {
            $data = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
            $idMascota = (int) ($data['id_mascota'] ?? 0);
        }

        if ($idMascota <= 0) {
            $this->sendResponse(400, ['success' => false, 'message' => 'ID de mascota no válido.']);
            return;
        }

        $stmt = $this->db->prepare('DELETE FROM mascotas WHERE id_mascota = :id_mascota');
        $stmt->execute([':id_mascota' => $idMascota]);

        if ($stmt->rowCount() === 0) {
            $this->sendResponse(404, ['success' => false, 'message' => 'Mascota no encontrada.']);
            return;
        }

        $this->sendResponse(200, [
            'success' => true,
            'message' => 'Mascota eliminada correctamente.',
        ]);
    }

    private function validateMascotaData(array $data): ?string
    {
        if (trim((string) ($data['nombre'] ?? '')) === '') {
            return 'El nombre de la mascota es obligatorio.';
        }

        if (!in_array($data['especie'] ?? '', $this->especiesPermitidas, true)) {
            return 'La especie debe ser perro, gato o ave.';
        }

        if ((int) ($data['id_raza'] ?? 0) <= 0) {
            return 'Debes seleccionar una raza válida.';
        }

        if (!in_array($data['sexo'] ?? '', $this->sexosPermitidos, true)) {
            return 'El sexo debe ser macho o hembra.';
        }

        if (trim((string) ($data['fecha_nacimiento'] ?? '')) === '') {
            return 'La fecha de nacimiento es obligatoria.';
        }

        return null;
    }

    private function resolveUsuarioId(array $data): int
    {
        if (isset($_SESSION['usuario']['id_usuario'])) {
            return (int) $_SESSION['usuario']['id_usuario'];
        }

        if (!empty($data['id_usuario'])) {
            return (int) $data['id_usuario'];
        }

        $stmt = $this->db->query('SELECT id_usuario FROM usuarios ORDER BY id_usuario ASC LIMIT 1');
        $firstUser = $stmt->fetch();

        return $firstUser ? (int) $firstUser['id_usuario'] : 1;
    }

    private function sendResponse(int $statusCode, array $payload): void
    {
        http_response_code($statusCode);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
}

try {
    $database = new Database();
    $controller = new MascotaController($database->getConnection());
    $controller->handleRequest();
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor: ' . $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
