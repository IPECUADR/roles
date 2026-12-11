<?php
session_start();
header('Content-Type: application/json');

// Bloquear acceso directo opcional
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['err' => true]);
    exit;
}

// lalamamos a la conexion
require_once '../sys/sys.induc.php';

  $id =  $_SESSION['id'];

 
if (!$id) {
    echo json_encode(['err' => true, 'msg' => 'Sesión no válida']);
    exit;
}


// verficamos

try {
    $stmt = $pdo->prepare("



SELECT 

    CONCAT(p.nom_persona, ' ', p.ap_persona) AS nm,
    p.ci_p AS id,
    tp.t_persona AS t,

    i.induccion AS induc,
    i.PK_induccion AS id_ind,
    i.material_induccion AS mt,

    ei.estado_induccion AS est, 
    ei.PK_est_induccion AS id_est_in,
    pi.proceso as pro,

    PK_in_per AS item_induc
   

FROM persona p


    INNER JOIN induccion_persona ip
        ON p.PK_persona = ip.FK_persona

    INNER JOIN t_persona tp
        ON p.FK_t_p = tp.PK_t_p

    INNER JOIN induccion i
        ON ip.FK_induccion = i.PK_induccion

    INNER JOIN estado_induccion ei
        ON ip.FK_estado_induccion = ei.PK_est_induccion

    INNER JOIN proceso_iduccion pi
        ON i.FK_proceso = pi.PK_proceso


WHERE 

    p.ci_p = :id
    AND ei.PK_est_induccion IN (2,3,4)

GROUP BY

    p.PK_persona,
    i.PK_induccion,
    ei.PK_est_induccion



    ");


    $stmt->execute([
     
    'id' => $id

    ]);

    $data = $stmt->fetchAll();

    echo json_encode($data);

} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode(['err' => true]);
}
