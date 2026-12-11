<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['err' => true, 'msg' => 'Método no permitido']);
    exit;
}

require_once '../sys/sys.induc.php';

try {

    $ci = trim($_POST['ci'] ?? '');

    if ($ci === '') {
        echo json_encode([
            'err' => true,
            'msg' => 'Ingrese su número de identificación',
            'icon' => 'info'
        ]);
        exit;
    }

    $stmt = $pdo->prepare("
       SELECT 
            CONCAT(nom_persona, ' ', ap_persona) AS nm,
            ci_p AS id, 
            t_persona.t_persona AS t
        FROM
          persona
          
        INNER JOIN induccion_persona
            ON persona.PK_persona = induccion_persona.FK_persona

         INNER JOIN t_persona
            ON persona.FK_t_p = t_persona.PK_t_p

        WHERE ci_p = :ci
    ");

    $stmt->execute(['ci' => $ci]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (empty($row)) {
        echo json_encode([
            'err' => true,
            'msg' => 'No existen inducciones asignadas para esta identificación',
            'icon' => 'warning'
        ]);
        exit;
    }

   $_SESSION['user'] = $row['nm'];
   $_SESSION['id'] = $row['id'];
   $_SESSION['tipo'] = $row['t'];

   echo json_encode($row);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'err' => true,
        'msg' => 'Error al consultar las inducciones',
        'icon' => 'error'
    ]);

}
