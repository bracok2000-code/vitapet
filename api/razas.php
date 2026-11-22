<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/Database.php';

/**
 * Controlador de consulta de razas disponibles en vitapet_db.
 */
class RazaController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function listRazas(): void
    {
        $especie = trim((string) ($_GET['especie'] ?? ''));

        if ($especie !== '') {
            $stmt = $this->db->prepare(
                'SELECT id_raza, nombre, especie FROM razas WHERE especie = :especie ORDER BY nombre ASC'
            );
            $stmt->execute([':especie' => $especie]);
        } else {
            $stmt = $this->db->query('SELECT id_raza, nombre, especie FROM razas ORDER BY especie ASC, nombre ASC');
        }

        echo json_encode([
            'success' => true,
            'data' => $stmt->fetchAll(),
        ], JSON_UNESCAPED_UNICODE);
    }
}

try {
    $database = new Database();
    $controller = new RazaController($database->getConnection());
    $controller->listRazas();
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error al consultar las razas: ' . $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
