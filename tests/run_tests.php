<?php

declare(strict_types=1);

/**
 * Suite automatizada de pruebas de integración y base de datos para VitaPet (GA9).
 * Ejecutar por CLI: C:\xampp\php\php.exe tests\run_tests.php
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/SessionManager.php';

$results = [];
$passed = 0;
$failed = 0;

$recordTest = static function (string $name, bool $ok, string $detail) use (&$results, &$passed, &$failed): void {
    if ($ok) {
        $passed++;
    } else {
        $failed++;
    }
    $results[] = [
        'status' => $ok ? 'PASS' : 'FAIL',
        'name' => $name,
        'detail' => $detail,
    ];
};

// 1. Prueba de SessionManager antes de imprimir en salida estándar
try {
    $sessionManager = new SessionManager();
    $token = $sessionManager->createSession([
        'id_usuario' => 1,
        'nombre_completo' => 'Prueba Suite',
        'correo' => 'suite@vitapet.local',
        'rol' => 'propietario',
    ]);
    $tokenValid = strlen($token) === 32 && ctype_xdigit($token) && $sessionManager->validateToken($token);
    $invalidRejected = !$sessionManager->validateToken('token_invalido_123');
    $user = $sessionManager->getUser();
    $sessionManager->destroy();

    $ok = $tokenValid && $invalidRejected && $user !== null && $user['correo'] === 'suite@vitapet.local';
    $recordTest('SessionManager (token 32 chars + validacion + destroy)', $ok, "token_len=" . strlen($token));
} catch (Throwable $e) {
    $recordTest('SessionManager (token 32 chars + validacion + destroy)', false, $e->getMessage());
}

// 2. Prueba de conexión PDO a vitapet_db
$db = null;
try {
    $database = new Database();
    $db = $database->getConnection();
    $stmt = $db->query('SELECT DATABASE() AS current_db');
    $row = $stmt->fetch();
    $ok = $row && $row['current_db'] === 'vitapet_db';
    $recordTest('Database::getConnection() a vitapet_db', $ok, 'db=' . ($row['current_db'] ?? 'null'));
} catch (Throwable $e) {
    $recordTest('Database::getConnection() a vitapet_db', false, $e->getMessage());
}

// 3. Verificación de todas las 10 tablas de vitapet_db
$expectedTables = [
    'banos',
    'cuidadores',
    'historial_medico',
    'mascotas',
    'notificaciones',
    'razas',
    'recordatorios',
    'tips_enfermedades',
    'usuarios',
    'vacunas',
];

if ($db instanceof PDO) {
    try {
        $counts = [];
        foreach ($expectedTables as $table) {
            $count = (int) $db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
            $counts[] = "{$table}={$count}";
        }
        $recordTest('Integridad de las 10 tablas en vitapet_db', count($counts) === 10, implode(', ', $counts));
    } catch (Throwable $e) {
        $recordTest('Integridad de las 10 tablas en vitapet_db', false, $e->getMessage());
    }

    // 4. Prueba CRUD completa (INSERT -> SELECT -> UPDATE -> DELETE) dentro de transacción controlada
    try {
        $db->beginTransaction();

        $userId = (int) $db->query('SELECT id_usuario FROM usuarios ORDER BY id_usuario ASC LIMIT 1')->fetchColumn();
        $razaId = (int) $db->query('SELECT id_raza FROM razas ORDER BY id_raza ASC LIMIT 1')->fetchColumn();

        // CREATE
        $stmtIns = $db->prepare(
            'INSERT INTO mascotas (id_usuario, nombre, especie, id_raza, sexo, fecha_nacimiento, peso)
             VALUES (:id_usuario, :nombre, :especie, :id_raza, :sexo, :fecha_nacimiento, :peso)'
        );
        $stmtIns->execute([
            ':id_usuario' => $userId,
            ':nombre' => 'SuiteTestPet',
            ':especie' => 'perro',
            ':id_raza' => $razaId,
            ':sexo' => 'macho',
            ':fecha_nacimiento' => '2024-01-15',
            ':peso' => 8.50,
        ]);
        $newId = (int) $db->lastInsertId();

        // READ
        $stmtSel = $db->prepare('SELECT nombre, peso FROM mascotas WHERE id_mascota = :id');
        $stmtSel->execute([':id' => $newId]);
        $inserted = $stmtSel->fetch();
        $readOk = $inserted && $inserted['nombre'] === 'SuiteTestPet';

        // UPDATE
        $stmtUpd = $db->prepare('UPDATE mascotas SET nombre = :nombre, peso = :peso WHERE id_mascota = :id');
        $stmtUpd->execute([':nombre' => 'SuiteTestPetUpd', ':peso' => 9.25, ':id' => $newId]);
        $stmtSel->execute([':id' => $newId]);
        $updated = $stmtSel->fetch();
        $updateOk = $updated && $updated['nombre'] === 'SuiteTestPetUpd' && (float) $updated['peso'] === 9.25;

        // DELETE
        $stmtDel = $db->prepare('DELETE FROM mascotas WHERE id_mascota = :id');
        $stmtDel->execute([':id' => $newId]);
        $stmtSel->execute([':id' => $newId]);
        $deleteOk = $stmtSel->fetch() === false;

        $db->rollBack();

        $crudOk = $newId > 0 && $readOk && $updateOk && $deleteOk;
        $recordTest('Ciclo CRUD completo en tabla mascotas (INSERT/SELECT/UPDATE/DELETE)', $crudOk, "test_id={$newId}");
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $recordTest('Ciclo CRUD completo en tabla mascotas (INSERT/SELECT/UPDATE/DELETE)', false, $e->getMessage());
    }
}

echo "=== VITAPET GA9 AUTOMATED TEST SUITE ===\n";
foreach ($results as $r) {
    echo "[{$r['status']}] {$r['name']} ({$r['detail']})\n";
}
echo "SUMMARY: PASS={$passed}, FAIL={$failed}, TOTAL=" . ($passed + $failed) . "\n";

exit($failed > 0 ? 1 : 0);
