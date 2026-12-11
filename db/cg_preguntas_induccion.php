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
$id = $_SESSION['pk_p'] ?? null;

if(!$id){

   
    echo json_encode(['err' => true, 'msg' => 'Sesión no válida']);
    exit;

}

// verficamos

try {
    $stmt = $pdo->prepare("


SELECT 
    preguntas.PK_pregunta AS id,
    preguntas.pregunta AS p
FROM questionario
INNER JOIN preguntas 
    ON preguntas.PK_pregunta = questionario.FK_pregunta
INNER JOIN induccion 
    ON induccion.PK_induccion = questionario.FK_induccion
    
    WHERE
    
    induccion.PK_induccion = 2
    
GROUP BY
    preguntas.PK_pregunta,
    preguntas.pregunta
          



    ");


     $stmt->execute([


        ':id'    => $id
       

        
    ]);

    $data = $stmt->fetchAll();

    echo json_encode($data);

} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode(['err' => true]);
}
