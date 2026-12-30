<?php
session_start();
//comsultar inducciones asignadas
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'err' => true,
        'msg' => 'Método no permitido'
    ]);

    exit;
}

require_once '../sys/sys.induc.php';

$id =    $_SESSION['ci']   ?? null;

if (!$id) {
    echo json_encode([
        'err' => true,
        'msg' => 'Sesión no válida'
    ]);
    exit;
}

try {

    $stmt = $pdo->prepare("
        SELECT
                i.induccion AS induc,
                i.PK_induccion AS id_ind,
                i.material_induccion AS mt,

                ei.estado_induccion AS est,
                ei.PK_est_induccion AS id_est_in,

                pi.proceso AS pro,

                ip.PK_in_per AS item_induc,
                ip.avance_induccion,
                ip.material_status,
                ip.etapa,
                ip.evaluacion_status,
                ip.calificacion_induccion

            FROM induccion_persona ip

            INNER JOIN induccion i
                ON ip.FK_induccion = i.PK_induccion

            INNER JOIN estado_induccion ei
                ON ip.FK_estado_induccion = ei.PK_est_induccion

            INNER JOIN proceso_iduccion pi
                ON i.FK_proceso = pi.PK_proceso

            WHERE ip.FK_persona = :id
            AND ip.FK_periodo_induccion = 1

            ORDER BY i.PK_induccion ASC

    ");

    $stmt->execute([
        ':id' => $id
    ]);

    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($data, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    error_log('Consultar inducciones asignadas: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'err' => true,
        'msg' => 'No fue posible consultar las inducciones.'
    ]);

}
