<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'err' => true,
        'msg' => 'Método no permitido'
    ]);
    exit;
}

require_once '../sys/sys.conf.php';

$ci = $_POST['ci'] ?? null;

if (!$ci) {
    echo json_encode([
        'err' => true,
        'msg' => 'Ingrese el número de cédula'
    ]);
    exit;
}

try {

    $stmt = $pdo->prepare("
        SELECT
            persona.PK_persona,
            CONCAT(persona.nom_p, ' ', persona.ap_p) AS nm,
            persona.ci_p
        FROM persona
        WHERE persona.ci_p = :ci
        LIMIT 1
    ");

    $stmt->execute(['ci' => $ci]);

    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        echo json_encode([
            'err' => true,
            'msg' => 'No se encontró ningún colaborador'
        ]);
        exit;
    }

    // Iniciar sesión
    session_start();

    // Regenerar ID por seguridad
    session_regenerate_id(true);

    $_SESSION['PK_persona'] = $data['PK_persona'];
    $_SESSION['usuario'] = $data['nm'];
    $_SESSION['ci'] = $data['ci_p'];

    echo json_encode([
        'err' => false,
        'msg' => 'Sesión iniciada correctamente',
        'data' => $data
    ]);

} catch (Exception $e) {

    error_log($e->getMessage());

    echo json_encode([
        'err' => true,
        'msg' => 'Error al consultar el colaborador'
    ]);
}