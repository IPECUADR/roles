<?php
session_start();

header('Content-Type: application/json');

// Bloquear acceso directo
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['err' => true, 'msg' => 'Método no permitido']);
    exit;
}

// Conexión
require_once '../sys/sys.conf.php';


$ci = $_POST['ci'] ?? null;

try {

    $stmt = $pdo->prepare("

SELECT 
          
         
          CONCAT(persona.nom_p, ' ', persona.ap_p) AS nm, 
        
          ci_p, 
          email
          
          
        
        FROM 
        
            persona

        where
          
          persona.PK_persona = :ci
            
    ");

    $stmt->execute(['ci' => $ci]);

  
    $data = $stmt->fetchAll();

        if (empty($data)) {
            echo json_encode([
                'error' => true,
                'message' => 'No hay datos'
            ]);
            exit;
        }

echo json_encode($data);


  

      
} catch (Exception $e) {

    error_log($e->getMessage());

    echo json_encode([
        'err' => true,
        'msg' => 'Error al obtener el total'
    ]);
}