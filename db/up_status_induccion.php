
<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'err' => true,
        'msg' => 'Método no permitido'
    ]);
    exit;
}

require_once '../sys/sys.induc.php';

$id =    $_SESSION['ci']   ?? null;

$estado    = $_POST['estado'] ?? null;
$avance    = $_POST['avance'] ?? null;
$item_induc = $_POST['item_induc'] ?? null;
$status_i  = $_POST['status_i'] ?? null;
$material  = $_POST['material'] ?? null;
$evaluacion = $_POST['evaluacion'] ?? null;

$item = $_POST['item_induc'] ?? null;

if (
    $id === null ||
    $estado === null ||
    $avance === null ||
    $item_induc === null ||
    $status_i === null
) {
    echo json_encode([
        'err' => true,
        'msg' => 'Datos incompletos'
    ]);
    exit;
}

try {

    $stmt = $pdo->prepare("
        UPDATE induccion_persona
        SET
            avance_induccion = :av,
            material_status = :mt,
            etapa = :et,
            evaluacion_status = :ev,
            FK_estado_induccion = :fk
        WHERE FK_persona = :id
        AND  PK_in_per  = :item
    ");

    $stmt->execute([
        ':av' => $avance,
        ':mt' => $material,
        ':et' => $estado,
        ':ev' => $evaluacion,
        ':fk' => $status_i,
        ':id' => $id, 
        ':item' => $item
    ]);

    echo json_encode([
        'err' => false,
        'msg' => 'Avance actualizado correctamente',
        'icon' => 'success'
    ]);

} catch (Throwable $e) {

    error_log($e->getMessage());

    echo json_encode([
        'err' => true,
        'msg' => 'Error al procesar la solicitud',
        'icon' => 'error'
    ]);
}
