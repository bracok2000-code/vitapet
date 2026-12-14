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
                if (strtoupper((string) ($_POST['_method'] ?? '')) === 'PUT') {
                    $this->updateMascota();
                } else {
                    $this->createMascota();
                }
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
     * Inserción (CREATE) de una nueva mascota (JSON o multipart/form-data con foto).
     */
    private function createMascota(): void
    {
        $data = $this->parseRequestData();
        $validationError = $this->validateMascotaData($data);

        if ($validationError !== null) {
            $this->sendResponse(400, ['success' => false, 'message' => $validationError]);
            return;
        }

        try {
            $uploadedFoto = $this->handlePhotoUpload();
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $this->sendResponse(400, ['success' => false, 'message' => $exception->getMessage()]);
            return;
        }

        $foto = $uploadedFoto ?? (trim((string) ($data['foto'] ?? '')) ?: null);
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
            ':foto' => $foto,
        ]);

        $this->sendResponse(201, [
            'success' => true,
            'message' => 'Mascota registrada correctamente.',
            'id_mascota' => (int) $this->db->lastInsertId(),
            'foto' => $foto,
        ]);
    }

    /**
     * Actualización (UPDATE) de una mascota existente preservando la foto previa si no se envía una nueva.
     */
    private function updateMascota(): void
    {
        $data = $this->parseRequestData();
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

        try {
            $uploadedFoto = $this->handlePhotoUpload();
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $this->sendResponse(400, ['success' => false, 'message' => $exception->getMessage()]);
            return;
        }

        $fotoToSave = $uploadedFoto ?? (trim((string) ($data['foto'] ?? '')) ?: null);

        $params = [
            ':nombre' => trim((string) $data['nombre']),
            ':especie' => $data['especie'],
            ':id_raza' => (int) $data['id_raza'],
            ':sexo' => $data['sexo'],
            ':fecha_nacimiento' => $data['fecha_nacimiento'],
            ':peso' => ($data['peso'] !== '' && $data['peso'] !== null) ? (float) $data['peso'] : null,
            ':id_mascota' => $idMascota,
        ];

        $fotoClause = '';
        if ($fotoToSave !== null) {
            $fotoClause = ",\n                 foto = :foto";
            $params[':foto'] = $fotoToSave;
        }

        $stmt = $this->db->prepare(
            "UPDATE mascotas
             SET nombre = :nombre,
                 especie = :especie,
                 id_raza = :id_raza,
                 sexo = :sexo,
                 fecha_nacimiento = :fecha_nacimiento,
                 peso = :peso{$fotoClause}
             WHERE id_mascota = :id_mascota"
        );

        $stmt->execute($params);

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

    private function parseRequestData(): array
    {
        if (!empty($_POST) || !empty($_FILES)) {
            return $_POST;
        }

        return json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
    }

    /**
     * Valida y guarda una foto subida mediante multipart/form-data en assets/uploads/.
     */
    private function handlePhotoUpload(): ?string
    {
        if (!isset($_FILES['foto']) || $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al subir la foto de la mascota.');
        }

        $maxBytes = 5 * 1024 * 1024;
        if ((int) $_FILES['foto']['size'] > $maxBytes) {
            throw new InvalidArgumentException('La foto no puede superar los 5 MB.');
        }

        $ext = strtolower(pathinfo((string) $_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowedExt, true)) {
            throw new InvalidArgumentException('Formato de imagen no permitido. Usa JPG, PNG, WEBP o GIF.');
        }

        $uploadDir = __DIR__ . '/../assets/uploads';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('No se pudo crear la carpeta de imágenes.');
        }

        $fileName = 'pet_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destination = $uploadDir . '/' . $fileName;

        if (!move_uploaded_file((string) $_FILES['foto']['tmp_name'], $destination)) {
            throw new RuntimeException('No se pudo guardar la foto en el servidor.');
        }

        return 'assets/uploads/' . $fileName;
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
